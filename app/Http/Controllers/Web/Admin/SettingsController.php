<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\EtaService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit(EtaService $eta)
    {
        return view('admin.settings.edit', ['t' => $eta->thresholds(), 'defaults' => config('cargotrace.delay')]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'low_max' => 'required|integer|min:1|max:720',
            'medium_max' => 'required|integer|gt:low_max|max:2000',
            'alert_hours' => 'required|integer|min:1|max:2000',
        ]);
        foreach ($d as $k => $v) Setting::write('delay.' . $k, $v);
        AuditLog::create(['user_id' => $r->user()->id, 'action' => 'settings.updated', 'entity_type' => 'Setting', 'entity_id' => 0, 'changes' => $d]);
        return back()->with('ok', __('Delay thresholds saved. ETA/delay labels now use the new values.'));
    }
}
