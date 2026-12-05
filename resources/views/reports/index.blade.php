@extends('layouts.app')
@section('title', __('Reports'))
@section('content')
<style>
    @media print {
        #sidebar, #sb-overlay, header, footer, .no-print { display: none !important; }
        body { background: #fff !important; }
        main, main * { color: #000 !important; background: #fff !important; border-color: #bbb !important; }
        .print-only { display: block !important; }
    }
    .print-only { display: none; }
</style>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="font-display text-3xl">{{ __('Reports') }}</h1>
        <p class="text-xs text-muted">{{ __('Generated') }} {{ now()->translatedFormat('d M Y H:i') }} &middot; {{ auth()->user()->name }} ({{ auth()->user()->role }})</p>
    </div>
    <div class="no-print flex gap-2 text-sm">
        <a href="{{ $exportUrl }}" class="bg-sea px-4 py-2 text-white">{{ __('Download CSV') }}</a>
        <button type="button" onclick="window.print()" class="border border-line px-4 py-2">{{ __('Print / save as PDF') }}</button>
    </div>
</div>

<form method="get" class="no-print grid gap-3 bg-white p-4 text-sm md:grid-cols-4">
    <input name="q" value="{{ $f['q'] ?? '' }}" placeholder="{{ __('Shipment number / cargo') }}" class="border border-line px-2 py-1">
    <select name="status" class="border border-line px-2 py-1">
        <option value="">{{ __('Any status') }}</option>
        @foreach(\App\Models\Shipment::STATUSES as $st)<option value="{{ $st }}" @selected(($f['status'] ?? '') === $st)>{{ $st }}</option>@endforeach
    </select>
    <select name="carrier_id" class="border border-line px-2 py-1">
        <option value="">{{ __('Any carrier') }}</option>
        @foreach($carriers as $c)<option value="{{ $c->id }}" @selected(($f['carrier_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="delayed" class="border border-line px-2 py-1">
        <option value="">{{ __('Delayed or not') }}</option>
        <option value="1" @selected(($f['delayed'] ?? '') === '1')>{{ __('Delayed only') }}</option>
        <option value="0" @selected(($f['delayed'] ?? '') === '0')>{{ __('On time only') }}</option>
    </select>
    <label class="flex items-center gap-2">{{ __('Arrival from') }} <input type="date" name="from" value="{{ $f['from'] ?? '' }}" class="border border-line px-2 py-1"></label>
    <label class="flex items-center gap-2">{{ __('to') }} <input type="date" name="to" value="{{ $f['to'] ?? '' }}" class="border border-line px-2 py-1"></label>
    <div class="flex gap-3 md:col-span-2">
        <button class="bg-sea px-4 py-1 text-white">{{ __('Apply') }}</button>
        <a href="{{ route('reports.index') }}" class="px-2 py-1 underline">{{ __('Reset') }}</a>
    </div>
</form>

{{-- summary numbers (database, scoped to what this user may see) --}}
<section class="mt-4 grid grid-cols-2 divide-x divide-line bg-white md:grid-cols-5">
    @foreach([
        'total' => ['Total shipments', ''],
        'in_transit' => ['In transit', 'text-sea'],
        'delivered' => ['Delivered', 'text-ok'],
        'delayed' => ['Delayed', 'text-signal'],
        'open_exceptions' => ['Open exceptions', 'text-alarm'],
    ] as $key => [$label, $cls])
        <div class="px-5 py-4">
            <div class="font-display text-4xl tabular-nums {{ $cls }}">{{ $summary[$key] }}</div>
            <div class="text-xs text-muted">{{ __($label) }}</div>
        </div>
    @endforeach
</section>
<p class="mt-2 text-xs text-muted">
    {{ __('On-time delivery') }} <b>{{ $summary['on_time_rate'] ?? 'n/a' }}</b>% &middot;
    {{ __('Delay rate') }} <b>{{ $summary['delay_rate'] }}</b>% &middot;
    {{ __('Avg delay of late deliveries') }} <b>{{ $summary['avg_late_hours'] }}</b>h &middot;
    {{ __('Total weight') }} <b>{{ number_format($summary['weight_kg'], 0, ',', '.') }}</b> kg &middot;
    {{ __('Total volume') }} <b>{{ number_format($summary['volume_cbm'], 1, ',', '.') }}</b> cbm
</p>

<section class="mt-5 grid gap-6 md:grid-cols-3">
    @foreach([
        ['By status', $summary['by_status']],
        ['By carrier', $summary['by_carrier']],
        ['Exceptions by type', $summary['exceptions_by_type']],
    ] as [$title, $data])
        @php $max = max(1, $data->max() ?? 1); @endphp
        <div class="bg-white p-4">
            <h3 class="mb-3 font-display text-lg">{{ __($title) }}</h3>
            @forelse($data as $label => $n)
                <div class="mb-2 text-sm">
                    <div class="flex justify-between"><span>{{ str_replace('_', ' ', $label) }}</span><span class="tabular-nums">{{ $n }}</span></div>
                    <div class="h-1.5 bg-line"><div class="h-1.5 bg-sea" style="width: {{ round($n / $max * 100) }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('No data for this filter.') }}</p>
            @endforelse
        </div>
    @endforeach
</section>

<section class="mt-5 overflow-x-auto bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs text-muted">
        <tr>
            <th class="p-3">{{ __('Shipment') }}</th><th class="p-3">{{ __('Route') }}</th><th class="p-3">{{ __('Carrier') }}</th>
            <th class="p-3">{{ __('Status') }}</th><th class="p-3">{{ __('Expected arrival') }}</th><th class="p-3">{{ __('ETA') }}</th><th class="p-3">{{ __('Delay') }}</th><th class="p-3">{{ __('Delay reason') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $s)
            @php $a = $eta->assess($s); @endphp
            <tr class="border-b border-line">
                <td class="p-3"><a class="font-medium text-sea underline" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a><br><span class="text-xs text-muted">{{ $s->cargo_type }}</span></td>
                <td class="p-3">{{ $s->origin->name }} &rarr; {{ $s->destination->name }}</td>
                <td class="p-3">{{ $s->carrier->name }}</td>
                <td class="p-3">@include('partials.status', ['status' => $s->status])</td>
                <td class="p-3 tabular-nums">{{ $s->expected_arrival_at->translatedFormat('d M Y H:i') }}</td>
                <td class="p-3 tabular-nums">{{ $s->estimated_arrival_at?->translatedFormat('d M Y H:i') }}</td>
                <td class="p-3">@include('partials.delay', ['severity' => $a['severity'], 'hours' => $a['delay_hours']])</td>
                <td class="p-3 text-xs text-muted">{{ $a['delayed'] ? $a['reason'] : '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="p-6 text-center text-muted">{{ __('No shipments match your filters.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
<div class="no-print mt-4">{{ $rows->links() }}</div>
@endsection
