<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Carbon;

/** Turns raw audit rows (action codes + JSON changes) into readable, translated text. */
class AuditPresenter
{
    private const ACTIONS = [
        'shipment.created' => 'Shipment created', 'shipment.updated' => 'Shipment updated', 'shipment.deleted' => 'Shipment deleted',
        'shipment.assigned' => 'Operator assigned', 'tracking.added' => 'Tracking event added',
        'exception.created' => 'Exception reported', 'exception.status_changed' => 'Exception status changed',
        'carrier.created' => 'Carrier created', 'carrier.updated' => 'Carrier updated', 'carrier.deleted' => 'Carrier deleted',
        'location.created' => 'Location created', 'location.updated' => 'Location updated', 'location.deleted' => 'Location deleted',
        'user.created' => 'User created', 'user.updated' => 'User updated', 'user.registered' => 'Account registered', 'settings.updated' => 'Settings updated',
    ];

    private const ENTITIES = ['Shipment' => 'Shipment', 'ShipmentException' => 'Exception', 'User' => 'User', 'Carrier' => 'Carrier',
        'Location' => 'Location', 'Setting' => 'Settings'];

    private const FIELDS = [
        'shipment_number' => 'Shipment number', 'operator_id' => 'Operator', 'customer_id' => 'Customer', 'carrier_id' => 'Carrier',
        'origin_id' => 'Origin', 'destination_id' => 'Destination', 'type' => 'Type', 'severity' => 'Severity', 'status' => 'Status',
        'role' => 'Role', 'active' => 'Active', 'email' => 'Email', 'name' => 'Name', 'code' => 'Code', 'mode' => 'Mode',
        'country' => 'Country', 'currency' => 'Currency', 'latitude' => 'Latitude', 'longitude' => 'Longitude',
        'event_type' => 'Event type', 'occurred_at' => 'Occurred at', 'cargo_type' => 'Cargo type', 'weight_kg' => 'Weight (kg)',
        'volume_cbm' => 'Volume (cbm)', 'expected_departure_at' => 'Expected departure', 'expected_arrival_at' => 'Expected arrival',
        'low_max' => 'LOW up to (hours)', 'medium_max' => 'MEDIUM up to (hours)', 'alert_hours' => 'Alert at delay of (hours)',
    ];

    private const HIDDEN = ['route_waypoints', 'updated_at', 'created_at'];

    /**
     * @param array<int, string> $userNames   id => name (for operator / customer ids)
     * @param array<int, int>    $liveShipmentIds  shipments that still exist (soft-deleted ones are not linkable)
     */
    public function __construct(private array $userNames = [], private array $liveShipmentIds = [])
    {
    }

    public function action(string $code): string
    {
        return isset(self::ACTIONS[$code]) ? __(self::ACTIONS[$code]) : $code;
    }

    public function entity(AuditLog $l): string
    {
        $label = isset(self::ENTITIES[$l->entity_type]) ? __(self::ENTITIES[$l->entity_type]) : $l->entity_type;
        return $l->entity_id ? $label . ' #' . $l->entity_id : $label;
    }

    public function entityUrl(AuditLog $l): ?string
    {
        return ($l->entity_type === 'Shipment' && in_array((int) $l->entity_id, $this->liveShipmentIds, true))
            ? route('shipments.show', $l->entity_id) : null;
    }

    /** @return array<string, string> label => formatted value */
    public function details(?array $changes): array
    {
        $out = [];
        foreach ($changes ?? [] as $key => $value) {
            if (in_array($key, self::HIDDEN, true)) continue;
            $label = isset(self::FIELDS[$key]) ? __(self::FIELDS[$key]) : str_replace('_', ' ', (string) $key);
            $out[$label] = $this->value($key, $value);
        }
        return $out;
    }

    private function value(string $key, mixed $v): string
    {
        if ($key === 'operator_id' && $v === null) return __('Unassigned (any operator)');
        if ($v === null || $v === '') return '-';
        if (is_bool($v)) return $v ? __('Yes') : __('No');
        if (in_array($key, ['operator_id', 'customer_id'], true) && is_numeric($v)) {
            return ($this->userNames[(int) $v] ?? '#' . $v);
        }
        if (is_array($v)) return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/', $v)) {
            try { return Carbon::parse($v)->translatedFormat('d M Y H:i'); } catch (\Throwable $e) { /* keep raw */ }
        }
        return (string) $v;
    }
}
