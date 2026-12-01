<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\StatsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r, StatsService $stats)
    {
        $u = $r->user();
        return view('dashboard', [
            'stats' => $stats->for($u),
            'delayed' => Shipment::visibleTo($u)->with(['origin', 'destination', 'carrier', 'exceptions'])
                ->whereNotIn('status', Shipment::TERMINAL)
                ->whereColumn('estimated_arrival_at', '>', 'expected_arrival_at')
                ->get()
                ->sortByDesc(fn ($s) => $s->estimated_arrival_at->getTimestamp() - $s->expected_arrival_at->getTimestamp())
                ->take(6),
            'exceptions' => ShipmentException::with('shipment')->whereIn('status', ['OPEN', 'INVESTIGATING'])
                ->whereHas('shipment', fn ($q) => $q->visibleTo($u))->latest('detected_at')->limit(6)->get(),
            'notifications' => AppNotification::where('user_id', $u->id)->latest()->limit(8)->get(),
        ]);
    }

    public function readNotifications(Request $r)
    {
        AppNotification::where('user_id', $r->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return back();
    }
}
