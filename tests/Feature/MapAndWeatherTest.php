<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\PositionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MapAndWeatherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function shipment(string $mode): Shipment
    {
        $cust = User::factory()->create(['role' => 'customer']);
        $a = Location::create(['name' => 'Singapore Changi', 'code' => 'SIN', 'country' => 'Singapore', 'type' => 'airport', 'latitude' => 1.3644, 'longitude' => 103.9915]);
        $b = Location::create(['name' => 'Frankfurt Airport', 'code' => 'FRA', 'country' => 'Germany', 'type' => 'airport', 'latitude' => 50.0379, 'longitude' => 8.5622]);
        $c = Carrier::create(['name' => ucfirst($mode) . ' Line', 'code' => strtoupper($mode), 'mode' => $mode]);

        $s = new Shipment([
            'customer_id' => $cust->id, 'carrier_id' => $c->id, 'origin_id' => $a->id, 'destination_id' => $b->id,
            'cargo_type' => 'Test', 'weight_kg' => 100,
            'expected_departure_at' => now()->subHours(2), 'expected_arrival_at' => now()->addHours(10),
        ]);
        $s->status = 'IN_TRANSIT';
        $s->shipment_number = 'CT-TEST-' . uniqid();
        $s->route_waypoints = [[10.0, 90.0]];
        $s->departed_at = now()->subHours(2);
        $s->save();
        return $s->fresh();
    }

    public function test_air_shipment_follows_a_great_circle_arc(): void
    {
        $pts = app(PositionService::class)->polyline($this->shipment('air'));
        $this->assertGreaterThan(20, count($pts));
        $this->assertEqualsWithDelta(1.3644, $pts[0][0], 0.0001);
        $this->assertEqualsWithDelta(50.0379, $pts[count($pts) - 1][0], 0.0001);
    }

    public function test_sea_shipment_keeps_its_sea_lane_waypoints(): void
    {
        $this->assertCount(3, app(PositionService::class)->polyline($this->shipment('sea')));
    }

    public function test_positions_expose_mode_heading_and_destination(): void
    {
        $this->shipment('air');
        $admin = User::factory()->create(['role' => 'admin']);

        $res = $this->actingAs($admin)->getJson('/live/positions')->assertOk()
            ->assertJsonPath('data.0.mode', 'air')
            ->assertJsonPath('data.0.destination', 'Frankfurt Airport')
            ->assertJsonPath('data.0.destination_country', 'Germany')
            ->assertJsonStructure(['data' => [['heading', 'lat', 'lng', 'progress', 'destination_id', 'origin_country']]]);

        $heading = $res->json('data.0.heading');
        $this->assertGreaterThanOrEqual(0, $heading);
        $this->assertLessThan(360, $heading);
    }

    public function test_weather_for_all_ports_uses_one_request_and_describes_conditions(): void
    {
        $this->shipment('air');                           // creates 2 locations: Germany, Singapore (sorted by country)
        Http::fake(['api.open-meteo.com/*' => Http::response([
            ['current' => ['time' => '2026-11-26T10:00', 'temperature_2m' => 28.4, 'wind_speed_10m' => 11.2, 'weather_code' => 0]],
            ['current' => ['time' => '2026-11-26T10:00', 'temperature_2m' => 31.0, 'wind_speed_10m' => 5.0, 'weather_code' => 95]],
        ])]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->getJson('/live/weather')->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.country', 'Germany')
            ->assertJsonPath('data.0.temperature_c', 28.4)
            ->assertJsonPath('data.0.text', 'Clear sky')
            ->assertJsonPath('data.1.text', 'Thunderstorm');

        Http::assertSentCount(1);
    }

    public function test_weather_text_and_country_follow_the_selected_language(): void
    {
        $this->shipment('air');
        Http::fake(['api.open-meteo.com/*' => Http::response([
            ['current' => ['time' => 't', 'temperature_2m' => 20, 'wind_speed_10m' => 1, 'weather_code' => 0]],
            ['current' => ['time' => 't', 'temperature_2m' => 30, 'wind_speed_10m' => 2, 'weather_code' => 61]],
        ])]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->withSession(['locale' => 'id'])
            ->getJson('/live/weather')->assertOk()
            ->assertJsonPath('data.0.country', 'Jerman')
            ->assertJsonPath('data.0.text', 'Cerah')
            ->assertJsonPath('data.1.text', 'Hujan');
    }

    public function test_weather_failure_is_reported_without_crashing(): void
    {
        $this->shipment('sea');
        Http::fake(['*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->getJson('/live/weather')->assertOk()
            ->assertJsonPath('available', false)
            ->assertJsonCount(0, 'data');
    }
}
