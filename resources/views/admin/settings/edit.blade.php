@extends('layouts.app')
@section('title', __('Settings'))
@section('content')
<h1 class="mb-1 font-display text-3xl">{{ __('Settings') }}</h1>
<p class="mb-4 text-sm text-muted">{{ __('Delay thresholds drive the LOW / MEDIUM / HIGH labels everywhere (dashboard, shipment pages, API, alerts).') }}</p>
<form method="post" action="{{ route('admin.settings.update') }}" class="grid max-w-2xl gap-4 bg-white p-6 text-sm md:grid-cols-3">
    @csrf @method('PUT')
    <label>{{ __('LOW up to (hours)') }}<input name="low_max" type="number" min="1" value="{{ old('low_max', $t['low_max']) }}" class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('MEDIUM up to (hours)') }}<input name="medium_max" type="number" min="2" value="{{ old('medium_max', $t['medium_max']) }}" class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Alert at delay of (hours)') }}<input name="alert_hours" type="number" min="1" value="{{ old('alert_hours', $t['alert_hours']) }}" class="mt-1 w-full border border-line px-2 py-2"></label>
    <p class="md:col-span-3 text-xs text-muted">{!! __('Rule: delay 0 &lt; d &le; LOW = LOW; LOW &lt; d &le; MEDIUM = MEDIUM; above = HIGH. Defaults from .env:') !!} {{ $defaults['low_max'] }} / {{ $defaults['medium_max'] }} / {{ $defaults['alert_hours'] }}.</p>
    <div class="md:col-span-3"><button class="bg-ink px-5 py-2 text-white hover:bg-sea">{{ __('Save settings') }}</button></div>
</form>
@endsection
