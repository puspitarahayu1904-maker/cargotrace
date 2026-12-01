<?php

namespace App\Services;

use App\Models\Shipment;
use Illuminate\Support\Carbon;

/**
 * Computes where a shipment is at a given moment. This is a deterministic simulation
 * (no physical GPS): position = progress along the route polyline, where progress is
 * derived from departure time, planned transit time and exception stalls.
 * Sea freight follows hand-defined sea-lane waypoints; air freight follows a great-circle arc.
 */
class PositionService
{
    public function isAir(Shipment $s): bool
    {
        return ($s->carrier?->mode ?? 'sea') === 'air';
    }

    public function polyline(Shipment $s): array
    {
        $o = $s->origin;
        $d = $s->destination;
        $start = [(float) $o->latitude, (float) $o->longitude];
        $end = [(float) $d->latitude, (float) $d->longitude];

        if ($this->isAir($s)) {
            return self::greatCircle($start, $end);
        }

        $pts = [$start];
        foreach ($s->route_waypoints ?? [] as $w) {
            $pts[] = [(float) $w[0], (float) $w[1]];
        }
        $pts[] = $end;
        return $pts;
    }

    /** Points along the great-circle between $a and $b (spherical interpolation). */
    public static function greatCircle(array $a, array $b, int $n = 48): array
    {
        $lat1 = deg2rad($a[0]); $lon1 = deg2rad($a[1]);
        $lat2 = deg2rad($b[0]); $lon2 = deg2rad($b[1]);
        $d = 2 * asin(min(1, sqrt(sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lon2 - $lon1) / 2) ** 2)));
        if ($d < 1e-9) return [$a, $b];

        $pts = [];
        for ($i = 0; $i <= $n; $i++) {
            $f = $i / $n;
            $A = sin((1 - $f) * $d) / sin($d);
            $B = sin($f * $d) / sin($d);
            $x = $A * cos($lat1) * cos($lon1) + $B * cos($lat2) * cos($lon2);
            $y = $A * cos($lat1) * sin($lon1) + $B * cos($lat2) * sin($lon2);
            $z = $A * sin($lat1) + $B * sin($lat2);
            $pts[] = [rad2deg(atan2($z, sqrt($x * $x + $y * $y))), rad2deg(atan2($y, $x))];
        }
        $pts[0] = $a;
        $pts[$n] = $b;
        return $pts;
    }

    public static function km(array $a, array $b): float
    {
        $r = 6371.0;
        $dLat = deg2rad($b[0] - $a[0]);
        $dLng = deg2rad($b[1] - $a[1]);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLng / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($h)));
    }

    /** Initial compass bearing (0-360, 0 = north) from $a to $b. */
    public static function bearing(array $a, array $b): float
    {
        $dLng = deg2rad($b[1] - $a[1]);
        $y = sin($dLng) * cos(deg2rad($b[0]));
        $x = cos(deg2rad($a[0])) * sin(deg2rad($b[0])) - sin(deg2rad($a[0])) * cos(deg2rad($b[0])) * cos($dLng);
        return fmod(rad2deg(atan2($y, $x)) + 360, 360);
    }

    public function length(array $pts): float
    {
        $sum = 0.0;
        for ($i = 0; $i < count($pts) - 1; $i++) {
            $sum += self::km($pts[$i], $pts[$i + 1]);
        }
        return $sum;
    }

    /** Point at fraction $f (0..1) of the total polyline length. */
    public function pointAt(array $pts, float $f): array
    {
        $target = $this->length($pts) * max(0.0, min(1.0, $f));
        $acc = 0.0;
        $last = count($pts) - 2;
        for ($i = 0; $i <= $last; $i++) {
            $seg = self::km($pts[$i], $pts[$i + 1]);
            if ($acc + $seg >= $target || $i === $last) {
                $t = $seg > 0 ? max(0.0, min(1.0, ($target - $acc) / $seg)) : 0.0;
                return [
                    $pts[$i][0] + ($pts[$i + 1][0] - $pts[$i][0]) * $t,
                    $pts[$i][1] + ($pts[$i + 1][1] - $pts[$i][1]) * $t,
                ];
            }
            $acc += $seg;
        }
        return $pts[0];
    }

    /** Direction of travel at fraction $f of the route (used to rotate the aircraft icon). */
    public function heading(array $pts, float $f): float
    {
        $f = max(0.0, min(1.0, $f));
        $a = $this->pointAt($pts, max(0.0, $f - 0.01));
        $b = $this->pointAt($pts, min(1.0, $f + 0.01));
        if ($a === $b) {
            $a = $pts[count($pts) - 2];
            $b = $pts[count($pts) - 1];
        }
        return self::bearing($a, $b);
    }

    public function progress(Shipment $s, Carbon $at): float
    {
        if ($s->status === 'DELIVERED') return 1.0;
        if (in_array($s->status, ['CREATED', 'BOOKED', 'PICKED_UP', 'CANCELLED'], true)) return 0.0;

        $planned = app(EtaService::class)->plannedHours($s);
        $start = $s->departed_at ?? $s->expected_departure_at;
        $elapsed = ($at->getTimestamp() - $start->getTimestamp()) / 3600;

        // Exceptions stall the vehicle for up to `delay_hours`, starting when detected.
        $stall = 0.0;
        foreach ($s->exceptions as $e) {
            $since = ($at->getTimestamp() - $e->detected_at->getTimestamp()) / 3600;
            $stall += max(0.0, min((float) $e->delay_hours, $since));
        }
        return max(0.0, min(1.0, ($elapsed - $stall) / $planned));
    }

    public function position(Shipment $s, ?Carbon $at = null): array
    {
        $at ??= now();
        $pts = $this->polyline($s);
        $p = $this->progress($s, $at);
        [$lat, $lng] = $this->pointAt($pts, $p);
        return [
            'lat' => round($lat, 5), 'lng' => round($lng, 5),
            'progress' => round($p, 4), 'heading' => round($this->heading($pts, $p), 1),
        ];
    }
}
