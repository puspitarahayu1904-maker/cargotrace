<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Shipment;
use Illuminate\Support\Carbon;

/** Deterministic ETA / delay rules (no AI). Thresholds come from config/cargotrace.php. */
class EtaService
{
    public function severity(float $delayHours): ?string
    {
        if ($delayHours <= 0) return null;
        $c = $this->thresholds();
        if ($delayHours <= $c['low_max']) return 'LOW';
        if ($delayHours <= $c['medium_max']) return 'MEDIUM';
        return 'HIGH';
    }

    /** Admin settings (DB) override the .env/config defaults. */
    public function thresholds(): array
    {
        $d = config('cargotrace.delay');
        return [
            'low_max' => (int) Setting::read('delay.low_max', $d['low_max']),
            'medium_max' => (int) Setting::read('delay.medium_max', $d['medium_max']),
            'alert_hours' => (int) Setting::read('delay.alert_hours', $d['alert_hours']),
        ];
    }

    public function plannedHours(Shipment $s): float
    {
        $h = ($s->expected_arrival_at->getTimestamp() - $s->expected_departure_at->getTimestamp()) / 3600;
        return max(1.0, $h);
    }

    public function exceptionHours(Shipment $s): float
    {
        return (float) ($s->relationLoaded('exceptions')
            ? $s->exceptions->sum('delay_hours')
            : $s->exceptions()->sum('delay_hours'));
    }

    public function estimate(Shipment $s): Carbon
    {
        if ($s->status === 'DELIVERED' && $s->delivered_at) return $s->delivered_at->copy();
        $start = $s->departed_at ?? $s->expected_departure_at;
        $minutes = (int) round(($this->plannedHours($s) + $this->exceptionHours($s)) * 60);
        return $start->copy()->addMinutes($minutes);
    }

    public function refresh(Shipment $s): Shipment
    {
        $s->unsetRelation('exceptions');
        $s->estimated_arrival_at = $this->estimate($s);
        $s->save();
        return $s;
    }

    /** Explains the delay with the values that were used. */
    public function assess(Shipment $s): array
    {
        $est = $s->estimated_arrival_at ?? $this->estimate($s);
        $hours = round(($est->getTimestamp() - $s->expected_arrival_at->getTimestamp()) / 3600, 1);
        $c = $this->thresholds();
        $exc = $this->exceptionHours($s);

        return [
            'delayed' => $hours > 0,
            'delay_hours' => max(0.0, $hours),
            'severity' => $this->severity($hours),
            'expected_arrival_at' => $s->expected_arrival_at->toIso8601String(),
            'estimated_arrival_at' => $est->toIso8601String(),
            'alert' => $hours >= $c['alert_hours'],
            'reason' => $hours > 0
                ? __('ETA is :hours h after the expected arrival (planned transit :planned h, exception delay :exc h). Rule: LOW <= :low h, MEDIUM <= :medium h, HIGH above.', [
                    'hours' => number_format($hours, 1), 'planned' => number_format($this->plannedHours($s), 0),
                    'exc' => number_format($exc, 0), 'low' => $c['low_max'], 'medium' => $c['medium_max'],
                ])
                : __('On schedule: estimated arrival is not later than expected arrival.'),
        ];
    }
}
