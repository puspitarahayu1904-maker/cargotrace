<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyAndNetworkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function locations(): void
    {
        foreach ([['Rotterdam', 'NLRTM', 'Germany', 51.9, 4.1], ['Belawan', 'IDBLW', 'Indonesia', 3.78, 98.7], ['Singapore', 'SGSIN', 'Singapore', 1.26, 103.8]] as [$n, $c, $country, $lat, $lng]) {
            Location::create(['name' => $n, 'code' => $c, 'country' => $country, 'type' => 'port', 'latitude' => $lat, 'longitude' => $lng]);
        }
    }

    private function fakeRates(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response([
            'result' => 'success', 'base_code' => 'USD', 'time_last_update_utc' => 'Thu, 26 Nov 2026 00:00:01 +0000',
            'rates' => ['USD' => 1, 'IDR' => 16000, 'EUR' => 0.8, 'SGD' => 1.25],
        ])]);
    }

    public function test_rates_are_converted_to_rupiah_per_country(): void
    {
        $this->locations();
        $this->fakeRates();

        $res = $this->actingAs($this->admin())->getJson('/live/currency')->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonCount(3, 'rows')
            ->assertJsonPath('rows.0.country', 'Germany')
            ->assertJsonPath('rows.0.code', 'EUR')
            ->assertJsonPath('rows.1.code', 'IDR')
            ->assertJsonPath('rows.2.code', 'SGD');

        $this->assertEqualsWithDelta(20000, $res->json('rows.0.idr_per_unit'), 0.01);   // 16000 / 0.8
        $this->assertEqualsWithDelta(1, $res->json('rows.1.idr_per_unit'), 0.0001);     // Rupiah itself
        $this->assertEqualsWithDelta(12800, $res->json('rows.2.idr_per_unit'), 0.01);   // 16000 / 1.25
        $this->assertEqualsWithDelta(20000, $res->json('rates.EUR'), 0.01);
    }

    public function test_currency_service_failure_is_reported_without_crashing(): void
    {
        $this->locations();
        Http::fake(['*' => Http::response([], 500)]);

        $this->actingAs($this->admin())->getJson('/live/currency')->assertOk()
            ->assertJsonPath('available', false)
            ->assertJsonCount(3, 'rows')
            ->assertJsonPath('rows.0.idr_per_unit', null);
    }

    public function test_country_and_currency_names_follow_the_selected_language(): void
    {
        $this->locations();
        $this->fakeRates();

        $this->actingAs($this->admin())->withSession(['locale' => 'id'])->getJson('/live/currency')->assertOk()
            ->assertJsonPath('rows.0.country', 'Jerman')
            ->assertJsonPath('rows.0.name', 'Euro')
            ->assertJsonPath('rows.1.name', 'Rupiah Indonesia')
            ->assertJsonPath('rows.2.name', 'Dolar Singapura');
    }

    public function test_location_currency_falls_back_to_country_default_and_can_be_overridden(): void
    {
        $base = ['code' => 'X1', 'type' => 'port', 'latitude' => 0, 'longitude' => 0];
        $this->assertSame('EUR', Location::create($base + ['name' => 'A', 'country' => 'Germany'])->currencyCode());
        $this->assertSame('CHF', Location::create(['code' => 'X2', 'name' => 'B', 'country' => 'Germany', 'currency' => 'CHF', 'type' => 'port', 'latitude' => 0, 'longitude' => 0])->currencyCode());
        $this->assertNull(Location::create(['code' => 'X3', 'name' => 'C', 'country' => 'Atlantis', 'type' => 'port', 'latitude' => 0, 'longitude' => 0])->currencyCode());
    }

    public function test_admin_can_save_a_currency_code_and_invalid_codes_are_rejected(): void
    {
        $admin = $this->admin();
        $row = ['name' => 'Colombo', 'code' => 'LKCMB', 'country' => 'Sri Lanka', 'type' => 'port', 'latitude' => 6.95, 'longitude' => 79.85];

        $this->actingAs($admin)->post('/admin/locations', $row + ['currency' => 'lkr']);
        $this->assertDatabaseHas('locations', ['code' => 'LKCMB', 'currency' => 'LKR']);

        $this->actingAs($admin)->post('/admin/locations', ['code' => 'LKXXX', 'currency' => 'EURO'] + $row)
            ->assertSessionHasErrors('currency');
    }

    public function test_weather_falls_back_to_one_request_per_location_when_the_batch_answer_is_unusable(): void
    {
        $this->locations();
        // an object instead of a list of 3 -> shape mismatch -> per-location requests
        Http::fake(['api.open-meteo.com/*' => Http::response(['current' => ['time' => 't', 'temperature_2m' => 25, 'wind_speed_10m' => 3, 'weather_code' => 1]])]);

        $this->actingAs($this->admin())->getJson('/live/weather')->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.temperature_c', 25);

        Http::assertSentCount(4);   // 1 batch + 3 individual
    }

    public function test_weather_failure_reason_is_visible_in_debug_mode_only(): void
    {
        $this->locations();
        Http::fake(function () {
            throw new ConnectionException('cURL error 60: SSL certificate problem: unable to get local issuer certificate');
        });

        config(['app.debug' => true]);
        $res = $this->actingAs($this->admin())->getJson('/live/weather')->assertOk()
            ->assertJsonPath('available', false);
        $this->assertStringContainsString('SSL certificate', (string) $res->json('error'));

        config(['app.debug' => false]);
        \Illuminate\Support\Facades\Cache::flush();
        $this->actingAs($this->admin())->getJson('/live/weather')->assertOk()->assertJsonPath('error', null);
    }

    public function test_sidebar_navigation_is_rendered_and_admin_links_are_role_based(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertOk()
            ->assertSee('id="sidebar"', false)
            ->assertSee(route('admin.users.index'), false)
            ->assertSee('id="clock-utc"', false);

        $this->actingAs(User::factory()->create(['role' => 'customer']))->get('/dashboard')->assertOk()
            ->assertSee('id="sidebar"', false)
            ->assertDontSee(route('admin.users.index'), false);
    }
}
