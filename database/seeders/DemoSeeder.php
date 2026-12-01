<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\Notifier;
use App\Services\PositionService;
use App\Support\RouteCatalog;
use Illuminate\Database\Seeder;

/**
 * Demo data. Ports/coordinates are real; carriers and shipments are SYNTHETIC but consistent:
 * every date is generated relative to "now", so the fleet is always mid-voyage when you seed.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // ---- users (password: "password") ----
        User::forceCreate(['name' => 'Admin CargoTrace', 'email' => 'admin@cargotrace.test', 'password' => 'password', 'role' => 'admin']);
        User::forceCreate(['name' => 'Ops Operator', 'email' => 'operator@cargotrace.test', 'password' => 'password', 'role' => 'operator']);
        $c1 = User::forceCreate(['name' => 'Sinar Nusantara Trading', 'email' => 'customer1@cargotrace.test', 'password' => 'password', 'role' => 'customer', 'company' => 'PT Sinar Nusantara']);
        $c2 = User::forceCreate(['name' => 'Atlas Retail', 'email' => 'customer2@cargotrace.test', 'password' => 'password', 'role' => 'customer', 'company' => 'Atlas Retail BV']);

        $op2 = User::forceCreate(['name' => 'Second Operator', 'email' => 'operator2@cargotrace.test', 'password' => 'password', 'role' => 'operator']);

        // ---- real ports ----
        $L = [];
        foreach ([
            ['Singapore', 'SGSIN', 'Singapore', 1.2644, 103.8222],
            ['Rotterdam', 'NLRTM', 'Netherlands', 51.9496, 4.1403],
            ['Belawan (Medan)', 'IDBLW', 'Indonesia', 3.7833, 98.7167],
            ['Shanghai (Yangshan)', 'CNSHA', 'China', 30.6300, 122.0600],
            ['Jebel Ali (Dubai)', 'AEJEA', 'UAE', 25.0112, 55.0610],
            ['Nhava Sheva (Mumbai)', 'INNSA', 'India', 18.9500, 72.9500],
            ['New York / New Jersey', 'USNYC', 'USA', 40.6840, -74.1500],
            ['Santos', 'BRSSZ', 'Brazil', -23.9608, -46.3336],
            ['Fremantle (Perth)', 'AUFRE', 'Australia', -32.0569, 115.7439],
        ] as [$n, $code, $country, $lat, $lng]) {
            $L[$code] = Location::create(['name' => $n, 'code' => $code, 'country' => $country, 'currency' => config('cargotrace.country_currency')[$country] ?? null, 'type' => 'port', 'latitude' => $lat, 'longitude' => $lng]);
        }

        // ---- real airports (IATA) ----
        foreach ([
            ['Kualanamu Intl (Medan)', 'KNO', 'Indonesia', 3.6422, 98.8853],
            ['Soekarno-Hatta (Jakarta)', 'CGK', 'Indonesia', -6.1256, 106.6559],
            ['Changi Airport', 'SIN', 'Singapore', 1.3644, 103.9915],
            ['Dubai Intl', 'DXB', 'UAE', 25.2532, 55.3657],
            ['Frankfurt Airport', 'FRA', 'Germany', 50.0379, 8.5622],
            ['John F. Kennedy Intl', 'JFK', 'USA', 40.6413, -73.7781],
            ['Sydney Kingsford Smith', 'SYD', 'Australia', -33.9399, 151.1753],
        ] as [$n, $code, $country, $lat, $lng]) {
            $L[$code] = Location::create(['name' => $n, 'code' => $code, 'country' => $country, 'currency' => config('cargotrace.country_currency')[$country] ?? null, 'type' => 'airport', 'latitude' => $lat, 'longitude' => $lng]);
        }

        // ---- fictional carriers (real carrier integration is out of scope) ----
        $K = [];
        foreach ([['Nusantara Ocean Lines', 'NOL', 'sea'], ['Meridian Container Line', 'MCL', 'sea'], ['Borealis Freight', 'BOF', 'sea'], ['Tasman Pacific Shipping', 'TPS', 'sea'],
                  ['Nusantara Air Cargo', 'NAC', 'air'], ['Meridian Air Freight', 'MAF', 'air']] as [$n, $code, $mode]) {
            $K[$code] = Carrier::create(['name' => $n, 'code' => $code, 'mode' => $mode]);
        }

        // ---- shipments: [from, to, carrier, customer, cargo, kg, state, progress, late(h), exceptions] ----
        // exception = [type, severity, delay_hours, status, hours_ago]
        $plan = [
            ['SGSIN', 'NLRTM', 'MCL', $c1, 'Electronics', 18400, 'transit', 0.35, 0, []],
            ['SGSIN', 'NLRTM', 'NOL', $c2, 'Machinery parts', 22150, 'transit', 0.70, 0, [['WEATHER_DELAY', 'MEDIUM', 10, 'INVESTIGATING', 5]]],
            ['IDBLW', 'NLRTM', 'NOL', $c1, 'Palm-oil derivatives', 24000, 'transit', 0.20, 0, [['PORT_CONGESTION', 'HIGH', 30, 'OPEN', 12]]],
            ['IDBLW', 'NLRTM', 'MCL', $c1, 'Coffee beans', 16500, 'delivered', 1, 0, []],
            ['IDBLW', 'SGSIN', 'NOL', $c2, 'Rubber', 12800, 'transit', 0.50, 0, []],
            ['SGSIN', 'AUFRE', 'TPS', $c2, 'Consumer goods', 9700, 'transit', 0.60, 0, [['DOCUMENTATION_ISSUE', 'LOW', 5, 'OPEN', 3]]],
            ['SGSIN', 'AUFRE', 'TPS', $c1, 'Chemicals (non-haz)', 14100, 'delivered', 1, 14, []],
            ['NLRTM', 'USNYC', 'BOF', $c2, 'Auto parts', 19800, 'transit', 0.45, 0, []],
            ['NLRTM', 'USNYC', 'BOF', $c1, 'Pharma (temp. controlled)', 6200, 'transit', 0.80, 0, [['WEATHER_DELAY', 'MEDIUM', 20, 'INVESTIGATING', 8]]],
            ['BRSSZ', 'NLRTM', 'MCL', $c2, 'Soybean meal', 27000, 'transit', 0.50, 0, [['CUSTOMS_HOLD', 'HIGH', 40, 'OPEN', 14]]],
            ['CNSHA', 'SGSIN', 'NOL', $c1, 'Textiles', 11200, 'transit', 0.55, 0, []],
            ['CNSHA', 'NLRTM', 'MCL', $c2, 'Furniture', 20500, 'transit', 0.25, 0, []],
            ['AEJEA', 'INNSA', 'BOF', $c1, 'Steel coils', 25000, 'transit', 0.50, 0, []],
            ['AEJEA', 'INNSA', 'BOF', $c2, 'Dates & food', 8900, 'booked', 0, 0, []],
            ['SGSIN', 'NLRTM', 'MCL', $c1, 'LED lighting', 7600, 'created', 0, 0, []],
            // ---- air freight ----
            ['KNO', 'SIN', 'NAC', $c1, 'Electronics (air freight)', 2400, 'transit', 0.50, 0, []],
            ['CGK', 'DXB', 'MAF', $c2, 'Fashion garments', 5200, 'transit', 0.40, 0, [['WEATHER_DELAY', 'LOW', 4, 'OPEN', 2]]],
            ['SIN', 'FRA', 'MAF', $c1, 'Pharma (temp. controlled)', 3100, 'transit', 0.30, 0, []],
            ['FRA', 'JFK', 'NAC', $c2, 'Machine parts', 4600, 'transit', 0.65, 0, [['CUSTOMS_HOLD', 'MEDIUM', 7, 'INVESTIGATING', 3]]],
            ['DXB', 'SYD', 'NAC', $c1, 'Perishables', 2800, 'transit', 0.55, 0, []],
            ['CGK', 'SIN', 'MAF', $c2, 'Spare parts', 900, 'delivered', 1, 3, []],
        ];

        $pos = app(PositionService::class);
        $eta = app(EtaService::class);
        $n = 0;

        foreach ($plan as [$from, $to, $carrier, $cust, $cargo, $kg, $state, $p, $late, $excs]) {
            $n++;
            $now = now();
            $isAir = $K[$carrier]->mode === 'air';
            $wp = $isAir ? [] : RouteCatalog::waypoints($L[$from], $L[$to]);
            $pa = [$L[$from]->latitude, $L[$from]->longitude];
            $pb = [$L[$to]->latitude, $L[$to]->longitude];
            $pts = $isAir ? PositionService::greatCircle($pa, $pb) : array_merge([$pa], $wp, [$pb]);
            $planned = max($isAir ? 6 : 24, $pos->length($pts) / config($isAir ? 'cargotrace.air_speed_kmh' : 'cargotrace.avg_speed_kmh'));
            $stalled = collect($excs)->sum(fn ($e) => min($e[2], $e[4]));

            if ($state === 'transit') {
                $dep = $now->copy()->subMinutes((int) (($p * $planned + $stalled) * 60));
            } elseif ($state === 'delivered') {
                $dep = $now->copy()->subMinutes((int) (($planned + $late + 36) * 60));
            } else {
                $dep = $now->copy()->addDays($state === 'booked' ? 2 : 5);
            }
            $arr = $dep->copy()->addMinutes((int) ($planned * 60));

            $s = new Shipment([
                'customer_id' => $cust->id, 'carrier_id' => $K[$carrier]->id,
                'origin_id' => $L[$from]->id, 'destination_id' => $L[$to]->id,
                'cargo_type' => $cargo, 'weight_kg' => $kg, 'volume_cbm' => round($kg / 380, 1),
                'expected_departure_at' => $dep, 'expected_arrival_at' => $arr,
            ]);
            $s->shipment_number = sprintf('CT-%s-%04d', $now->format('ymd'), 1000 + $n);
            $s->status = match ($state) { 'transit' => 'IN_TRANSIT', 'delivered' => 'DELIVERED', 'booked' => 'BOOKED', default => 'CREATED' };
            $s->route_waypoints = $wp;
            $s->created_by = 2;
            $s->operator_id = ($n % 5 === 0) ? $op2->id : 2;   // some shipments belong to the second operator
            if ($state === 'transit') $s->departed_at = $dep;
            if ($state === 'delivered') { $s->departed_at = $dep; $s->delivered_at = $arr->copy()->addHours($late); }
            $s->save();
            $s->items()->create(['description' => $cargo, 'quantity' => max(1, intdiv($kg, 1000)), 'weight_kg' => $kg]);

            $ev = fn ($type, $at, $lat, $lng, $loc, $desc, $exc = false) => $s->events()->create([
                'event_type' => $type, 'occurred_at' => $at, 'latitude' => $lat, 'longitude' => $lng,
                'location_name' => $loc, 'description' => $desc, 'is_exception' => $exc, 'created_by' => 2,
            ]);
            $o = $L[$from];
            $d = $L[$to];

            $ev('CREATED', $state === 'created' || $state === 'booked' ? $now->copy()->subDay() : $dep->copy()->subDays(4), $o->latitude, $o->longitude, $o->name, 'Shipment created.');
            if ($state !== 'created') {
                $ev('BOOKED', $state === 'booked' ? $now->copy()->subHours(20) : $dep->copy()->subDays(3), $o->latitude, $o->longitude, $o->name, 'Booking confirmed by carrier.');
            }
            if (in_array($state, ['transit', 'delivered'], true)) {
                $ev('PICKED_UP', $dep->copy()->subHours(8), $o->latitude, $o->longitude, $o->name, 'Cargo picked up and gated in at origin terminal.');
                $ev('IN_TRANSIT', $dep, $o->latitude, $o->longitude, $o->name, $isAir ? 'Aircraft departed origin.' : 'Vessel departed origin.');

                $upTo = $state === 'delivered' ? 0.9 : $p;
                for ($f = 0.1; $f < $upTo - 0.01; $f += 0.1) {
                    [$la, $lo] = $pos->pointAt($pts, $f);
                    $at = $dep->copy()->addMinutes((int) ($f * $planned * 60));
                    if ($at->isAfter($now->copy()->subMinutes(10))) break;
                    $ev('CHECKPOINT', $at, round($la, 5), round($lo, 5), sprintf($isAir ? 'In flight (%.1f, %.1f)' : 'At sea (%.1f, %.1f)', $la, $lo), 'Position report ' . (int) ($f * 100) . '% of route.');
                }
            }
            if ($state === 'delivered') {
                $ev('DELIVERED', $s->delivered_at, $d->latitude, $d->longitude, $d->name, 'Delivered to consignee.');
            }

            foreach ($excs as [$type, $sev, $delay, $status, $ago]) {
                $detected = $now->copy()->subHours($ago);
                $s->exceptions()->create([
                    'type' => $type, 'severity' => $sev, 'status' => $status, 'delay_hours' => $delay,
                    'description' => str_replace('_', ' ', ucfirst(strtolower($type))) . ' reported by terminal operator.',
                    'detected_at' => $detected, 'created_by' => 2,
                ]);
                $fracAt = max(0, min(1, $p + ($stalled - $ago) / $planned));
                [$la, $lo] = $pos->pointAt($pts, $fracAt);
                $ev('CHECKPOINT', $detected, round($la, 5), round($lo, 5), 'Exception reported', "$type ($sev) +{$delay}h", true);
            }
            if ($state === 'delivered' && $late > 0) {
                $s->exceptions()->create([
                    'type' => 'DOCUMENTATION_ISSUE', 'severity' => 'MEDIUM', 'status' => 'RESOLVED', 'delay_hours' => $late,
                    'description' => 'Missing documents at destination, resolved.',
                    'detected_at' => $dep->copy()->addMinutes((int) ($planned * 30)), 'resolved_at' => $s->delivered_at->copy()->subHours(2), 'created_by' => 2,
                ]);
            }

            $eta->refresh($s);
            if ($eta->assess($s)['alert']) {
                Notifier::to(Notifier::stakeholders($s), $s, "{$s->shipment_number} is delayed by {$eta->assess($s)['delay_hours']}h.");
            }
        }
    }
}
