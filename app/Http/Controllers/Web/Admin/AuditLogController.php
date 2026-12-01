<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\User;
use App\Support\AuditPresenter;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $r)
    {
        $q = AuditLog::with('user')->latest('id');
        if ($r->filled('action')) $q->where('action', 'like', '%' . $r->query('action') . '%');
        if ($r->filled('entity_type')) $q->where('entity_type', $r->query('entity_type'));
        if ($r->filled('user_id')) $q->where('user_id', $r->query('user_id'));
        if ($r->filled('from')) $q->whereDate('created_at', '>=', $r->query('from'));
        if ($r->filled('to')) $q->whereDate('created_at', '<=', $r->query('to'));

        $logs = $q->paginate(20)->withQueryString();
        $rows = $logs->getCollection();
        $userIds = $rows->flatMap(fn ($l) => collect($l->changes ?? [])->only(['operator_id', 'customer_id'])->filter()->values())->unique()->all();
        $shipmentIds = $rows->where('entity_type', 'Shipment')->pluck('entity_id')->unique()->all();

        return view('admin.audit.index', [
            'logs' => $logs,
            'p' => new AuditPresenter(
                User::whereIn('id', $userIds)->pluck('name', 'id')->all(),
                Shipment::whereIn('id', $shipmentIds)->pluck('id')->map(fn ($i) => (int) $i)->all(),   // soft-deleted excluded
            ),
            'entities' => AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type'),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'f' => $r->query(),
        ]);
    }
}
