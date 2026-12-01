<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use Illuminate\Http\Request;

/** Carriers & locations. Reads: any authenticated user. Writes: admin only (route middleware). */
class CatalogController extends Controller
{
    public function carriers() { return response()->json(['data' => Carrier::orderBy('name')->get()]); }
    public function locations() { return response()->json(['data' => Location::orderBy('name')->get()]); }

    public function storeCarrier(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120|unique:carriers,name',
            'code' => 'required|string|max:10|unique:carriers,code',
            'mode' => 'required|in:sea,air,road,rail',
        ]);
        $c = Carrier::create($d);
        AuditLog::record($r->user(), 'carrier.created', $c, $d);
        return response()->json(['data' => $c], 201);
    }

    public function storeLocation(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120',
            'code' => 'required|string|max:10|unique:locations,code',
            'country' => 'required|string|max:60',
            'currency' => 'nullable|alpha|size:3',
            'type' => 'required|in:port,airport,warehouse',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);
        $d['currency'] = ! empty($d['currency']) ? strtoupper($d['currency']) : null;
        $l = Location::create($d);
        AuditLog::record($r->user(), 'location.created', $l, $d);
        return response()->json(['data' => $l], 201);
    }
}
