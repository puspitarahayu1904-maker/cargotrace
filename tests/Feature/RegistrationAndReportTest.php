<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationAndReportTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso', 'email' => 'budi@test.dev', 'company' => 'PT Budi',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ], $over);
    }

    private function shipmentFor(User $customer): Shipment
    {
        $a = Location::firstOrCreate(['code' => 'SGSIN'], ['name' => 'Singapore', 'country' => 'SG', 'type' => 'port', 'latitude' => 1.26, 'longitude' => 103.82]);
        $b = Location::firstOrCreate(['code' => 'NLRTM'], ['name' => 'Rotterdam', 'country' => 'NL', 'type' => 'port', 'latitude' => 51.95, 'longitude' => 4.14]);
        $c = Carrier::firstOrCreate(['code' => 'TST'], ['name' => 'Test Line', 'mode' => 'sea']);

        $s = new Shipment([
            'customer_id' => $customer->id, 'carrier_id' => $c->id, 'origin_id' => $a->id, 'destination_id' => $b->id,
            'cargo_type' => 'Test', 'weight_kg' => 1000,
            'expected_departure_at' => now()->subDays(2), 'expected_arrival_at' => now()->addDays(10),
        ]);
        $s->status = 'CREATED';
        $s->shipment_number = 'CT-TEST-' . strtoupper(uniqid());
        $s->route_waypoints = [];
        $s->save();
        return $s;
    }

    // ---------------- registration ----------------
    public function test_guest_sees_register_page_and_login_links_to_it(): void
    {
        $this->get('/register')->assertOk();
        $this->get('/login')->assertOk()->assertSee(route('register'), false);
    }

    public function test_registration_creates_an_active_customer_and_logs_in(): void
    {
        $this->post('/register', $this->payload())->assertRedirect('/dashboard');

        $u = User::where('email', 'budi@test.dev')->firstOrFail();
        $this->assertSame('customer', $u->role);
        $this->assertTrue($u->active);
        $this->assertNotSame('secret123', $u->password);   // hashed
        $this->assertAuthenticatedAs($u);
        $this->assertDatabaseHas('app_notifications', ['user_id' => $u->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.registered', 'entity_id' => $u->id]);
    }

    public function test_new_customer_lands_on_a_working_dashboard(): void
    {
        $this->post('/register', $this->payload());
        $this->get('/dashboard')->assertOk()->assertSee('id="sidebar"', false)->assertDontSee(route('admin.users.index'), false);
    }

    public function test_role_cannot_be_chosen_during_registration(): void
    {
        $this->post('/register', $this->payload(['role' => 'admin', 'active' => 0]));
        $u = User::where('email', 'budi@test.dev')->firstOrFail();
        $this->assertSame('customer', $u->role);
        $this->assertTrue($u->active);
    }

    public function test_registration_validation(): void
    {
        User::factory()->create(['email' => 'taken@test.dev']);

        $this->post('/register', $this->payload(['email' => 'taken@test.dev']))->assertSessionHasErrors('email');
        $this->post('/register', $this->payload(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['password_confirmation' => 'different1']))->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['name' => '']))->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('users', ['email' => 'budi@test.dev']);
    }

    public function test_logged_in_user_is_redirected_away_from_register(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'customer']))->get('/register')->assertRedirect();
    }

    // ---------------- reports ----------------
    public function test_reports_require_login(): void
    {
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/reports/export')->assertRedirect('/login');
    }

    public function test_customer_report_only_contains_own_shipments(): void
    {
        $a = User::factory()->create(['role' => 'customer']);
        $b = User::factory()->create(['role' => 'customer']);
        $mine = $this->shipmentFor($a);
        $theirs = $this->shipmentFor($b);

        $this->actingAs($a)->get('/reports')->assertOk()
            ->assertSee($mine->shipment_number)->assertDontSee($theirs->shipment_number);
    }

    public function test_staff_report_contains_all_shipments(): void
    {
        $a = User::factory()->create(['role' => 'customer']);
        $b = User::factory()->create(['role' => 'customer']);
        $s1 = $this->shipmentFor($a);
        $s2 = $this->shipmentFor($b);

        $this->actingAs(User::factory()->create(['role' => 'operator']))->get('/reports')->assertOk()
            ->assertSee($s1->shipment_number)->assertSee($s2->shipment_number);
    }

       public function test_csv_export_is_forbidden_for_customer(): void
    {
        $a = User::factory()->create(['role' => 'customer']);
        $this->shipmentFor($a);

        $this->actingAs($a)->get('/reports/export')->assertForbidden();
    }

    public function test_csv_export_for_staff_has_header_and_all_shipments(): void
    {
        $a = User::factory()->create(['role' => 'customer']);
        $b = User::factory()->create(['role' => 'customer']);
        $first = $this->shipmentFor($a);
        $second = $this->shipmentFor($b);
        $staff = User::factory()->create(['role' => 'operator']);

        $res = $this->actingAs($staff)->get('/reports/export');
        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Shipment number', $csv);
        $this->assertStringContainsString($first->shipment_number, $csv);
        $this->assertStringContainsString($second->shipment_number, $csv);
    }

    public function test_report_filter_by_status_and_date_validation(): void
    {
        $a = User::factory()->create(['role' => 'customer']);
        $s = $this->shipmentFor($a);

        $this->actingAs($a)->get('/reports?status=DELIVERED')->assertOk()->assertDontSee($s->shipment_number);
        $this->actingAs($a)->get('/reports?status=CREATED')->assertOk()->assertSee($s->shipment_number);
        $this->actingAs($a)->get('/reports?from=2026-02-01&to=2026-01-01')->assertSessionHasErrors('to');
        $this->actingAs($a)->get('/reports?status=HACKED')->assertSessionHasErrors('status');
    }

    public function test_csv_cells_cannot_inject_formulas(): void
    {
        $c = new \App\Http\Controllers\Web\ReportController();
        $this->assertSame("'=HYPERLINK(\"x\")", $c->csvSafe('=HYPERLINK("x")'));
        $this->assertSame("'+1", $c->csvSafe('+1'));
        $this->assertSame('Normal', $c->csvSafe('Normal'));
        $this->assertSame(12.5, $c->csvSafe(12.5));
    }
}
