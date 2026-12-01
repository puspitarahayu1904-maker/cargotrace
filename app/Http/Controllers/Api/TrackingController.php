<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TrackingController extends Controller
{
    public function index(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);
        return response()->json(['data' => $shipment->events()->get()]);
    }

    public function store(Request $r, Shipment $shipment, TrackingService $svc)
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
        return response()->json(['data' => $svc->add($shipment, $d, $r->user())], 201);
    }
}
