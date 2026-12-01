<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_average_exception_resolution_time_is_computed_from_resolved_exceptions(): void
    {
        $cust = User::factory()->create(['role' => 'customer']);
        $a = Location::create(['name' => 'A', 'code' => 'AAA', 'country' => 'Singapore', 'type' => 'port', 'latitude' => 1, 'longitude' => 103]);
        $b = Location::create(['name' => 'B', 'code' => 'BBB', 'country' => 'Germany', 'type' => 'port', 'latitude' => 51, 'longitude' => 4]);
        $c = Carrier::create(['name' => 'Test', 'code' => 'TST', 'mode' => 'sea']);
        $s = new Shipment(['customer_id' => $cust->id, 'carrier_id' => $c->id, 'origin_id' => $a->id, 'destination_id' => $b->id,
            'cargo_type' => 'T', 'weight_kg' => 1, 'expected_departure_at' => now()->subDays(3), 'expected_arrival_at' => now()->addDays(5)]);
        $s->status = 'IN_TRANSIT';
        $s->shipment_number = 'CT-TEST-' . uniqid();
        $s->save();

        $mk = fn ($hours, $status) => ShipmentException::create([
            'shipment_id' => $s->id, 'type' => 'CUSTOMS_HOLD', 'severity' => 'LOW', 'status' => $status, 'delay_hours' => 0,
            'detected_at' => now()->subHours(20), 'resolved_at' => $status === 'RESOLVED' ? now()->subHours(20)->addHours($hours) : null,
        ]);
        $mk(4, 'RESOLVED');
        $mk(8, 'RESOLVED');
        $mk(0, 'OPEN');                                   // open exceptions are not part of the average

        $res = $this->actingAs(User::factory()->create(['role' => 'admin']))->getJson('/live/stats')->assertOk();
        $this->assertEqualsWithDelta(6.0, $res->json('avg_resolution_hours'), 0.05);
    }
}
