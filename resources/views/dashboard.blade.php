@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')

{{-- Customer dashboard header (customers only see their own shipments: scoped on the server) --}}
@if(auth()->user()->isCustomer())
    <div class="mb-4">
        <h1 class="font-display text-3xl">{{ __('Customer dashboard') }}</h1>
        <p class="text-sm text-muted">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}@if(auth()->user()->company) &middot; {{ auth()->user()->company }}@endif</p>
    </div>
    @if(($stats['total'] ?? 0) === 0)
        <div class="mb-4 border-l-4 border-sea bg-white px-4 py-3 text-sm">
            <b>{{ __('No shipments yet.') }}</b>
            {{ __('Once an operator creates a shipment for your account, it will appear here with its status, ETA, timeline and route on the map.') }}
        </div>
    @endif
@endif

{{-- KPI band: values come from the database via StatsService --}}
<section class="grid grid-cols-2 divide-x divide-line bg-white md:grid-cols-5">
    @foreach([
        'total' => ['Total shipments', ''],
        'in_transit' => ['In transit', 'text-sea'],
        'delivered' => ['Delivered', 'text-ok'],
        'delayed' => ['Delayed', 'text-signal'],
        'open_exceptions' => ['Open exceptions', 'text-alarm'],
    ] as $key => [$label, $cls])
        <div class="px-5 py-4">
            <div class="font-display text-4xl tabular-nums {{ $cls }}" data-kpi="{{ $key }}">{{ $stats[$key] }}</div>
            <div class="text-xs text-muted">{{ __($label) }}</div>
        </div>
    @endforeach
</section>
<p class="mt-2 text-xs text-muted">
    {{ __('Delay rate') }} <b data-kpi="delay_rate">{{ $stats['delay_rate'] }}</b>% &middot;
    {{ __('Exception rate') }} <b data-kpi="exception_rate">{{ $stats['exception_rate'] }}</b>% &middot;
    {{ __('On-time delivery') }} <b data-kpi="on_time_rate">{{ $stats['on_time_rate'] ?? 'n/a' }}</b>% &middot;
    {{ __('Avg delay of late deliveries') }} <b data-kpi="avg_delay_hours">{{ $stats['avg_delay_hours'] }}</b>h &middot;
    {{ __('Avg exception resolution time') }} <b data-kpi="avg_resolution_hours">{{ $stats['avg_resolution_hours'] ?? 'n/a' }}</b>h
</p>

{{-- Reports shortcut --}}
@if(auth()->user()->isStaff())
<section class="mt-5 bg-white p-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-display text-lg">{{ __('Reports') }}</h3>
            <p class="text-sm text-muted">{{ __('Summarise shipments by status, carrier and delay, then download the CSV or print the report.') }}</p>
        </div>
        <div class="flex gap-2 text-sm">
@if(auth()->user()->isStaff())
        <a href="{{ route('reports.index') }}" class="bg-sea px-4 py-2 text-white">{{ __('Open report') }}</a>
            <a href="{{ route('reports.export') }}" class="border border-line px-4 py-2">{{ __('Download CSV') }}</a>
@endif
        </div>
    </div>
</section>
@endif

{{-- Live world map --}}
<section class="mt-5">
    <div class="mb-2 flex flex-wrap items-center gap-3 text-sm">
        <h2 class="font-display text-xl">{{ __('Live fleet map') }}</h2>
        <span id="map-status" class="text-xs text-muted">{{ __('loading...') }}</span>
        <div class="ml-auto flex items-center gap-2 text-xs">
            <span id="sim-clock" class="text-muted">{{ __('Real time') }}</span>
            <span class="text-muted">{{ __('Speed') }}</span>
            @foreach([1, 60, 600, 3600] as $x)
                <button type="button" data-speed="{{ $x }}" class="border border-ink px-2 py-1">x{{ $x }}</button>
            @endforeach
        </div>
    </div>
    <div id="map" class="h-[540px] w-full border border-line bg-white"></div>
    <p class="mt-1 text-xs text-muted">{{ __('Vessel positions are computed from schedule, route and exceptions and refresh every 3 seconds. Use the speed buttons to watch ships move faster (display only; nothing is changed in the database).') }}</p>
</section>

<section class="mt-5 bg-white p-4">
    <h3 class="mb-2 font-display text-lg">{{ __('Active shipments') }}</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted">
            <tr>
                <th class="p-2">{{ __('Mode') }}</th><th class="p-2">{{ __('Shipment') }}</th><th class="p-2">{{ __('Origin') }}</th>
                <th class="p-2">{{ __('Destination') }}</th><th class="p-2">{{ __('Progress') }}</th><th class="p-2">{{ __('ETA') }}</th>
                <th class="p-2">{{ __('Delay') }}</th><th class="p-2">{{ __('Destination weather') }}</th><th class="p-2">{{ __('Destination currency') }}</th>
            </tr>
            </thead>
            <tbody id="ship-rows"><tr><td colspan="9" class="p-4 text-muted">{{ __('Loading...') }}</td></tr></tbody>
        </table>
    </div>
