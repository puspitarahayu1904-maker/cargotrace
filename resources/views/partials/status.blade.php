@php
    $c = match ($status) {
        'DELIVERED' => 'bg-ok text-white',
        'IN_TRANSIT' => 'bg-sea text-white',
        'CANCELLED' => 'bg-muted text-white',
        'PICKED_UP', 'BOOKED' => 'bg-white text-ink ring-1 ring-line',
        default => 'bg-line text-ink',
    };
@endphp
<span class="inline-block rounded-sm px-2 py-0.5 text-xs font-medium {{ $c }}">{{ str_replace('_', ' ', $status) }}</span>
