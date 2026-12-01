<?php

namespace App\Http\Resources;

use App\Services\EtaService;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray($request): array
    {
        $s = $this->resource;
        $iso = fn ($d) => $d?->toIso8601String();
        return [
            'id' => $s->id,
            'shipment_number' => $s->shipment_number,
            'status' => $s->status,
            'cargo_type' => $s->cargo_type,
            'weight_kg' => $s->weight_kg,
            'volume_cbm' => $s->volume_cbm,
            'customer' => $this->whenLoaded('customer', fn () => ['id' => $s->customer->id, 'name' => $s->customer->name]),
            'carrier' => $this->whenLoaded('carrier', fn () => ['id' => $s->carrier->id, 'name' => $s->carrier->name]),
            'operator' => $this->whenLoaded('operator', fn () => $s->operator ? ['id' => $s->operator->id, 'name' => $s->operator->name] : null),
            'origin' => $this->whenLoaded('origin'),
            'destination' => $this->whenLoaded('destination'),
            'items' => $this->whenLoaded('items'),
            'expected_departure_at' => $iso($s->expected_departure_at),
            'expected_arrival_at' => $iso($s->expected_arrival_at),
            'departed_at' => $iso($s->departed_at),
            'delivered_at' => $iso($s->delivered_at),
            'delay' => app(EtaService::class)->assess($s),
        ];
    }
}