</section>

<section class="mt-6 bg-white p-4">
    <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
        <h3 class="font-display text-lg">{{ __('Weather at ports and airports') }}</h3>
        <span class="text-xs text-muted">{{ __('Source: Open-Meteo. Informational only; not used to predict delays.') }}</span>
    </div>
    <div id="wx-grid" class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-6"><p class="col-span-full text-sm text-muted">{{ __('Loading weather...') }}</p></div>
</section>

<section class="mt-6 bg-white p-4">
    <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
        <h3 class="font-display text-lg">{{ __('Currency and exchange rate to Rupiah') }}</h3>
        <span class="text-xs text-muted">{{ __('Rates by') }} <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener" class="underline">Exchange Rate API</a>. {{ __('Indicative rates, not for trading. Updated:') }} <span id="fx-updated">-</span></span>
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="overflow-x-auto lg:col-span-2">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs text-muted"><tr><th class="p-2">{{ __('Country') }}</th><th class="p-2">{{ __('Currency') }}</th><th class="p-2">{{ __('Exchange rate') }}</th></tr></thead>
                <tbody id="fx-rows"><tr><td colspan="3" class="p-3 text-muted">{{ __('Loading...') }}</td></tr></tbody>
            </table>
        </div>
        <div class="border border-line p-3 text-sm">
            <div class="mb-2 font-medium">{{ __('Convert to Rupiah') }}</div>
            <div class="flex gap-2">
                <input id="fx-amount" type="number" min="0" step="any" value="100" class="w-full min-w-0 border border-line px-2 py-1" aria-label="{{ __('Amount') }}">
                <select id="fx-code" class="max-w-[9rem] border border-line px-2 py-1"></select>
            </div>
            <div class="mt-3 text-xs text-muted">{{ __('Result') }}</div>
            <div id="fx-result" class="font-display text-2xl">-</div>
        </div>
    </div>
</section>

<section class="mt-6 grid gap-6 md:grid-cols-2">
    <div class="bg-white p-4"><h3 class="mb-2 font-display text-lg">{{ __('By status') }}</h3><div class="h-64"><canvas id="chStatus"></canvas></div></div>
    <div class="bg-white p-4"><h3 class="mb-2 font-display text-lg">{{ __('By carrier') }}</h3><div class="h-64"><canvas id="chCarrier"></canvas></div></div>
</section>

<section class="mt-6 grid gap-6 md:grid-cols-3">
    <div class="bg-white p-4 md:col-span-1">
        <h3 class="mb-2 font-display text-lg">{{ __('Most delayed') }}</h3>
        @forelse($delayed as $s)
            @php $a = app(\App\Services\EtaService::class)->assess($s); @endphp
            <a href="{{ route('shipments.show', $s) }}" class="flex justify-between border-b border-line py-2 text-sm hover:bg-paper">
                <span>{{ $s->shipment_number }}<br><span class="text-xs text-muted">{{ $s->origin->name }} &rarr; {{ $s->destination->name }}</span></span>
                @include('partials.delay', ['severity' => $a['severity'], 'hours' => $a['delay_hours']])
            </a>
        @empty
            <p class="text-sm text-muted">{{ __('No delayed shipments.') }}</p>
        @endforelse
    </div>
    <div class="bg-white p-4 md:col-span-1">
        <h3 class="mb-2 font-display text-lg">{{ __('Open exceptions') }}</h3>
        @forelse($exceptions as $e)
            <a href="{{ route('shipments.show', $e->shipment) }}" class="block border-b border-line py-2 text-sm hover:bg-paper">
                <span class="font-medium">{{ str_replace('_', ' ', $e->type) }}</span>
                <span class="text-xs text-alarm">{{ $e->severity }} &middot; {{ $e->status }}</span><br>
                <span class="text-xs text-muted">{{ $e->shipment->shipment_number }} &middot; {{ $e->detected_at->diffForHumans() }}</span>
            </a>
        @empty
            <p class="text-sm text-muted">{{ __('No open exceptions.') }}</p>
        @endforelse
    </div>
    <div class="bg-white p-4 md:col-span-1">
        <div class="mb-2 flex items-center justify-between">
            <h3 class="font-display text-lg">{{ __('Notifications') }}</h3>
            <form method="post" action="{{ route('notifications.read') }}">@csrf<button class="text-xs underline">{{ __('Mark all read') }}</button></form>
        </div>
        @forelse($notifications as $n)
            <div class="border-b border-line py-2 text-sm {{ $n->read_at ? 'text-muted' : '' }}">
                {{ $n->message }}<br><span class="text-xs text-muted">{{ $n->created_at->diffForHumans() }}</span>
            </div>
        @empty
            <p class="text-sm text-muted">{{ __('Nothing yet.') }}</p>
        @endforelse
    </div>
