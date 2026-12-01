<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';
        return [
            'customer_id' => "$req|exists:users,id",
            'carrier_id' => "$req|exists:carriers,id",
            'origin_id' => "$req|exists:locations,id",
            'destination_id' => "$req|exists:locations,id|different:origin_id",
            'cargo_type' => "$req|string|max:80",
            'weight_kg' => "$req|numeric|min:0.01",
            'volume_cbm' => 'nullable|numeric|min:0',
            'expected_departure_at' => "$req|date",
            'expected_arrival_at' => "$req|date|after:expected_departure_at",
            'items' => 'sometimes|array',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.weight_kg' => 'nullable|numeric|min:0',
        ];
    }

    public function index(Request $r)
    {
        Gate::authorize('viewAny', Shipment::class);
        $r->validate(['per_page' => 'nullable|integer|min:1|max:100']);
        $q = Shipment::visibleTo($r->user())->with(['customer', 'carrier', 'origin', 'destination', 'exceptions'])
            ->filter($r->query());
        return ShipmentResource::collection($q->paginate($r->integer('per_page', 15))->withQueryString());
    }

    public function store(Request $r, ShipmentService $svc)
    {
        Gate::authorize('create', Shipment::class);
        $s = $svc->create($r->validate($this->rules(true)), $r->user());
        return (new ShipmentResource($s->load(['customer', 'carrier', 'origin', 'destination', 'items'])))
            ->response()->setStatusCode(201);
    }

    public function show(Request $r, Shipment $shipment)
    {
        Gate::authorize('view', $shipment);
        return new ShipmentResource($shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'exceptions']));
    }

    public function update(Request $r, Shipment $shipment, ShipmentService $svc)
    {
        Gate::authorize('update', $shipment);
        $s = $svc->update($shipment, $r->validate($this->rules(false)), $r->user());
        return new ShipmentResource($s->load(['customer', 'carrier', 'origin', 'destination', 'items']));
    }

    public function destroy(Request $r, Shipment $shipment, ShipmentService $svc)
    {
        Gate::authorize('delete', $shipment);
        $svc->delete($shipment, $r->user());
        return response()->json(null, 204);
    }

    public function assign(Request $r, Shipment $shipment, ShipmentService $svc)
    {
        Gate::authorize('assign', $shipment);
        $d = $r->validate(['operator_id' => 'nullable|exists:users,id']);
        $s = $svc->assign($shipment, $d['operator_id'] ?? null, $r->user());
        return new ShipmentResource($s->load(['customer', 'carrier', 'origin', 'destination', 'operator']));
    }
}
