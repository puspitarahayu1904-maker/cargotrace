@extends('layouts.app')
@section('title', __('New shipment'))
@section('content')
<h1 class="mb-4 font-display text-3xl">{{ __('New shipment') }}</h1>
<form method="post" action="{{ route('shipments.store') }}" class="grid max-w-3xl gap-4 bg-white p-6 text-sm md:grid-cols-2">
    @csrf
    <label>{{ __('Customer') }}
        <select name="customer_id" required class="mt-1 w-full border border-line px-2 py-2">
            @foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </label>
    <label>{{ __('Carrier') }}
        <select name="carrier_id" required class="mt-1 w-full border border-line px-2 py-2">
            @foreach($carriers as $c)<option value="{{ $c->id }}" @selected(old('carrier_id') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </label>
    <label>{{ __('Origin') }}
        <select name="origin_id" required class="mt-1 w-full border border-line px-2 py-2">
            @foreach($locations as $l)<option value="{{ $l->id }}" @selected(old('origin_id') == $l->id)>{{ $l->name }} ({{ $l->code }})</option>@endforeach
        </select>
    </label>
    <label>{{ __('Destination') }}
        <select name="destination_id" required class="mt-1 w-full border border-line px-2 py-2">
            @foreach($locations as $l)<option value="{{ $l->id }}" @selected(old('destination_id') == $l->id)>{{ $l->name }} ({{ $l->code }})</option>@endforeach
        </select>
    </label>
    <label>{{ __('Cargo type') }} <input name="cargo_type" value="{{ old('cargo_type') }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Item description') }} <input name="item_description" value="{{ old('item_description') }}" class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Weight (kg)') }} <input name="weight_kg" type="number" step="0.01" value="{{ old('weight_kg') }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Volume (cbm)') }} <input name="volume_cbm" type="number" step="0.01" value="{{ old('volume_cbm') }}" class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Expected departure') }} <input name="expected_departure_at" type="datetime-local" value="{{ old('expected_departure_at') }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Expected arrival') }} <input name="expected_arrival_at" type="datetime-local" value="{{ old('expected_arrival_at') }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <div class="md:col-span-2"><button class="bg-ink px-5 py-2 text-white hover:bg-sea">{{ __('Create shipment') }}</button></div>
</form>
@endsection
