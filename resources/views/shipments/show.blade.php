@extends('layouts.app')
@section('title', $s->shipment_number)
@section('content')
<div class="mb-4 flex flex-wrap items-center gap-3">
    <h1 class="font-display text-3xl">{{ $s->shipment_number }}</h1>
    @include('partials.status', ['status' => $s->status])
    @include('partials.delay', ['severity' => $assess['severity'], 'hours' => $assess['delay_hours']])
    <div class="ml-auto flex items-center gap-4 text-sm">
        @if($canEdit)<a href="{{ route('shipments.edit', $s) }}" class="bg-ink px-3 py-1 text-white hover:bg-sea">{{ __('Edit') }}</a>@endif
        @can('delete', $s)
            <form method="post" action="{{ route('shipments.destroy', $s) }}" onsubmit="return confirm('{{ __('Delete this shipment?') }}')">@csrf @method('DELETE')<button class="border border-alarm px-3 py-1 text-alarm">{{ __('Delete') }}</button></form>
        @endcan
        <a href="{{ route('shipments.index') }}" class="underline">{{ __('Back to list') }}</a>
    </div>
</div>

<section class="grid gap-6 lg:grid-cols-5">
    <div class="lg:col-span-3">
        <div class="mb-2 flex items-center gap-2 text-xs">
            <span id="map-status" class="text-muted"></span>
            <span id="sim-clock" class="ml-auto text-muted">{{ __('Real time') }}</span>
            @foreach([1, 60, 600, 3600] as $x)
                <button type="button" data-speed="{{ $x }}" class="border border-ink px-2 py-1">x{{ $x }}</button>
            @endforeach
        </div>
        <div id="map" class="h-[420px] w-full border border-line bg-white"></div>
    </div>

    <div class="space-y-4 lg:col-span-2">
        <div class="bg-white p-4 text-sm">
            <h2 class="mb-2 font-display text-lg">{{ __('Details') }}</h2>
            <dl class="grid grid-cols-3 gap-y-1">
                <dt class="text-muted">{{ __('Customer') }}</dt><dd class="col-span-2">{{ $s->customer->name }}</dd>
                <dt class="text-muted">{{ __('Carrier') }}</dt><dd class="col-span-2">{{ $s->carrier->name }}</dd>
                <dt class="text-muted">{{ __('Currency at destination') }}</dt><dd class="col-span-2" id="cur-dest">-</dd>
                <dt class="text-muted">{{ __('Mode') }}</dt><dd class="col-span-2">{{ $s->carrier->mode === 'air' ? __('Air freight') : __('Sea freight') }}</dd>
                <dt class="text-muted">{{ __('Operator') }}</dt><dd class="col-span-2">{{ $s->operator?->name ?? __('Unassigned (any operator)') }}</dd>
                <dt class="text-muted">{{ __('Route') }}</dt><dd class="col-span-2">{{ $s->origin->name }} &rarr; {{ $s->destination->name }}</dd>
                <dt class="text-muted">{{ __('Cargo') }}</dt><dd class="col-span-2">{{ $s->cargo_type }}, {{ number_format($s->weight_kg) }} {{ __('kg') }}{{ $s->volume_cbm ? ', ' . $s->volume_cbm . ' cbm' : '' }}</dd>
                <dt class="text-muted">{{ __('Expected') }}</dt><dd class="col-span-2 tabular-nums">{{ $s->expected_departure_at->translatedFormat('d M Y H:i') }} &rarr; {{ $s->expected_arrival_at->translatedFormat('d M Y H:i') }}</dd>
                <dt class="text-muted">{{ __('Estimated arrival') }}</dt><dd class="col-span-2 tabular-nums">{{ $s->estimated_arrival_at?->translatedFormat('d M Y H:i') }}</dd>
            </dl>
            <p class="mt-3 border-l-4 {{ $assess['delayed'] ? 'border-signal' : 'border-ok' }} bg-paper px-3 py-2 text-xs">{{ $assess['reason'] }}</p>
            @can('assign', $s)
                <form method="post" action="{{ route('shipments.assign', $s) }}" class="mt-3 flex gap-2 text-xs">
                    @csrf
                    <select name="operator_id" class="border border-line px-2 py-1">
                        <option value="">{{ __('Unassigned (any operator)') }}</option>
                        @foreach($operators as $o)<option value="{{ $o->id }}" @selected($s->operator_id === $o->id)>{{ $o->name }}</option>@endforeach
                    </select>
                    <button class="bg-ink px-3 py-1 text-white hover:bg-sea">{{ __('Assign operator') }}</button>
                </form>
            @endcan
        </div>

        <div class="bg-white p-4 text-sm" id="weather">
            <h2 class="mb-1 font-display text-lg">{{ __('Weather at current position') }}</h2>
            <p class="text-muted" id="wx-text">{{ __('Loading...') }}</p>
        </div>

        <div class="bg-white p-4 text-sm">
            <h2 class="mb-2 font-display text-lg">{{ __('Weather at origin and destination') }}</h2>
            <div id="wx-od" class="grid grid-cols-2 gap-3"><p class="col-span-2 text-muted">{{ __('Loading weather...') }}</p></div>
        </div>
    </div>
