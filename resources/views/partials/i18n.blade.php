{{-- Strings used by JavaScript (window.t). Translations live in lang/id.json --}}
@php
    $jsKeys = [
        'Real time',
        'Simulated time',
        'Status',
        'Position',
        'Time',
        'ETA',
        'Delay',
        'Last event',
        'Open shipment',
        'shipment(s) on the map',
        'Connection problem, retrying...',
        'Shipments',
        'wind',
        'Weather service unavailable.',
        'Type at least 3 characters.',
        'Searching...',
        'Pick a result:',
        'No results.',
        'Coordinates filled in.',
        'Geocoding service unavailable. Enter coordinates manually.',
        'No active shipments.',
        'Currency data unavailable.',
        'Sea freight',
        'Air freight',
        'Origin',
        'Destination',
        'Wind',
        'On time',
        'Sea',
        'Air',
        'Weather data unavailable.',
        'Street map',
        'Satellite',
        'Satellite + labels',
    ];
    $T = [];
    foreach ($jsKeys as $k) { $T[$k] = __($k); }
@endphp
<script>
    window.T = @json($T);
    window.t = (k) => window.T[k] || k;
    window.CT_MAP = { tomtomKey: @json(config('cargotrace.tomtom_key')) };
</script>
