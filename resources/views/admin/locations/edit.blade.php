@extends('layouts.app')
@section('title', __('Edit location'))
@section('content')
<h1 class="mb-4 font-display text-3xl">{{ __('Edit location') }}</h1>
<form method="post" action="{{ route('admin.locations.update', $l) }}" class="grid max-w-3xl gap-4 bg-white p-6 text-sm md:grid-cols-2">
    @csrf @method('PUT')
    <label>{{ __('Name') }} <input name="name" value="{{ old('name', $l->name) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Code') }} <input name="code" value="{{ old('code', $l->code) }}" maxlength="10" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Country') }} <input id="country" name="country" value="{{ old('country', $l->country) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Currency') }} <input name="currency" value="{{ old('currency', $l->currency ?? $l->currencyCode()) }}" maxlength="3" placeholder="EUR" class="mt-1 w-full border border-line px-2 py-2 uppercase"></label>
    <label>{{ __('Type') }} <select name="type" class="mt-1 w-full border border-line px-2 py-2">@foreach(['port','airport','warehouse'] as $t)<option @selected(old('type', $l->type) === $t)>{{ $t }}</option>@endforeach</select></label>
    <label>{{ __('Latitude') }} <input id="latitude" name="latitude" type="number" step="any" value="{{ old('latitude', $l->latitude) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Longitude') }} <input id="longitude" name="longitude" type="number" step="any" value="{{ old('longitude', $l->longitude) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    @include('admin.partials.geo')
    <div class="md:col-span-2 flex gap-3"><button class="bg-ink px-5 py-2 text-white hover:bg-sea">{{ __('Save') }}</button><a href="{{ route('admin.locations.index') }}" class="px-2 py-2 underline">{{ __('Cancel') }}</a></div>
</form>
@endsection
