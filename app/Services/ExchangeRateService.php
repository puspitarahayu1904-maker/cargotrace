<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Exchange rates from open.er-api.com (Exchange Rate API open endpoint: no key, updated once a day,
 * attribution required). Everything is converted to "how many Rupiah for 1 unit of currency X".
 * Rates are indicative only.
 */
class ExchangeRateService
{
    public ?string $lastError = null;

    public function name(string $code): string
    {
        $n = config('cargotrace.currency_names')[$code] ?? null;
        return $n ? __($n) : $code;
    }

    /** @return array{updated: ?string, rates: array<string, float>}|null  rates = IDR per 1 unit; null = service failed */
    public function idrRates(): ?array
    {
        return Cache::remember('fx_idr_rates', 6 * 3600, function () {
            try {
                $res = Http::withOptions(['verify' => config('cargotrace.http_verify')])
                    ->timeout(8)->retry(1, 200, throw: false)->get(config('cargotrace.exchange_url'));

                if (! $res->successful()) {
                    $this->lastError = 'HTTP ' . $res->status() . ': ' . Str::limit(str_replace("\n", ' ', $res->body()), 160);
                    Log::warning('Exchange rate API failed: ' . $this->lastError);
                    return null;
                }
                $json = $res->json();
                $rates = $json['rates'] ?? null;
                if (($json['result'] ?? 'success') === 'error' || ! is_array($rates) || empty($rates['IDR'])) {
                    $this->lastError = 'Unexpected response: ' . Str::limit(json_encode($json['error-type'] ?? $json), 160);
                    Log::warning('Exchange rate API: ' . $this->lastError);
                    return null;
                }

                $idr = (float) $rates['IDR'];                    // rates are per 1 USD
                $out = [];
                foreach ($rates as $code => $r) {
                    if ((float) $r > 0) $out[$code] = $idr / (float) $r;
                }
                return ['updated' => $json['time_last_update_utc'] ?? null, 'rates' => $out];
            } catch (\Throwable $e) {
                $this->lastError = $e->getMessage();
                Log::warning('Exchange rate API failed: ' . $e->getMessage());
                return null;
            }
        });
    }
}