</section>
@endsection

@push('scripts')
<script>
    CT.initSpeedControls();
    const numLocale = document.documentElement.lang === 'id' ? 'id-ID' : 'en-US';
    const rp = (n) => new Intl.NumberFormat(numLocale, { style: 'currency', currency: 'IDR', maximumFractionDigits: n >= 100 ? 0 : 2, minimumFractionDigits: 0 }).format(n);
    const fxRates = {};
    const fxByLoc = {};
    const wxById = {};
    let pinLayer = null;
    let lastList = [];

    function renderRows(list) {
        const body = document.getElementById('ship-rows');
        if (!list.length) { body.innerHTML = '<tr><td colspan="9" class="p-4 text-muted">' + CT.esc(t('No active shipments.')) + '</td></tr>'; return; }
        body.innerHTML = list.map((it) => {
            const pct = Math.round(it.progress * 100);
            const w = wxById[it.destination_id];
            const wx = w ? CT.esc(w.icon) + ' ' + (w.temperature_c == null ? '-' : Math.round(w.temperature_c) + '\u00b0C') + ' <span class="text-xs text-muted">' + CT.esc(w.text) + '</span>' : '<span class="text-xs text-muted">-</span>';
            const cur = fxByLoc[it.destination_id];
            const rate = cur ? fxRates[cur] : null;
            const fxCell = cur ? '<b>' + CT.esc(cur) + '</b>' + (rate ? ' <span class="text-xs text-muted">1 = ' + rp(rate) + '</span>' : '') : '-';
            const delay = it.delay_hours > 0
                ? '<span class="text-xs font-semibold" style="color:' + CT.vehicleColor({ severity: it.severity }) + '">+' + it.delay_hours + 'h ' + CT.esc(it.severity) + '</span>'
                : '<span class="text-xs text-ok">' + CT.esc(t('On time')) + '</span>';
            const label = it.mode === 'air' ? t('Air freight') : t('Sea freight');
            return '<tr class="border-b border-line">' +
                '<td class="p-2"><span class="mode-ico" style="color:' + CT.vehicleColor({ mode: it.mode }) + '" title="' + CT.esc(label) + '">' + (it.mode === 'air' ? CT.icons.plane : CT.icons.ship) + '</span></td>' +
                '<td class="p-2"><a class="font-medium text-sea underline" href="/shipments/' + it.id + '">' + CT.esc(it.shipment_number) + '</a></td>' +
                '<td class="p-2">' + CT.esc(it.origin) + ' <span class="text-xs text-muted">(' + CT.esc(it.origin_country) + ')</span></td>' +
                '<td class="p-2 font-medium">' + CT.esc(it.destination) + ' <span class="text-xs font-normal text-muted">(' + CT.esc(it.destination_country) + ')</span></td>' +
                '<td class="p-2"><div class="h-1.5 w-24 bg-line"><div class="h-1.5 bg-sea" style="width:' + pct + '%"></div></div><span class="text-xs text-muted">' + pct + '%</span></td>' +
                '<td class="p-2 tabular-nums">' + CT.esc(CT.fmtUtc(new Date(it.eta)).slice(0, 16)) + ' UTC</td>' +
                '<td class="p-2">' + delay + '</td><td class="p-2">' + wx + '</td><td class="p-2">' + fxCell + '</td></tr>';
        }).join('');
    }

    const map = CT.liveMap({ el: 'map', url: '/live/positions', interval: 3000, onData: (j) => { lastList = j.data; renderRows(lastList); } });

    async function loadWeather() {
        const grid = document.getElementById('wx-grid');
        try {
            const r = await fetch('/live/weather', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const j = await r.json();
            if (!j.available) { grid.innerHTML = '<p class="col-span-full text-sm text-muted">' + CT.esc(t('Weather data unavailable.')) + (j.error ? ' <span class="text-xs">(' + CT.esc(j.error) + ')</span>' : '') + '</p>'; return; }
            j.data.forEach((w) => { wxById[w.id] = w; });
            grid.innerHTML = j.data.map((w) =>
                '<div class="border border-line p-2 text-sm"><div class="text-xs text-muted">' + CT.esc(w.country) + '</div>' +
                '<div class="font-medium">' + CT.esc(w.name) + '</div>' +
                '<div class="mt-1 text-lg">' + CT.esc(w.icon) + ' ' + (w.temperature_c == null ? '-' : Math.round(w.temperature_c) + '\u00b0C') + '</div>' +
                '<div class="text-xs text-muted">' + CT.esc(w.text) + ' &middot; ' + CT.esc(t('Wind')) + ' ' + (w.wind_kmh == null ? '-' : CT.esc(w.wind_kmh)) + ' km/h</div></div>').join('');
            if (pinLayer) map.removeLayer(pinLayer);
            pinLayer = CT.addLocationPins(map, j.data);
            renderRows(lastList);
        } catch (e) {
            grid.innerHTML = '<p class="col-span-full text-sm text-muted">' + CT.esc(t('Weather data unavailable.')) + '</p>';
        }
    }
    loadWeather();
    setInterval(loadWeather, 600000);

    async function loadCurrency() {
        const body = document.getElementById('fx-rows');
        try {
            const r = await fetch('/live/currency', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const j = await r.json();
            if (!j.available) {
                body.innerHTML = '<tr><td colspan="3" class="p-3 text-muted">' + CT.esc(t('Currency data unavailable.')) + (j.error ? ' <span class="text-xs">(' + CT.esc(j.error) + ')</span>' : '') + '</td></tr>';
                return;
            }
            Object.assign(fxRates, j.rates);
            Object.assign(fxByLoc, j.by_location);
            document.getElementById('fx-updated').textContent = j.updated_at ? j.updated_at.replace(' +0000', ' UTC') : '-';
            body.innerHTML = j.rows.map((x) =>
                '<tr class="border-b border-line"><td class="p-2">' + CT.esc(x.country) + '</td>' +
                '<td class="p-2"><b>' + CT.esc(x.code) + '</b> <span class="text-xs text-muted">' + CT.esc(x.name) + '</span></td>' +
                '<td class="p-2 tabular-nums">' + (x.idr_per_unit ? '1 ' + CT.esc(x.code) + ' = <b>' + rp(x.idr_per_unit) + '</b>' : '-') + '</td></tr>').join('');

            const sel = document.getElementById('fx-code');
            const seen = new Set();
            sel.innerHTML = j.rows.filter((x) => !seen.has(x.code) && seen.add(x.code))
                .map((x) => '<option value="' + CT.esc(x.code) + '">' + CT.esc(x.code) + ' - ' + CT.esc(x.name) + '</option>').join('');
            if (fxRates.USD) sel.value = 'USD';
            const calc = () => {
                const a = parseFloat(document.getElementById('fx-amount').value);
                const rate = fxRates[sel.value];
                document.getElementById('fx-result').textContent = (isNaN(a) || !rate) ? '-' : rp(a * rate);
            };
            if (!sel.dataset.bound) {
                document.getElementById('fx-amount').addEventListener('input', calc);
                sel.addEventListener('change', calc);
                sel.dataset.bound = '1';
            }
            calc();
            renderRows(lastList);
        } catch (e) {
            body.innerHTML = '<tr><td colspan="3" class="p-3 text-muted">' + CT.esc(t('Currency data unavailable.')) + '</td></tr>';
        }
    }
    loadCurrency();
    setInterval(loadCurrency, 3600000);

    const init = @json($stats);
    Chart.defaults.color = '#c9d6c9';
    Chart.defaults.borderColor = 'rgba(255,255,255,.12)';
    const cs = ['#3a9a63', '#a98467', '#8fc26a', '#e0a400', '#e5564a', '#7f8f84'];
    const chStatus = new Chart(document.getElementById('chStatus'), {
        type: 'doughnut',
        data: { labels: Object.keys(init.by_status), datasets: [{ data: Object.values(init.by_status), backgroundColor: cs }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'right' } } },
    });
    const chCarrier = new Chart(document.getElementById('chCarrier'), {
        type: 'bar',
        data: { labels: Object.keys(init.by_carrier), datasets: [{ label: t('Shipments'), data: Object.values(init.by_carrier), backgroundColor: '#3a9a63' }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    });

    async function refreshStats() {
        try {
            const r = await fetch('/live/stats', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) return;
            const s = await r.json();
            document.querySelectorAll('[data-kpi]').forEach((el) => {
                const v = s[el.dataset.kpi]; el.textContent = v === null || v === undefined ? 'n/a' : v;
            });
            chStatus.data.labels = Object.keys(s.by_status); chStatus.data.datasets[0].data = Object.values(s.by_status); chStatus.update();
            chCarrier.data.labels = Object.keys(s.by_carrier); chCarrier.data.datasets[0].data = Object.values(s.by_carrier); chCarrier.update();
        } catch (e) { /* keep last values */ }
    }
    setInterval(refreshStats, 15000);
</script>
@endpush
