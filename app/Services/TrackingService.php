<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function add(Shipment $s, array $d, User $actor): TrackingEvent
    {
        $type = $d['event_type'];
        $at = Carbon::parse($d['occurred_at']);

        if ($s->isTerminal()) {
            $this->fail('event_type', __('Shipment is already :status; no more events can be added.', ['status' => $s->status]));
        }
        if ($at->isAfter(now()->addMinutes(5))) {
            $this->fail('occurred_at', __('Event time cannot be in the future.'));
        }
        $last = $s->events()->reorder('occurred_at', 'desc')->first();
        if ($last && $at->lt($last->occurred_at)) {
            $this->fail('occurred_at', __('Event time cannot be earlier than the latest event (:time).', ['time' => $last->occurred_at->toDateTimeString()]));
        }

        return DB::transaction(function () use ($s, $d, $actor, $type, $at) {
            if (in_array($type, Shipment::STATUSES, true)) {
                app(ShipmentService::class)->assertTransition($s->status, $type);
                $s->status = $type;
                if ($type === 'IN_TRANSIT') $s->departed_at = $at;
                if ($type === 'DELIVERED') { $s->delivered_at = $at; $s->estimated_arrival_at = $at; }
                $s->save();
            }

            $loc = ! empty($d['location_id']) ? Location::find($d['location_id']) : null;
            $event = $s->events()->create([
                'event_type' => $type,
                'occurred_at' => $at,
                'location_id' => $loc?->id,
                'location_name' => $d['location_name'] ?? $loc?->name,
                'latitude' => $d['latitude'] ?? $loc?->latitude,
                'longitude' => $d['longitude'] ?? $loc?->longitude,
                'description' => $d['description'] ?? null,
                'created_by' => $actor->id,
            ]);

            app(EtaService::class)->refresh($s);
            AuditLog::record($actor, 'tracking.added', $s, ['event_type' => $type, 'occurred_at' => $at->toIso8601String()]);
            Notifier::to([$s->customer_id], $s, "Shipment {$s->shipment_number}: {$type}" . ($event->location_name ? " at {$event->location_name}" : '') . '.');
            return $event;
        });
    }

    private function fail(string $field, string $msg): never
    {
        throw ValidationException::withMessages([$field => [$msg]]);
    }
}
