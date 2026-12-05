<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\EtaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shipment reports. Every number comes from the database and is scoped by Shipment::visibleTo(),
 * so a customer can only ever report on his own shipments (same rule as the rest of the app).
 */
class ReportController extends Controller
{
    private const FILTER_KEYS = ['q', 'status', 'carrier_id', 'delayed', 'from', 'to'];

    public function index(Request $r, EtaService $eta)
    {
                abort_unless(in_array(auth()->user()->role, ['admin', 'operator'], true), 403);
        $f = $this->filters($r);
        $base = $this->base($r, $f);

        return view('reports.index', [
            'f' => $f,
            'summary' => $this->summary($base),
            'rows' => (clone $base)->with(['carrier', 'origin', 'destination', 'customer'])->paginate(15)->withQueryString(),
            'carriers' => Carrier::orderBy('name')->get(),
            'eta' => $eta,
            'exportUrl' => route('reports.export', $f),
        ]);
    }

    public function export(Request $r, EtaService $eta): StreamedResponse
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'operator'], true), 403);

        $f = $this->filters($r);
        $query = $this->base($r, $f)->with(['carrier', 'origin', 'destination', 'customer']);
        $name = 'cargotrace-report-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query, $eta) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel opens accents correctly
            fputcsv($out, ['Shipment number', 'Customer', 'Company', 'Carrier', 'Origin', 'Destination', 'Cargo type', 'Weight (kg)',
                'Volume (cbm)', 'Status', 'Expected departure', 'Expected arrival', 'Estimated arrival', 'Delivered at', 'Delay (hours)', 'Delay severity', 'Delay reason']);

            // chunkById needs a clean ordering, the report is exported oldest -> newest by id
            $query->reorder()->chunkById(200, function ($chunk) use ($out, $eta) {
                foreach ($chunk as $s) {
                    $a = $eta->assess($s);
                    fputcsv($out, array_map([$this, 'csvSafe'], [
                        $s->shipment_number, $s->customer?->name, $s->customer?->company, $s->carrier?->name,
                        $s->origin?->name, $s->destination?->name, $s->cargo_type, $s->weight_kg, $s->volume_cbm, $s->status,
                                      $s->expected_departure_at?->format('Y-m-d H:i'), $s->expected_arrival_at?->format('Y-m-d H:i'),
                        $s->estimated_arrival_at?->format('Y-m-d H:i'), $s->delivered_at?->format('Y-m-d H:i'),
                        $a['delay_hours'], $a['severity'] ?? '', $a['delayed'] ? $a['reason'] : '',

                        ]));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Validated filters (same keys as the shipment list, so the existing Shipment::filter scope is reused). */
    private function filters(Request $r): array
    {
        $r->validate([
            'q' => 'nullable|string|max:60',
            'status' => 'nullable|in:' . implode(',', Shipment::STATUSES),
            'carrier_id' => 'nullable|integer',
            'delayed' => 'nullable|in:0,1',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);
        return array_filter($r->only(self::FILTER_KEYS), fn ($v) => $v !== null && $v !== '');
    }

    private function base(Request $r, array $f): Builder
    {
        return Shipment::visibleTo($r->user())->filter($f);
    }

    /** Aggregates for the filtered set. Ordering is removed first (GROUP BY + ORDER BY breaks on strict MySQL). */
    private function summary(Builder $base): array
    {
        $q = fn () => (clone $base)->reorder();

        $total = $q()->count();
        $delivered = $q()->where('status', 'DELIVERED')->count();
        $late = fn () => $q()->where('status', 'DELIVERED')->whereColumn('delivered_at', '>', 'expected_arrival_at');
        $lateCount = $late()->count();
        $avgLate = $late()->get(['delivered_at', 'expected_arrival_at'])
            ->avg(fn ($s) => ($s->delivered_at->getTimestamp() - $s->expected_arrival_at->getTimestamp()) / 3600);
        $delayed = $q()->whereNotIn('status', Shipment::TERMINAL)->whereColumn('estimated_arrival_at', '>', 'expected_arrival_at')->count();

        $byStatus = $q()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $carrierNames = Carrier::pluck('name', 'id');
        $byCarrier = $q()->selectRaw('carrier_id, count(*) as n')->groupBy('carrier_id')->pluck('n', 'carrier_id')
            ->mapWithKeys(fn ($n, $id) => [($carrierNames[$id] ?? ('#' . $id)) => $n])->sortDesc();

        $ids = $q()->select('shipments.id');
        $excByType = ShipmentException::whereIn('shipment_id', $ids)->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type')->sortDesc();
        $openExc = ShipmentException::whereIn('shipment_id', $ids)->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();

        return [
            'total' => $total,
            'delivered' => $delivered,
            'in_transit' => (int) ($byStatus['IN_TRANSIT'] ?? 0),
            'delayed' => $delayed,
            'open_exceptions' => $openExc,
            'on_time_rate' => $delivered ? round(($delivered - $lateCount) / $delivered * 100, 1) : null,
            'delay_rate' => $total ? round($delayed / $total * 100, 1) : 0,
            'avg_late_hours' => $avgLate ? round($avgLate, 1) : 0,
            'weight_kg' => (float) $q()->sum('weight_kg'),
            'volume_cbm' => (float) $q()->sum('volume_cbm'),
            'by_status' => $byStatus,
            'by_carrier' => $byCarrier,
            'exceptions_by_type' => $excByType,
        ];
    }

    /** Stops spreadsheet formula injection: a cell that starts with = + - @ is prefixed with a quote. */
    public function csvSafe(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }
}
