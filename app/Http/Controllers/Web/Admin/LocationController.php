<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\GeocodingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    private function rules(?int $ignoreId = null): array
    {
        return [
            'name' => 'required|string|max:120',
            'code' => ['required', 'string', 'max:10', Rule::unique('locations', 'code')->ignore($ignoreId)],
            'country' => 'required|string|max:60',
            'currency' => 'nullable|alpha|size:3',
            'type' => 'required|in:port,airport,warehouse',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ];
    }

    public function index()
    {
        return view('admin.locations.index', ['locations' => Location::orderBy('name')->paginate(15)]);
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        $d['code'] = strtoupper($d['code']);
        $d['currency'] = ! empty($d['currency']) ? strtoupper($d['currency']) : null;
        $l = Location::create($d);
        AuditLog::record($r->user(), 'location.created', $l, $d);
        return back()->with('ok', __('Location created.'));
    }

    public function edit(Location $location)
    {
        return view('admin.locations.edit', ['l' => $location]);
    }

    public function update(Request $r, Location $location)
    {
        $d = $r->validate($this->rules($location->id));
        $d['code'] = strtoupper($d['code']);
        $d['currency'] = ! empty($d['currency']) ? strtoupper($d['currency']) : null;
        $location->update($d);
        AuditLog::record($r->user(), 'location.updated', $location, $d);
        return redirect()->route('admin.locations.index')->with('ok', __('Location updated.'));
    }

    public function destroy(Request $r, Location $location)
    {
        $used = Shipment::withTrashed()->where('origin_id', $location->id)->orWhere('destination_id', $location->id)->exists()
            || TrackingEvent::where('location_id', $location->id)->exists();
        if ($used) {
            return back()->withErrors(['location' => __('Cannot delete: this location is used by shipments or tracking events.')]);
        }
        AuditLog::record($r->user(), 'location.deleted', $location, ['name' => $location->name]);
        $location->delete();
        return back()->with('ok', __('Location deleted.'));
    }

    /** Geocoding lookup used by the location form (Nominatim). Handles timeouts / empty / failures. */
    public function geocode(Request $r, GeocodingService $geo)
    {
        $r->validate(['q' => 'required|string|min:3|max:120']);
        $res = $geo->search($r->query('q'));
        return response()->json($res === null
            ? ['available' => false, 'data' => [], 'note' => __('Geocoding service is unavailable right now. Enter coordinates manually.')]
            : ['available' => true, 'data' => $res, 'note' => count($res) ? __('Results from Nominatim (OpenStreetMap).') : __('No results.')]);
    }
}
