<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="color-scheme" content="dark">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CargoTrace') - CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Sans+Condensed:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans text-ink antialiased">
@auth
<div class="min-h-screen lg:flex">
    <div id="sb-overlay" class="fixed inset-0 z-30 hidden bg-black/40 lg:hidden"></div>

    {{-- left sidebar: menu stacked vertically --}}
    <aside id="sidebar" class="brand-gradient fixed inset-y-0 left-0 z-40 flex w-60 shrink-0 -translate-x-full flex-col text-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <a href="{{ route('dashboard') }}" class="block px-5 py-5 font-display text-3xl tracking-tight">CargoTrace</a>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
            <div class="px-3 pb-1 pt-2 text-[11px] uppercase tracking-wider text-white/50">{{ __('Menu') }}</div>
            @include('partials.nav-link', ['href' => route('dashboard'), 'label' => __('Dashboard'), 'active' => request()->routeIs('dashboard'),
                'icon' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'])
            @include('partials.nav-link', ['href' => route('shipments.index'), 'label' => __('Shipments'), 'active' => request()->routeIs('shipments.index', 'shipments.show', 'shipments.edit'),
                'icon' => 'M21 8l-9-5-9 5v8l9 5 9-5V8zM3 8l9 5 9-5M12 13v8'])
                @if(auth()->user()->isStaff())
            @include('partials.nav-link', ['href' => route('reports.index'), 'label' => __('Reports'), 'active' => request()->routeIs('reports.*'),
                'icon' => 'M4 20V10M10 20V4M16 20v-7M22 20H2'])
                
                @include('partials.nav-link', ['href' => route('shipments.create'), 'label' => __('New shipment'), 'active' => request()->routeIs('shipments.create'),
                    'icon' => 'M12 5v14M5 12h14'])
            @endif

            @if(auth()->user()->isAdmin())
                <div class="px-3 pb-1 pt-5 text-[11px] uppercase tracking-wider text-white/50">{{ __('Admin') }}</div>
                @include('partials.nav-link', ['href' => route('admin.carriers.index'), 'label' => __('Carriers'), 'active' => request()->routeIs('admin.carriers.*'),
                    'icon' => 'M3 17h18l-2 4H5zM7 17V9h10v8M10 9V5h4v4'])
                @include('partials.nav-link', ['href' => route('admin.locations.index'), 'label' => __('Locations'), 'active' => request()->routeIs('admin.locations.*'),
                    'icon' => 'M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11zM12 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4z'])
                @include('partials.nav-link', ['href' => route('admin.users.index'), 'label' => __('Users'), 'active' => request()->routeIs('admin.users.*'),
                    'icon' => 'M16 19v-1a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v1M10 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM20 19v-1a3 3 0 0 0-2-2.8M16 5.2a3 3 0 0 1 0 5.6'])
                @include('partials.nav-link', ['href' => route('admin.audit.index'), 'label' => __('Audit log'), 'active' => request()->routeIs('admin.audit.*'),
                    'icon' => 'M9 3h6a1 1 0 0 1 1 1v1H8V4a1 1 0 0 1 1-1zM6 5h12v16H6zM9 11h6M9 15h6'])
                @include('partials.nav-link', ['href' => route('admin.settings.edit'), 'label' => __('Settings'), 'active' => request()->routeIs('admin.settings.*'),
                    'icon' => 'M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0M16 4v4M10 10v4M18 16v4'])
            @endif
        </nav>

        <div class="border-t border-white/15 p-4 text-xs">
            <div class="font-medium">{{ auth()->user()->name }}</div>
            <div class="mb-3 text-white/60">{{ auth()->user()->role }}</div>
            <form method="post" action="{{ route('logout') }}">@csrf
                <button class="w-full border border-white/30 px-3 py-1.5 hover:bg-white/10">{{ __('Log out') }}</button>
            </form>
        </div>
    </aside>
@endauth

<div class="min-w-0 flex-1">
    @auth
    {{-- slim top bar: clock, language, notifications --}}
    <header class="sticky top-0 z-20 flex items-center gap-4 border-b border-line bg-white/85 px-4 py-2 text-xs backdrop-blur lg:px-8">
        <button id="sb-toggle" type="button" class="border border-line px-2 py-1 lg:hidden" aria-label="Menu">&#9776;</button>
        <div class="ml-auto flex items-center gap-1" title="Language / Bahasa">
            <a href="{{ route('lang.switch', 'en') }}" class="px-1 {{ app()->getLocale() === 'en' ? 'font-semibold underline' : 'text-muted' }}">EN</a>
            <span class="text-muted">|</span>
            <a href="{{ route('lang.switch', 'id') }}" class="px-1 {{ app()->getLocale() === 'id' ? 'font-semibold underline' : 'text-muted' }}">ID</a>
        </div>
        @php $unread = auth()->user()->appNotifications()->whereNull('read_at')->count(); @endphp
        @if($unread)<a href="{{ route('dashboard') }}" title="{{ __('Unread notifications') }}" class="rounded bg-alarm px-1.5 py-0.5 text-[11px] text-white">{{ $unread }}</a>@endif
        <div class="text-right leading-tight">
            <div id="clock-utc" class="tabular-nums">--</div>
            <div id="clock-local" class="tabular-nums text-muted">--</div>
        </div>
    </header>
    @endauth

    <main class="px-4 py-6 lg:px-8">
        @if(session('ok'))
            <div class="mb-4 border-l-4 border-ok bg-white px-4 py-2 text-sm">{{ session('ok') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-4 border-l-4 border-alarm bg-white px-4 py-2 text-sm text-alarm">
                @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="px-4 pb-8 text-xs text-muted lg:px-8">
        {!! __('Map data &copy; OpenStreetMap contributors. Satellite imagery &copy; Esri. Weather by Open-Meteo. Exchange rates by Exchange Rate API. Geocoding by Nominatim (OpenStreetMap). Charts by Chart.js. Ports are real; carriers, shipments and vessel positions are simulated demo data.') !!}
    </footer>
</div>
@auth
</div>
@endauth

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@include('partials.i18n')
<script src="{{ asset('js/cargotrace.js') }}"></script>
<script>
    (function () {
        var sb = document.getElementById('sidebar'), ov = document.getElementById('sb-overlay'), tg = document.getElementById('sb-toggle');
        if (!sb || !tg) return;
        function toggle() { sb.classList.toggle('-translate-x-full'); ov.classList.toggle('hidden'); }
        tg.addEventListener('click', toggle);
        ov.addEventListener('click', toggle);
    })();
</script>
@stack('scripts')
</body>
</html>
