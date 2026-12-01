<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;

/** Dashboard numbers: always computed from the database, never static. */
class StatsService
{
    public function for(User $u): array
    {
        $base = fn () => Shipment::visibleTo($u);
        $total = $base()->count();
        $delivered = $base()->where('status', 'DELIVERED')->count();
        $active = fn () => $base()->whereNotIn('status', Shipment::TERMINAL);
        $delayed = $active()->whereColumn('estimated_arrival_at', '>', 'expected_arrival_at')->count();

        $deliveredLate = $base()->where('status', 'DELIVERED')->whereColumn('delivered_at', '>', 'expected_arrival_at');
        $avgDelay = (clone $deliveredLate)->get(['delivered_at', 'expected_arrival_at'])
            ->avg(fn ($s) => ($s->delivered_at->getTimestamp() - $s->expected_arrival_at->getTimestamp()) / 3600);

        $openExc = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->whereHas('shipment', fn ($q) => $q->visibleTo($u))->count();
        $withExc = $base()->whereHas('exceptions')->count();

        $resolved = ShipmentException::where('status', 'RESOLVED')->whereNotNull('resolved_at')
            ->whereHas('shipment', fn ($q) => $q->visibleTo($u))->get(['detected_at', 'resolved_at']);
        $avgResolution = $resolved->avg(fn ($e) => ($e->resolved_at->getTimestamp() - $e->detected_at->getTimestamp()) / 3600);

        $byStatus = $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $byCarrier = $base()->join('carriers', 'carriers.id', '=', 'shipments.carrier_id')
            ->selectRaw('carriers.name as name, count(*) as n')->groupBy('carriers.name')->pluck('n', 'name');

        return [
            'total' => $total,
            'in_transit' => $base()->where('status', 'IN_TRANSIT')->count(),
            'delivered' => $delivered,
            'delayed' => $delayed,
            'open_exceptions' => $openExc,
            'delay_rate' => $total ? round($delayed / $total * 100, 1) : 0,
            'exception_rate' => $total ? round($withExc / $total * 100, 1) : 0,
            'on_time_rate' => $delivered ? round(($delivered - $deliveredLate->count()) / $delivered * 100, 1) : null,
            'avg_delay_hours' => $avgDelay ? round($avgDelay, 1) : 0,
            'avg_resolution_hours' => $avgResolution !== null ? round($avgResolution, 1) : null,
            'by_status' => $byStatus,
            'by_carrier' => $byCarrier,
            'server_time' => now()->toIso8601String(),
        ];
    }
}
