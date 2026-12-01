<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CheckNetwork extends Command
{
    protected $signature = 'cargotrace:check-network';
    protected $description = 'Test the external APIs (weather, exchange rates, geocoding) from this machine';

    public function handle(): int
    {
        $all = true;
        $targets = [
            'Weather (Open-Meteo)' => [config('cargotrace.weather_url'), ['latitude' => 1.2644, 'longitude' => 103.8222, 'current' => 'temperature_2m,weather_code', 'timezone' => 'UTC']],
            'Exchange rates (Exchange Rate API)' => [config('cargotrace.exchange_url'), []],
            'Geocoding (Nominatim)' => [config('cargotrace.geocode_url'), ['q' => 'Singapore', 'format' => 'jsonv2', 'limit' => 1]],
        ];

        foreach ($targets as $label => [$url, $params]) {
            $this->line("-> {$label}: {$url}");
            try {
                $res = Http::withOptions(['verify' => config('cargotrace.http_verify')])
                    ->withHeaders(['User-Agent' => 'CargoTrace/1.0 (university project)'])
                    ->timeout(10)->get($url, $params);
                $this->line('   HTTP ' . $res->status() . '  ' . Str::limit(str_replace("\n", ' ', $res->body()), 110));
                $all = $all && $res->successful();
            } catch (\Throwable $e) {
                $all = false;
                $this->error('   ' . $e->getMessage());
                if (str_contains($e->getMessage(), 'cURL error 60') || str_contains($e->getMessage(), 'SSL')) {
                    $this->warn('   Hint: PHP cannot verify SSL certificates. Download https://curl.se/ca/cacert.pem, save it (e.g. D:\laragon\etc\ssl\cacert.pem),');
                    $this->warn('   set  curl.cainfo  and  openssl.cafile  to that path in php.ini, restart the server.');
                    $this->warn('   Quick LOCAL-ONLY test: put CARGOTRACE_HTTP_VERIFY=false in .env (never in production).');
                }
            }
        }

        $all ? $this->info('All external APIs are reachable.') : $this->warn('Some external APIs failed - see the messages above.');
        return $all ? self::SUCCESS : self::FAILURE;
    }
}
