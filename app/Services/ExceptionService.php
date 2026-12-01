<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public const TYPES = ['CUSTOMS_HOLD', 'WEATHER_DELAY', 'PORT_CONGESTION', 'DAMAGED', 'MISROUTED', 'DOCUMENTATION_ISSUE'];
    public const SEVERITIES = ['LOW', 'MEDIUM', 'HIGH'];
    public const STATUSES = ['OPEN', 'INVESTIGATING', 'RESOLVED'];
    private const FLOW = ['OPEN' => ['INVESTIGATING', 'RESOLVED'], 'INVESTIGATING' => ['RESOLVED'], 'RESOLVED' => []];

    public function create(Shipment $s, array $d, User $actor): ShipmentException
    {
        if ($s->isTerminal()) {
            throw ValidationException::withMessages(['shipment' => [__('Shipment is already :status.', ['status' => $s->status])]]);
        }

        return DB::transaction(function () use ($s, $d, $actor) {
            $detected = isset($d['detected_at']) ? Carbon::parse($d['detected_at']) : now();
            $e = $s->exceptions()->create([
                'type' => $d['type'], 'severity' => $d['severity'], 'status' => 'OPEN',
                'description' => $d['description'] ?? null, 'delay_hours' => $d['delay_hours'] ?? 0,
                'detected_at' => $detected, 'created_by' => $actor->id,
            ]);

            $pos = app(PositionService::class)->position($s->load('exceptions', 'origin', 'destination'), $detected);
            $s->events()->create([
                'event_type' => 'CHECKPOINT', 'occurred_at' => $detected, 'latitude' => $pos['lat'], 'longitude' => $pos['lng'],
                'location_name' => 'Exception reported', 'is_exception' => true, 'created_by' => $actor->id,
                'description' => "{$e->type} ({$e->severity}): " . ($e->description ?? 'no details') . " (+{$e->delay_hours}h)",
            ]);

            $eta = app(EtaService::class);
            $eta->refresh($s);
            AuditLog::record($actor, 'exception.created', $e, ['type' => $e->type, 'severity' => $e->severity]);
            Notifier::to(Notifier::stakeholders($s), $s, "Exception {$e->type} ({$e->severity}) on {$s->shipment_number}.");

            $a = $eta->assess($s);
            if ($a['alert']) {
                Notifier::to(Notifier::stakeholders($s), $s, "{$s->shipment_number} is delayed by {$a['delay_hours']}h (alert threshold reached).");
            }
            return $e;
        });
    }

    public function changeStatus(ShipmentException $e, string $to, User $actor): ShipmentException
    {
        if (! in_array($to, self::FLOW[$e->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => [__('Cannot move exception from :from to :to.', ['from' => $e->status, 'to' => $to])]]);
        }
        $e->status = $to;
        if ($to === 'RESOLVED') $e->resolved_at = now();
        $e->save();

        AuditLog::record($actor, 'exception.status_changed', $e, ['status' => $to]);
        Notifier::to(Notifier::stakeholders($e->shipment), $e->shipment, "Exception {$e->type} on {$e->shipment->shipment_number} is now {$to}.");
        return $e;
    }
}
