<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CarrierController extends Controller
{
    public function index()
    {
        return view('admin.carriers.index', ['carriers' => Carrier::orderBy('name')->paginate(15)]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120|unique:carriers,name',
            'code' => 'required|string|max:10|unique:carriers,code',
            'mode' => 'required|in:sea,air,road,rail',
        ]);
        $d['code'] = strtoupper($d['code']);
        $c = Carrier::create($d + ['active' => true]);
        AuditLog::record($r->user(), 'carrier.created', $c, $d);
        return back()->with('ok', __('Carrier created.'));
    }

    public function edit(Carrier $carrier)
    {
        return view('admin.carriers.edit', ['c' => $carrier]);
    }

    public function update(Request $r, Carrier $carrier)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('carriers', 'name')->ignore($carrier->id)],
            'code' => ['required', 'string', 'max:10', Rule::unique('carriers', 'code')->ignore($carrier->id)],
            'mode' => 'required|in:sea,air,road,rail',
        ]);
        $d['code'] = strtoupper($d['code']);
        $d['active'] = $r->boolean('active');
        $carrier->update($d);
        AuditLog::record($r->user(), 'carrier.updated', $carrier, $d);
        return redirect()->route('admin.carriers.index')->with('ok', __('Carrier updated.'));
    }

    public function destroy(Request $r, Carrier $carrier)
    {
        if (Shipment::withTrashed()->where('carrier_id', $carrier->id)->exists()) {
            return back()->withErrors(['carrier' => __('Cannot delete: this carrier is used by shipments. Deactivate it instead.')]);
        }
        AuditLog::record($r->user(), 'carrier.deleted', $carrier, ['name' => $carrier->name]);
        $carrier->delete();
        return back()->with('ok', __('Carrier deleted.'));
    }
}
