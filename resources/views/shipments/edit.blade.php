@extends('layouts.app')
@section('title', __('Edit') . ' ' . $s->shipment_number)
@section('content')
@php $locked = ! in_array($s->status, ['CREATED', 'BOOKED'], true); @endphp
<h1 class="mb-1 font-display text-3xl">{{ __('Edit') }} {{ $s->shipment_number }}</h1>
@if($locked)<p class="mb-4 text-sm text-muted">{{ __('Status is :status: route and carrier are locked (can only change while CREATED or BOOKED).', ['status' => $s->status]) }}</p>@endif
<form method="post" action="{{ route('shipments.update', $s) }}" class="grid max-w-3xl gap-4 bg-white p-6 text-sm md:grid-cols-2">
    @csrf @method('PUT')
    <label>{{ __('Customer') }} <select name="customer_id" class="mt-1 w-full border border-line px-2 py-2">@foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $s->customer_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
    <label>{{ __('Carrier') }}
        @if($locked)<input type="hidden" name="carrier_id" value="{{ $s->carrier_id }}">@endif
        <select name="carrier_id" @disabled($locked) class="mt-1 w-full border border-line px-2 py-2">@foreach($carriers as $c)<option value="{{ $c->id }}" @selected(old('carrier_id', $s->carrier_id) == $c->id)>{{ $c->name }}</option>@endforeach</select>
    </label>
    <label>{{ __('Origin') }}
        @if($locked)<input type="hidden" name="origin_id" value="{{ $s->origin_id }}">@endif
        <select name="origin_id" @disabled($locked) class="mt-1 w-full border border-line px-2 py-2">@foreach($locations as $l)<option value="{{ $l->id }}" @selected(old('origin_id', $s->origin_id) == $l->id)>{{ $l->name }}</option>@endforeach</select>
    </label>
    <label>{{ __('Destination') }}
        @if($locked)<input type="hidden" name="destination_id" value="{{ $s->destination_id }}">@endif
        <select name="destination_id" @disabled($locked) class="mt-1 w-full border border-line px-2 py-2">@foreach($locations as $l)<option value="{{ $l->id }}" @selected(old('destination_id', $s->destination_id) == $l->id)>{{ $l->name }}</option>@endforeach</select>
    </label>
    <label>{{ __('Cargo type') }} <input name="cargo_type" value="{{ old('cargo_type', $s->cargo_type) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Weight (kg)') }} <input name="weight_kg" type="number" step="0.01" value="{{ old('weight_kg', $s->weight_kg) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Volume (cbm)') }} <input name="volume_cbm" type="number" step="0.01" value="{{ old('volume_cbm', $s->volume_cbm) }}" class="mt-1 w-full border border-line px-2 py-2"></label>
    <div></div>
    <label>{{ __('Expected departure') }} <input name="expected_departure_at" type="datetime-local" value="{{ old('expected_departure_at', $s->expected_departure_at->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Expected arrival') }} <input name="expected_arrival_at" type="datetime-local" value="{{ old('expected_arrival_at', $s->expected_arrival_at->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <div class="md:col-span-2 flex gap-3"><button class="bg-ink px-5 py-2 text-white hover:bg-sea">{{ __('Save changes') }}</button><a href="{{ route('shipments.show', $s) }}" class="px-2 py-2 underline">{{ __('Cancel') }}</a></div>
</form>
@endsection
