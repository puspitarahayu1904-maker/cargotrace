<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ShipmentWebController extends Controller
{
    public function index(Request $r)
    {
        $shipments = Shipment::visibleTo($r->user())->with(['carrier', 'origin', 'destination', 'customer'])
            ->filter($r->query())->paginate(10)->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'f' => $r->query(),
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Shipment::class);
        return view('shipments.create', [
            'customers' => User::where('role', 'customer')->orderBy('name')->get(),
            'carriers' => Carrier::where('active', true)->orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function store(Request $r, ShipmentService $svc)
    {
        Gate::authorize('create', Shipment::class);
        $d = $r->validate([
            'customer_id' => 'required|exists:users,id',
            'carrier_id' => 'required|exists:carriers,id',
            'origin_id' => 'required|exists:locations,id',
            'destination_id' => 'required|exists:locations,id|different:origin_id',
            'cargo_type' => 'required|string|max:80',
            'weight_kg' => 'required|numeric|min:0.01',
            'volume_cbm' => 'nullable|numeric|min:0',
            'expected_departure_at' => 'required|date',
            'expected_arrival_at' => 'required|date|after:expected_departure_at',
            'item_description' => 'nullable|string|max:255',
        ]);
        $item = $d['item_description'] ?? null;
        unset($d['item_description']);
        if ($item) $d['items'] = [['description' => $item, 'quantity' => 1, 'weight_kg' => $d['weight_kg']]];

        $s = $svc->create($d, $r->user());
        return redirect()->route('shipments.show', $s)->with('ok', __('Shipment created.'));
    }

    public function show(Request $r, Shipment $shipment, EtaService $eta)
    {
        Gate::authorize('view', $shipment);
        $shipment->load(['carrier', 'origin', 'destination', 'customer', 'operator', 'items', 'exceptions', 'events.creator']);

        return view('shipments.show', [
            's' => $shipment,
            'assess' => $eta->assess($shipment),
            'locations' => Location::orderBy('name')->get(),
            'operators' => User::where('role', 'operator')->where('active', true)->orderBy('name')->get(),
            'canEdit' => $r->user()->can('update', $shipment),
            'eventTypes' => Shipment::EVENT_TYPES,
            'excTypes' => ExceptionService::TYPES,
            'markers' => $shipment->events->filter(fn ($e) => $e->latitude !== null)->map(fn ($e) => [
                'lat' => $e->latitude, 'lng' => $e->longitude, 'type' => $e->event_type, 'exc' => $e->is_exception,
                'at' => $e->occurred_at->format('Y-m-d H:i'), 'loc' => $e->location_name, 'desc' => $e->description,
            ])->values(),
        ]);
    }

    public function addEvent(Request $r, Shipment $shipment, TrackingService $svc)
    {
        Gate::authorize('update', $shipment);
        $d = $r->validate([
            'event_type' => ['required', Rule::in(Shipment::EVENT_TYPES)],
            'occurred_at' => 'required|date',
            'location_id' => 'nullable|exists:locations,id',
            'location_name' => 'nullable|string|max:150',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => 'nullable|string|max:255',
        ]);
        $svc->add($shipment, $d, $r->user());
        return back()->with('ok', __('Tracking event added.'));
    }

    public function addException(Request $r, Shipment $shipment, ExceptionService $svc)
    {
        Gate::authorize('update', $shipment);
        $d = $r->validate([
            'type' => ['required', Rule::in(ExceptionService::TYPES)],
            'severity' => ['required', Rule::in(ExceptionService::SEVERITIES)],
            'delay_hours' => 'nullable|integer|min:0|max:720',
            'description' => 'nullable|string|max:500',
        ]);
        $svc->create($shipment, $d, $r->user());
        return back()->with('ok', __('Exception recorded and ETA recalculated.'));
    }

    public function updateException(Request $r, ShipmentException $exception, ExceptionService $svc)
    {
        Gate::authorize('update', $exception->shipment);
        $d = $r->validate(['status' => ['required', Rule::in(ExceptionService::STATUSES)]]);
        $svc->changeStatus($exception, $d['status'], $r->user());
        return back()->with('ok', __('Exception updated.'));
    }

    public function edit(Shipment $shipment)
    {
        Gate::authorize('update', $shipment);
        return view('shipments.edit', [
            's' => $shipment,
            'customers' => User::where('role', 'customer')->orderBy('name')->get(),
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ]);
    }

    public function update(Request $r, Shipment $shipment, ShipmentService $svc)
    {
        Gate::authorize('update', $shipment);
        $d = $r->validate([
            'customer_id' => 'required|exists:users,id',
            'carrier_id' => 'required|exists:carriers,id',
            'origin_id' => 'required|exists:locations,id',
            'destination_id' => 'required|exists:locations,id|different:origin_id',
            'cargo_type' => 'required|string|max:80',
            'weight_kg' => 'required|numeric|min:0.01',
            'volume_cbm' => 'nullable|numeric|min:0',
            'expected_departure_at' => 'required|date',
            'expected_arrival_at' => 'required|date|after:expected_departure_at',
        ]);
        $svc->update($shipment, $d, $r->user());
        return redirect()->route('shipments.show', $shipment)->with('ok', __('Shipment updated.'));
    }

    public function destroy(Request $r, Shipment $shipment, ShipmentService $svc)
    {
        Gate::authorize('delete', $shipment);
        $svc->delete($shipment, $r->user());
        return redirect()->route('shipments.index')->with('ok', __('Shipment deleted.'));
    }

    public function assign(Request $r, Shipment $shipment, ShipmentService $svc)
    {
        Gate::authorize('assign', $shipment);
        $d = $r->validate(['operator_id' => 'nullable|exists:users,id']);
        $svc->assign($shipment, $d['operator_id'] ?? null, $r->user());
        return back()->with('ok', __('Assignment updated.'));
    }
}
