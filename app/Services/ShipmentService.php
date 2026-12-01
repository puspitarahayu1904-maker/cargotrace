<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Support\RouteCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public const TRANSITIONS = [
        'CREATED'    => ['BOOKED', 'CANCELLED'],
        'BOOKED'     => ['PICKED_UP', 'CANCELLED'],
        'PICKED_UP'  => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED'  => [],
        'CANCELLED'  => [],
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function assertTransition(string $from, string $to): void
    {
        if (! $this->canTransition($from, $to)) {
            $allowed = implode(', ', self::TRANSITIONS[$from] ?? []) ?: __('none (terminal status)');
            throw ValidationException::withMessages([
                'event_type' => [__('Invalid status transition :from -> :to. Allowed: :allowed.', ['from' => $from, 'to' => $to, 'allowed' => $allowed])],
            ]);
        }
    }

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $s = new Shipment($data);
            $s->shipment_number = 'CT-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
            $s->status = 'CREATED';
            $s->created_by = $actor->id;
            $s->operator_id = $actor->isOperator() ? $actor->id : null;
            $s->route_waypoints = RouteCatalog::waypoints(Location::find($data['origin_id']), Location::find($data['destination_id']));
            $s->save();

            foreach ($items as $item) {
                $s->items()->create($item);
            }
            $s->events()->create([
                'event_type' => 'CREATED', 'occurred_at' => now(), 'location_id' => $s->origin_id,
                'location_name' => $s->origin->name, 'latitude' => $s->origin->latitude, 'longitude' => $s->origin->longitude,
                'description' => 'Shipment created.', 'created_by' => $actor->id,
            ]);
            app(EtaService::class)->refresh($s);
            AuditLog::record($actor, 'shipment.created', $s, ['shipment_number' => $s->shipment_number]);
            Notifier::to([$s->customer_id], $s, "Shipment {$s->shipment_number} was created.");
            return $s;
        });
    }

    public function update(Shipment $s, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($s, $data, $actor) {
            $s->fill($data);
            if (! in_array($s->status, ['CREATED', 'BOOKED'], true) && $s->isDirty(['origin_id', 'destination_id', 'carrier_id'])) {
                throw ValidationException::withMessages([
                    'origin_id' => [__('Route and carrier can only be changed while the shipment is CREATED or BOOKED.')],
                ]);
            }
            $changes = $s->getDirty();
            if ($s->isDirty(['origin_id', 'destination_id'])) {
                $s->route_waypoints = RouteCatalog::waypoints(Location::find($s->origin_id), Location::find($s->destination_id));
            }
            $s->save();
            app(EtaService::class)->refresh($s);
            AuditLog::record($actor, 'shipment.updated', $s, $changes);
            return $s;
        });
    }

    public function assign(Shipment $s, ?int $operatorId, User $actor): Shipment
    {
        if ($operatorId !== null) {
            $op = User::find($operatorId);
            if (! $op || ! $op->isOperator() || ! $op->active) {
                throw ValidationException::withMessages(['operator_id' => [__('Selected user is not an active operator.')]]);
            }
        }
        $s->operator_id = $operatorId;
        $s->save();
        AuditLog::record($actor, 'shipment.assigned', $s, ['operator_id' => $operatorId]);
        if ($operatorId) {
            Notifier::to([$operatorId], $s, "You were assigned to shipment {$s->shipment_number}.");
        }
        return $s;
    }

    public function delete(Shipment $s, User $actor): void
    {
        AuditLog::record($actor, 'shipment.deleted', $s, ['shipment_number' => $s->shipment_number]);
        $s->delete(); // soft delete
    }
}
