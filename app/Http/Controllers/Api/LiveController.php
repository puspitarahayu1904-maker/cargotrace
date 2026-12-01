<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\ExchangeRateService;
use App\Services\PositionService;
use App\Services\StatsService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class LiveController extends Controller
{
    /** Optional ?at=ISO lets the UI preview the fleet at an accelerated (simulated) time. */
    private function at(Request $r): Carbon
    {
        if ($r->filled('at')) {
            try {
                $t = Carbon::parse($r->query('at'));
                if ($t->between(now()->subDay(), now()->addDays(60))) return $t;
            } catch (\Throwable $e) {
            }
        }
        return now();
    }

    public function positions(Request $r, PositionService $pos, EtaService $eta)
    {
        $at = $this->at($r);
        $q = Shipment::visibleTo($r->user())->with(['origin', 'destination', 'carrier', 'exceptions', 'latestEvent']);
        $r->filled('shipment') ? $q->whereKey($r->integer('shipment')) : $q->where('status', 'IN_TRANSIT');

        $items = $q->get()->map(function (Shipment $s) use ($pos, $eta, $r, $at) {
            $p = $pos->position($s, $at);
            $a = $eta->assess($s);
            return $p + [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'status' => $s->status,
                'origin' => $s->origin->name,
                'destination' => $s->destination->name,
                'carrier' => $s->carrier->name,
                'mode' => $s->carrier->mode,
                'origin_id' => $s->origin_id,
                'destination_id' => $s->destination_id,
                'origin_country' => __($s->origin->country),
                'destination_country' => __($s->destination->country),
                'severity' => $a['severity'],
                'delay_hours' => $a['delay_hours'],
                'eta' => $a['estimated_arrival_at'],
                'last_event' => $s->latestEvent ? [
                    'type' => $s->latestEvent->event_type,
                    'at' => $s->latestEvent->occurred_at->toIso8601String(),
                    'location' => $s->latestEvent->location_name,
                ] : null,
                'route' => $r->boolean('routes') ? $pos->polyline($s) : null,
            ];
        });

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'as_of' => $at->toIso8601String(),
            'data' => $items,
        ]);
    }

    public function stats(Request $r, StatsService $stats)
    {
        return response()->json($stats->for($r->user()));
    }

    public function weather(Request $r, Shipment $shipment, PositionService $pos, WeatherService $wx)
    {
        Gate::authorize('view', $shipment);
        $p = $pos->position($shipment->load('origin', 'destination', 'exceptions'), now());
        $data = $wx->current($p['lat'], $p['lng']);
        if ($data) {
            $data += $wx->describe(isset($data['weather_code']) ? (int) $data['weather_code'] : null);
        }
        return response()->json([
            'available' => $data !== null,
            'position' => $p,
            'data' => $data,
            'note' => $data ? __('Informational only; weather is not used to predict delays.') : __('Weather service unavailable or returned no data.'),
        ]);
    }

    /** Weather at every port and airport (one upstream request, cached 10 minutes). */
    public function weatherAll(Request $r, WeatherService $wx)
    {
        $data = $wx->forLocations(Location::orderBy('country')->orderBy('name')->get());
        return response()->json([
            'available' => $data !== null,
            'data' => $data ?? [],
            'note' => $data !== null
                ? __('Informational only; weather is not used to predict delays.')
                : __('Weather service unavailable or returned no data.'),
            'error' => ($data === null && config('app.debug')) ? $wx->lastError : null,   // reason, only in debug mode
        ]);
    }

    /** Currency of every country that has a port/airport, and what 1 unit is worth in Rupiah. */
    public function currency(Request $r, ExchangeRateService $fx)
    {
        $fxData = $fx->idrRates();
        $rates = $fxData['rates'] ?? [];

        $rows = []; $byLocation = [];
        foreach (Location::orderBy('country')->orderBy('name')->get() as $l) {
            $code = $l->currencyCode();
            if (! $code) continue;
            $byLocation[(string) $l->id] = $code;
            $rows[$l->country] ??= ['country' => __($l->country), 'code' => $code, 'name' => $fx->name($code)];
        }
        $rows = collect($rows)->map(fn ($row) => $row + ['idr_per_unit' => isset($rates[$row['code']]) ? round($rates[$row['code']], 4) : null])->values()->all();
        $used = array_unique(array_values($byLocation));

        return response()->json([
            'available' => $fxData !== null,
            'base' => 'IDR',
            'updated_at' => $fxData['updated'] ?? null,
            'rows' => $rows,
            'by_location' => (object) $byLocation,
            'rates' => (object) collect($used)->filter(fn ($c) => isset($rates[$c]))->mapWithKeys(fn ($c) => [$c => round($rates[$c], 4)])->all(),
            'attribution' => 'Rates By Exchange Rate API (exchangerate-api.com)',
            'error' => ($fxData === null && config('app.debug')) ? $fx->lastError : null,
        ]);
    }
}
