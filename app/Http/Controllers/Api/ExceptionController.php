<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ExceptionController extends Controller
{
    public function index(Shipment $shipment)
    {
        Gate::authorize('view', $shipment);
        return response()->json(['data' => $shipment->exceptions()->latest('detected_at')->get()]);
    }

    public function store(Request $r, Shipment $shipment, ExceptionService $svc)
    {
        Gate::authorize('update', $shipment);
        $d = $r->validate([
            'type' => ['required', Rule::in(ExceptionService::TYPES)],
            'severity' => ['required', Rule::in(ExceptionService::SEVERITIES)],
            'description' => 'nullable|string|max:500',
            'delay_hours' => 'nullable|integer|min:0|max:720',
            'detected_at' => 'nullable|date',
        ]);
        return response()->json(['data' => $svc->create($shipment, $d, $r->user())], 201);
    }

    public function update(Request $r, ShipmentException $exception, ExceptionService $svc)
    {
        Gate::authorize('update', $exception->shipment);
        $d = $r->validate(['status' => ['required', Rule::in(ExceptionService::STATUSES)]]);
        return response()->json(['data' => $svc->changeStatus($exception, $d['status'], $r->user())]);
    }
}
