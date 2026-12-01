<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();   // views use @vite; tests don't need a built asset manifest
    }

    private function user(string $role, array $over = []): User
    {
        return User::factory()->create(array_merge(['role' => $role], $over));
    }

    private function shipment(User $customer, array $over = [], string $status = 'CREATED'): Shipment
    {
        $a = Location::firstOrCreate(['code' => 'SGSIN'], ['name' => 'Singapore', 'country' => 'SG', 'type' => 'port', 'latitude' => 1.26, 'longitude' => 103.82]);
        $b = Location::firstOrCreate(['code' => 'NLRTM'], ['name' => 'Rotterdam', 'country' => 'NL', 'type' => 'port', 'latitude' => 51.95, 'longitude' => 4.14]);
        $c = Carrier::firstOrCreate(['code' => 'TST'], ['name' => 'Test Line', 'mode' => 'sea']);

        $s = new Shipment(array_merge([
            'customer_id' => $customer->id, 'carrier_id' => $c->id, 'origin_id' => $a->id, 'destination_id' => $b->id,
            'cargo_type' => 'Test', 'weight_kg' => 1000,
            'expected_departure_at' => now()->subDays(2), 'expected_arrival_at' => now()->addDays(10),
        ], $over));
        $s->status = $status;
        $s->shipment_number = 'CT-TEST-' . uniqid();
        $s->route_waypoints = [];
        $s->save();
        return $s;
    }

    public function test_guest_is_redirected_to_login_for_admin_pages(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_admin_pages_are_forbidden_for_operator_and_customer(): void
    {
        $pages = ['/admin/users', '/admin/carriers', '/admin/locations', '/admin/audit-logs', '/admin/settings'];
        foreach (['operator', 'customer'] as $role) {
            $this->actingAs($this->user($role));
            foreach ($pages as $p) {
                $this->get($p)->assertStatus(403);
            }
        }
        $this->actingAs($this->user('admin'));
        foreach ($pages as $p) {
            $this->get($p)->assertOk();
        }
    }

    public function test_operator_cannot_update_shipment_assigned_to_another_operator(): void
    {
        $op1 = $this->user('operator');
        $op2 = $this->user('operator');
        $s = $this->shipment($this->user('customer'));
        $s->operator_id = $op2->id;
        $s->save();

        Sanctum::actingAs($op1);
        $this->patchJson("/api/shipments/{$s->id}", ['cargo_type' => 'Hacked'])->assertStatus(403);

        Sanctum::actingAs($op2);
        $this->patchJson("/api/shipments/{$s->id}", ['cargo_type' => 'Electronics'])->assertOk();
        $this->assertSame('Electronics', $s->fresh()->cargo_type);
    }

    public function test_only_admin_can_assign_operator(): void
    {
        $op = $this->user('operator');
        $s = $this->shipment($this->user('customer'));

        Sanctum::actingAs($op);
        $this->postJson("/api/shipments/{$s->id}/assign", ['operator_id' => $op->id])->assertStatus(403);

        Sanctum::actingAs($this->user('admin'));
        $this->postJson("/api/shipments/{$s->id}/assign", ['operator_id' => $op->id])->assertOk();
        $this->assertSame($op->id, $s->fresh()->operator_id);
        $this->assertTrue(AuditLog::where('action', 'shipment.assigned')->exists());
    }

    public function test_cannot_assign_a_non_operator(): void
    {
        $cust = $this->user('customer');
        $s = $this->shipment($cust);
        Sanctum::actingAs($this->user('admin'));
        $this->postJson("/api/shipments/{$s->id}/assign", ['operator_id' => $cust->id])->assertStatus(422);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $this->user('customer', ['email' => 'off@test.dev', 'password' => 'secret123', 'active' => false]);
        $this->postJson('/api/login', ['email' => 'off@test.dev', 'password' => 'secret123'])->assertStatus(401);
    }

    public function test_deactivated_user_token_stops_working(): void
    {
        $u = $this->user('customer');
        Sanctum::actingAs($u);
        $this->getJson('/api/shipments')->assertOk();
        $u->active = false;
        $u->save();
        $this->getJson('/api/shipments')->assertStatus(403);
    }

    public function test_route_cannot_change_after_departure(): void
    {
        $op = $this->user('operator');
        $s = $this->shipment($this->user('customer'), [], 'IN_TRANSIT');
        $other = Location::create(['name' => 'Colombo', 'code' => 'LKCMB', 'country' => 'LK', 'type' => 'port', 'latitude' => 6.95, 'longitude' => 79.85]);

        Sanctum::actingAs($op);
        $this->patchJson("/api/shipments/{$s->id}", ['origin_id' => $other->id])->assertStatus(422);
    }

    public function test_only_admin_can_delete_shipment_in_web(): void
    {
        $s = $this->shipment($this->user('customer'));

        $this->actingAs($this->user('operator'))->delete("/shipments/{$s->id}")->assertStatus(403);
        $this->assertNotSoftDeleted($s);

        $this->actingAs($this->user('admin'))->delete("/shipments/{$s->id}")->assertRedirect('/shipments');
        $this->assertSoftDeleted($s);
    }

    public function test_customer_cannot_open_another_customers_shipment_page(): void
    {
        $owner = $this->user('customer');
        $s = $this->shipment($owner);

        $this->actingAs($this->user('customer'))->get("/shipments/{$s->id}")->assertStatus(403);
        $this->actingAs($owner)->get("/shipments/{$s->id}")->assertOk();
    }

    public function test_carrier_in_use_cannot_be_deleted(): void
    {
        $s = $this->shipment($this->user('customer'));
        $this->actingAs($this->user('admin'))
            ->delete("/admin/carriers/{$s->carrier_id}")
            ->assertSessionHasErrors('carrier');
        $this->assertDatabaseHas('carriers', ['id' => $s->carrier_id]);
    }

    public function test_admin_cannot_demote_or_deactivate_self(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)
            ->put("/admin/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'operator', 'active' => 1])
            ->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_can_change_delay_thresholds(): void
    {
        $eta = app(EtaService::class);
        $this->assertSame('MEDIUM', $eta->severity(10));      // default: 6 / 24

        $this->actingAs($this->user('admin'))
            ->put('/admin/settings', ['low_max' => 12, 'medium_max' => 18, 'alert_hours' => 10])
            ->assertSessionHasNoErrors();

        $this->assertSame('LOW', $eta->severity(10));
        $this->assertSame('MEDIUM', $eta->severity(18));
        $this->assertSame('HIGH', $eta->severity(18.5));
        $this->assertSame(12, Setting::read('delay.low_max') + 0);
    }

    public function test_settings_reject_medium_lower_than_low(): void
    {
        $this->actingAs($this->user('admin'))
            ->put('/admin/settings', ['low_max' => 20, 'medium_max' => 10, 'alert_hours' => 10])
            ->assertSessionHasErrors('medium_max');
    }
}
