<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Open-Meteo (free, no API key). Weather is informational only - it is NOT a delay predictor. */
class WeatherService
{
    /** Reason of the last failure (shown in the UI when APP_DEBUG=true, always written to the log). */
    public ?string $lastError = null;

    private const CONDITIONS = [
        [[0], '☀️', 'Clear sky'],
        [[1, 2, 3], '⛅', 'Partly cloudy'],
        [[45, 48], '🌫️', 'Fog'],
        [[51, 53, 55, 56, 57], '🌦️', 'Drizzle'],
        [[61, 63, 65, 66, 67], '🌧️', 'Rain'],
        [[71, 73, 75, 77], '❄️', 'Snow'],
        [[80, 81, 82], '🌦️', 'Rain showers'],
        [[85, 86], '🌨️', 'Snow showers'],
        [[95, 96, 99], '⛈️', 'Thunderstorm'],
    ];

    private function client(int $timeout): PendingRequest
    {
        return Http::withOptions(['verify' => config('cargotrace.http_verify')])->timeout($timeout)->retry(1, 200, throw: false);
    }

    private function fail(string $msg): void
    {
        $this->lastError = $msg;
        Log::warning('Weather API: ' . $msg);
    }

    /** WMO weather code -> emoji + translated text. */
    public function describe(?int $code): array
    {
        foreach (self::CONDITIONS as [$codes, $icon, $text]) {
            if ($code !== null && in_array($code, $codes, true)) {
                return ['icon' => $icon, 'text' => __($text)];
            }
        }
        return ['icon' => '🌡️', 'text' => __('Unknown')];
    }

    /** Weather at one point (vessel / aircraft position). */
    public function current(float $lat, float $lng): ?array
    {
        $key = 'wx:' . round($lat, 1) . ':' . round($lng, 1);
        return Cache::remember($key, 600, function () use ($lat, $lng) {
            try {
                $res = $this->client(5)->get(config('cargotrace.weather_url'), [
                    'latitude' => $lat, 'longitude' => $lng, 'timezone' => 'UTC',
                    'current' => 'temperature_2m,wind_speed_10m,weather_code',
                ]);
                if (! $res->successful()) {
                    $this->fail('HTTP ' . $res->status() . ': ' . Str::limit(str_replace("\n", ' ', $res->body()), 160));
                    return null;
                }
                $c = $res->json('current');
                if (empty($c)) { $this->fail('Empty weather data'); return null; }
                return [
                    'temperature_c' => $c['temperature_2m'] ?? null,
                    'wind_kmh' => $c['wind_speed_10m'] ?? null,
                    'weather_code' => $c['weather_code'] ?? null,
                    'observed_at' => $c['time'] ?? null,
                    'source' => 'Open-Meteo',
                ];
            } catch (\Throwable $e) {                      // timeout / connection / SSL error
                $this->fail($e->getMessage());
                return null;
            }
        });
    }

    /** One request for all locations. @return array{0: ?array, 1: bool}  [rawCurrent[], networkDown] */
    private function fetchBatch(Collection $locations): array
    {
        try {
            $res = $this->client(8)->get(config('cargotrace.weather_url'), [
                'latitude' => $locations->pluck('latitude')->implode(','),
                'longitude' => $locations->pluck('longitude')->implode(','),
                'timezone' => 'UTC',
                'current' => 'temperature_2m,wind_speed_10m,weather_code',
            ]);
        } catch (\Throwable $e) {
            $this->fail($e->getMessage());
            return [null, true];                           // cannot reach the API at all: do not retry per location
        }
        if (! $res->successful()) {
            $this->fail('HTTP ' . $res->status() . ': ' . Str::limit(str_replace("\n", ' ', $res->body()), 160));
            return [null, false];
        }
        $json = $res->json();
        if (isset($json['current'])) $json = [$json];       // a single location returns an object
        if (! is_array($json) || count($json) !== $locations->count()) {
            $this->fail('Unexpected response shape (expected ' . $locations->count() . ' locations)');
            return [null, false];
        }
        return [array_map(fn ($r) => $r['current'] ?? null, array_values($json)), false];
    }

    /**
     * Weather for every port / airport (one request; falls back to one request per location if the batch
     * answer is unusable). Raw data is cached 10 min; text and country names are translated after the cache.
     *
     * @return array<int, array<string, mixed>>|null  null = service failed / empty data
     */
    public function forLocations(Collection $locations): ?array
    {
        $locations = $locations->values();
        if ($locations->isEmpty()) return [];

        $key = 'wx_locs:' . md5($locations->map(fn ($l) => $l->id . ':' . $l->latitude . ',' . $l->longitude)->implode('|'));
        $raw = Cache::remember($key, 600, function () use ($locations) {
            [$raw, $networkDown] = $this->fetchBatch($locations);
            if ($raw !== null || $networkDown) return $raw;

            $out = []; $any = false;                        // upstream answered, but not in the expected shape
            foreach ($locations as $l) {
                $c = $this->current((float) $l->latitude, (float) $l->longitude);
                $any = $any || $c !== null;
                $out[] = $c ? ['temperature_2m' => $c['temperature_c'], 'wind_speed_10m' => $c['wind_kmh'],
                               'weather_code' => $c['weather_code'], 'time' => $c['observed_at']] : null;
            }
            return $any ? $out : null;
        });
        if ($raw === null) return null;

        return $locations->map(function ($l, $i) use ($raw) {
            $c = $raw[$i] ?? null;
            $d = $this->describe(isset($c['weather_code']) ? (int) $c['weather_code'] : null);
            return [
                'id' => $l->id, 'name' => $l->name, 'code' => $l->code, 'type' => $l->type,
                'country' => __($l->country), 'lat' => $l->latitude, 'lng' => $l->longitude,
                'temperature_c' => $c['temperature_2m'] ?? null, 'wind_kmh' => $c['wind_speed_10m'] ?? null,
                'icon' => $d['icon'], 'text' => $d['text'], 'observed_at' => $c['time'] ?? null,
            ];
        })->all();
    }
}
