<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Nominatim (OpenStreetMap) geocoding. Respect their usage policy: identify the app, cache, low volume. */
class GeocodingService
{
    /** @return array<int, array{name:string,lat:float,lng:float,country:?string}>|null  null = service failed */
    public function search(string $q): ?array
    {
        $q = trim($q);
        if (mb_strlen($q) < 3) return [];

        return Cache::remember('geo:' . md5(mb_strtolower($q)), 86400, function () use ($q) {
            try {
                $res = Http::withOptions(['verify' => config('cargotrace.http_verify')])->timeout(6)
                    ->withHeaders(['User-Agent' => config('app.name', 'CargoTrace') . '/1.0 (university project)'])
                    ->get(config('cargotrace.geocode_url'), ['q' => $q, 'format' => 'jsonv2', 'limit' => 5, 'addressdetails' => 1]);

                if (! $res->successful()) return null;

                return collect($res->json() ?? [])
                    ->filter(fn ($r) => isset($r['lat'], $r['lon']))
                    ->map(fn ($r) => [
                        'name' => $r['display_name'] ?? '',
                        'lat' => (float) $r['lat'],
                        'lng' => (float) $r['lon'],
                        'country' => $r['address']['country'] ?? null,
                    ])->values()->all();
            } catch (\Throwable $e) {
                Log::warning('Geocoding failed: ' . $e->getMessage());
                return null;
            }
        });
    }
}
