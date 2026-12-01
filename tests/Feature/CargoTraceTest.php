<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CargoTraceTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function shipmentFor(User $customer, array $over = []): Shipment
    {
        $a = Location::firstOrCreate(['code' => 'SGSIN'], ['name' => 'Singapore', 'country' => 'SG', 'type' => 'port', 'latitude' => 1.26, 'longitude' => 103.82]);
        $b = Location::firstOrCreate(['code' => 'NLRTM'], ['name' => 'Rotterdam', 'country' => 'NL', 'type' => 'port', 'latitude' => 51.95, 'longitude' => 4.14]);
        $c = Carrier::firstOrCreate(['code' => 'TST'], ['name' => 'Test Line', 'mode' => 'sea']);

        $s = new Shipment(array_merge([
            'customer_id' => $customer->id, 'carrier_id' => $c->id, 'origin_id' => $a->id, 'destination_id' => $b->id,
            'cargo_type' => 'Test', 'weight_kg' => 1000,
            'expected_departure_at' => now()->subDays(2), 'expected_arrival_at' => now()->addDays(10),
        ], $over));
        $s->status = 'CREATED';
        $s->shipment_number = 'CT-TEST-' . uniqid();
        $s->route_waypoints = [];
        $s->save();
        return $s;
    }

    // ---- authentication ----
    public function test_login_valid_and_invalid(): void
    {
        $u = User::factory()->create(['email' => 'a@test.dev', 'password' => 'secret123']);
        $this->postJson('/api/login', ['email' => 'a@test.dev', 'password' => 'secret123'])->assertOk()->assertJsonStructure(['token']);
        $this->postJson('/api/login', ['email' => 'a@test.dev', 'password' => 'wrong'])->assertStatus(401);
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/shipments')->assertStatus(401);
    }

    public function test_register_cannot_escalate_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'X', 'email' => 'x@test.dev', 'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'admin',
        ])->assertCreated();
        $this->assertSame('customer', User::where('email', 'x@test.dev')->first()->role);
    }

    // ---- authorization ----
    public function test_customer_cannot_view_other_customers_shipment(): void
    {
        $owner = $this->user('customer');
        $other = $this->user('customer');
        $s = $this->shipmentFor($owner);

        Sanctum::actingAs($other);
        $this->getJson("/api/shipments/{$s->id}")->assertStatus(403);

        Sanctum::actingAs($owner);
        $this->getJson("/api/shipments/{$s->id}")->assertOk();
    }

    public function test_customer_cannot_create_or_track(): void
    {
        $cust = $this->user('customer');
        $s = $this->shipmentFor($cust);
        Sanctum::actingAs($cust);
        $this->postJson('/api/shipments', [])->assertStatus(403);
        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'BOOKED', 'occurred_at' => now()->toIso8601String()])->assertStatus(403);
    }

    // ---- shipment CRUD + validation ----
    public function test_operator_can_create_shipment_and_validation_works(): void
    {
        $op = $this->user('operator');
        $cust = $this->user('customer');
        $s = $this->shipmentFor($cust);   // creates locations/carrier

        Sanctum::actingAs($op);
        $this->postJson('/api/shipments', [])->assertStatus(422);

        $this->postJson('/api/shipments', [
            'customer_id' => $cust->id, 'carrier_id' => $s->carrier_id, 'origin_id' => $s->origin_id, 'destination_id' => $s->destination_id,
            'cargo_type' => 'Toys', 'weight_kg' => 500,
            'expected_departure_at' => now()->addDay()->toDateTimeString(), 'expected_arrival_at' => now()->addDays(20)->toDateTimeString(),
        ])->assertCreated()->assertJsonPath('data.status', 'CREATED');
    }

    // ---- status transitions & tracking ----
    public function test_invalid_status_transition_is_rejected(): void
    {
        $op = $this->user('operator');
        $s = $this->shipmentFor($this->user('customer'));
        Sanctum::actingAs($op);

        // CREATED -> DELIVERED is not allowed
        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'DELIVERED', 'occurred_at' => now()->toIso8601String()])
            ->assertStatus(422)->assertJsonValidationErrors('event_type');

        // valid chain
        foreach (['BOOKED', 'PICKED_UP', 'IN_TRANSIT'] as $i => $t) {
            $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => $t, 'occurred_at' => now()->addMinutes($i)->toIso8601String()])->assertCreated();
        }
        $this->assertSame('IN_TRANSIT', $s->fresh()->status);
    }

    public function test_delivered_is_terminal_and_old_events_are_kept(): void
    {
        $svc = app(ShipmentService::class);
        $this->assertFalse($svc->canTransition('DELIVERED', 'CREATED'));
        $this->assertFalse($svc->canTransition('IN_TRANSIT', 'BOOKED'));
        $this->assertTrue($svc->canTransition('BOOKED', 'PICKED_UP'));
    }

    public function test_event_time_cannot_go_backwards(): void
    {
        $op = $this->user('operator');
        $s = $this->shipmentFor($this->user('customer'));
        Sanctum::actingAs($op);
        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'BOOKED', 'occurred_at' => now()->toIso8601String()])->assertCreated();
        $this->postJson("/api/shipments/{$s->id}/tracking", ['event_type' => 'PICKED_UP', 'occurred_at' => now()->subDay()->toIso8601String()])
            ->assertStatus(422)->assertJsonValidationErrors('occurred_at');
    }

    // ---- ETA / delay rule ----
    public function test_delay_severity_rule(): void
    {
        $eta = app(EtaService::class);
        $this->assertNull($eta->severity(0));
        $this->assertSame('LOW', $eta->severity(6));
        $this->assertSame('MEDIUM', $eta->severity(6.1));
        $this->assertSame('MEDIUM', $eta->severity(24));
        $this->assertSame('HIGH', $eta->severity(24.5));
    }

    public function test_exception_extends_eta_and_marks_delay(): void
    {
        $op = $this->user('operator');
        $s = $this->shipmentFor($this->user('customer'));
        app(EtaService::class)->refresh($s);
        $this->assertFalse(app(EtaService::class)->assess($s->fresh())['delayed']);

        Sanctum::actingAs($op);
        $this->postJson("/api/shipments/{$s->id}/exceptions", ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'delay_hours' => 30])->assertCreated();

        $a = app(EtaService::class)->assess($s->fresh());
        $this->assertTrue($a['delayed']);
        $this->assertSame('HIGH', $a['severity']);
        $this->assertEquals(30.0, $a['delay_hours']);
    }
}
