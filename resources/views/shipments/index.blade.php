@extends('layouts.app')
@section('title', __('Shipments'))
@section('content')
@php
    $sortLink = fn ($col) => request()->fullUrlWithQuery(['sort' => $col, 'dir' => (($f['sort'] ?? '') === $col && ($f['dir'] ?? 'desc') === 'asc') ? 'desc' : 'asc']);
@endphp
<div class="mb-4 flex items-center justify-between">
    <h1 class="font-display text-3xl">{{ __('Shipments') }}</h1>
    @if(auth()->user()->isStaff())
        <a href="{{ route('shipments.create') }}" class="bg-ink px-4 py-2 text-sm text-white hover:bg-sea">{{ __('New shipment') }}</a>
    @endif
</div>

<form method="get" class="grid gap-3 bg-white p-4 text-sm md:grid-cols-4">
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
        <option value="1" @selected(($f['delayed'] ?? '') === '1')>Delayed only</option>
        <option value="0" @selected(($f['delayed'] ?? '') === '0')>On time only</option>
    </select>
    <select name="origin_id" class="border border-line px-2 py-1">
        <option value="">{{ __('Any origin') }}</option>
        @foreach($locations as $l)<option value="{{ $l->id }}" @selected(($f['origin_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach
    </select>
    <select name="destination_id" class="border border-line px-2 py-1">
        <option value="">{{ __('Any destination') }}</option>
        @foreach($locations as $l)<option value="{{ $l->id }}" @selected(($f['destination_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach
    </select>
    <label class="flex items-center gap-2">{{ __('Arrival from') }} <input type="date" name="from" value="{{ $f['from'] ?? '' }}" class="border border-line px-2 py-1"></label>
    <label class="flex items-center gap-2">{{ __('to') }} <input type="date" name="to" value="{{ $f['to'] ?? '' }}" class="border border-line px-2 py-1"></label>
    <div class="md:col-span-4 flex gap-3">
        <button class="bg-sea px-4 py-1 text-white">{{ __('Apply') }}</button>
        <a href="{{ route('shipments.index') }}" class="px-2 py-1 underline">{{ __('Reset') }}</a>
    </div>
</form>

<div class="mt-4 overflow-x-auto bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs text-muted">
        <tr>
            <th class="p-3"><a href="{{ $sortLink('shipment_number') }}">{{ __('Shipment') }}</a></th>
            <th class="p-3">{{ __('Route') }}</th><th class="p-3">{{ __('Carrier') }}</th>
            <th class="p-3"><a href="{{ $sortLink('status') }}">{{ __('Status') }}</a></th>
            <th class="p-3"><a href="{{ $sortLink('estimated_arrival_at') }}">{{ __('ETA') }}</a></th>
            <th class="p-3">{{ __('Delay') }}</th>
        </tr>
        </thead>
        <tbody>
        @php $eta = app(\App\Services\EtaService::class); @endphp
        @forelse($shipments as $s)
            @php $a = $eta->assess($s); @endphp
            <tr class="border-b border-line hover:bg-paper">
                <td class="p-3"><a class="font-medium text-sea underline" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a><br><span class="text-xs text-muted">{{ $s->cargo_type }}</span></td>
                <td class="p-3">{{ $s->origin->name }} &rarr; {{ $s->destination->name }}</td>
                <td class="p-3">{{ $s->carrier->name }}</td>
                <td class="p-3">@include('partials.status', ['status' => $s->status])</td>
                <td class="p-3 tabular-nums">{{ $s->estimated_arrival_at?->translatedFormat('d M Y H:i') }}</td>
                <td class="p-3">@include('partials.delay', ['severity' => $a['severity'], 'hours' => $a['delay_hours']])</td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-muted">{{ __('No shipments match your filters.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $shipments->links() }}</div>
@endsection