</section>

<section class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="bg-white p-4">
        <h2 class="mb-3 font-display text-lg">{{ __('Timeline') }}</h2>
        <ol class="space-y-3 border-l-2 border-line pl-4 text-sm">
            @foreach($s->events as $e)
                <li class="relative">
                    <span class="absolute -left-[22px] top-1.5 h-3 w-3 rounded-full border-2 {{ $e->is_exception ? 'border-alarm bg-alarm' : 'border-ink bg-white' }}"></span>
                    <div class="flex flex-wrap items-baseline gap-2">
                        <b class="{{ $e->is_exception ? 'text-alarm' : '' }}">{{ $e->is_exception ? __('EXCEPTION') : str_replace('_', ' ', $e->event_type) }}</b>
                        <span class="text-xs tabular-nums text-muted">{{ $e->occurred_at->translatedFormat('d M Y H:i') }}</span>
                    </div>
                    <div>{{ $e->location_name }}</div>
                    <div class="text-xs text-muted">{{ $e->description }}</div>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="space-y-6">
        <div class="bg-white p-4 text-sm">
            <h2 class="mb-3 font-display text-lg">{{ __('Exceptions') }}</h2>
            @forelse($s->exceptions->sortByDesc('detected_at') as $x)
                <div class="mb-2 flex flex-wrap items-center gap-2 border-b border-line pb-2">
                    <b>{{ str_replace('_', ' ', $x->type) }}</b>
                    <span class="text-xs text-alarm">{{ $x->severity }}</span>
                    <span class="text-xs text-muted">{{ $x->status }} &middot; +{{ $x->delay_hours }}h &middot; {{ __('detected') }} {{ $x->detected_at->translatedFormat('d M H:i') }}{{ $x->resolved_at ? ', ' . __('resolved') . ' ' . $x->resolved_at->translatedFormat('d M H:i') : '' }}</span>
                    @if($canEdit && $x->status !== 'RESOLVED')
                        <form method="post" action="{{ route('exceptions.update', $x) }}" class="ml-auto flex gap-1">
                            @csrf @method('PATCH')
                            @if($x->status === 'OPEN')<button name="status" value="INVESTIGATING" class="border border-ink px-2 py-0.5 text-xs">{{ __('Investigate') }}</button>@endif
                            <button name="status" value="RESOLVED" class="bg-ok px-2 py-0.5 text-xs text-white">{{ __('Resolve') }}</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-muted">{{ __('No exceptions.') }}</p>
            @endforelse

            @if($canEdit)
                <form method="post" action="{{ route('shipments.exceptions.store', $s) }}" class="mt-3 grid grid-cols-2 gap-2">
                    @csrf
                    <select name="type" class="border border-line px-2 py-1">@foreach($excTypes as $t)<option>{{ $t }}</option>@endforeach</select>
                    <select name="severity" class="border border-line px-2 py-1"><option>LOW</option><option selected>MEDIUM</option><option>HIGH</option></select>
                    <input name="delay_hours" type="number" min="0" placeholder="{{ __('Delay (hours)') }}" class="border border-line px-2 py-1">
                    <input name="description" placeholder="{{ __('Description') }}" class="border border-line px-2 py-1">
                    <button class="col-span-2 bg-alarm px-3 py-1 text-white">{{ __('Report exception') }}</button>
                </form>
            @endif
        </div>

        @if($canEdit)
        <div class="bg-white p-4 text-sm">
            <h2 class="mb-3 font-display text-lg">{{ __('Add tracking event') }}</h2>
            <form method="post" action="{{ route('shipments.events.store', $s) }}" class="grid grid-cols-2 gap-2">
                @csrf
                <select name="event_type" class="border border-line px-2 py-1">@foreach($eventTypes as $t)<option>{{ $t }}</option>@endforeach</select>
                <input name="occurred_at" type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" class="border border-line px-2 py-1">
                <select name="location_id" class="border border-line px-2 py-1"><option value="">{{ __('Location (optional)') }}</option>@foreach($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select>
                <input name="description" placeholder="{{ __('Description') }}" class="border border-line px-2 py-1">
                <input name="latitude" type="number" step="any" placeholder="{{ __('Latitude') }}" class="border border-line px-2 py-1">
                <input name="longitude" type="number" step="any" placeholder="{{ __('Longitude') }}" class="border border-line px-2 py-1">
                <button class="col-span-2 bg-ink px-3 py-1 text-white hover:bg-sea">{{ __('Add event') }}</button>
            </form>
            <p class="mt-2 text-xs text-muted">{!! __('Status changes are validated: CREATED &rarr; BOOKED &rarr; PICKED_UP &rarr; IN_TRANSIT &rarr; DELIVERED. Older events are never overwritten.') !!}</p>
        </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
    CT.initSpeedControls();
    const map = CT.liveMap({ el: 'map', url: '/live/positions', shipment: {{ $s->id }}, interval: 3000, fit: true });
    CT.addEventMarkers(map, @json($markers));

    (async () => {
        const el = document.getElementById('wx-text');
        try {
            const r = await fetch('/live/weather/{{ $s->id }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const j = await r.json();
            el.textContent = j.available
                ? (j.data.icon || '') + ' ' + (j.data.text || '') + ' · ' + j.data.temperature_c + ' °C, ' + t('wind') + ' ' + j.data.wind_kmh + ' km/h (' + j.data.source + '). ' + j.note
                : j.note;
        } catch (e) { el.textContent = t('Weather service unavailable.'); }
    })();

    (async () => {
        const box = document.getElementById('wx-od');
        try {
            const r = await fetch('/live/weather', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const j = await r.json();
            if (!j.available) { box.textContent = t('Weather data unavailable.'); return; }
            const pick = (id, label) => {
                const w = j.data.find((x) => x.id === id);
                return w ? '<div><div class="text-xs text-muted">' + CT.esc(label) + '</div><div class="font-medium">' + CT.esc(w.name) + ' (' + CT.esc(w.country) + ')</div>' +
                    '<div class="text-lg">' + CT.esc(w.icon) + ' ' + (w.temperature_c == null ? '-' : Math.round(w.temperature_c) + '\u00b0C') + '</div>' +
                    '<div class="text-xs text-muted">' + CT.esc(w.text) + '</div></div>' : '';
            };
            box.innerHTML = pick({{ $s->origin_id }}, t('Origin')) + pick({{ $s->destination_id }}, t('Destination'));
        } catch (e) { box.textContent = t('Weather data unavailable.'); }
    })();

    (async () => {
        const el = document.getElementById('cur-dest');
        try {
            const r = await fetch('/live/currency', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const j = await r.json();
            const code = j.by_location && j.by_location['{{ $s->destination_id }}'];
            if (!code) { el.textContent = '-'; return; }
            const rate = j.rates && j.rates[code];
            const fmt = new Intl.NumberFormat(document.documentElement.lang === 'id' ? 'id-ID' : 'en-US', { style: 'currency', currency: 'IDR', maximumFractionDigits: rate >= 100 ? 0 : 2 });
            el.textContent = rate ? code + ' (1 ' + code + ' = ' + fmt.format(rate) + ')' : code;
        } catch (e) { el.textContent = t('Currency data unavailable.'); }
    })();
</script>
@endpush
