@extends('layouts.app')
@section('title', __('Locations'))
@section('content')
<h1 class="mb-4 font-display text-3xl">{{ __('Locations') }}</h1>
<form method="post" action="{{ route('admin.locations.store') }}" class="mb-6 grid gap-3 bg-white p-4 text-sm md:grid-cols-3">
    @csrf
    <input name="name" value="{{ old('name') }}" placeholder="{{ __('Name') }}" required class="border border-line px-2 py-1">
    <input name="code" value="{{ old('code') }}" placeholder="{{ __('UN/LOCODE (e.g. LKCMB)') }}" maxlength="10" required class="border border-line px-2 py-1">
    <input id="country" name="country" value="{{ old('country') }}" placeholder="{{ __('Country') }}" required class="border border-line px-2 py-1">
    <input name="currency" value="{{ old('currency') }}" placeholder="{{ __('Currency (ISO code, e.g. EUR)') }}" maxlength="3" class="border border-line px-2 py-1 uppercase">
    <select name="type" class="border border-line px-2 py-1"><option>port</option><option>airport</option><option>warehouse</option></select>
    <input id="latitude" name="latitude" type="number" step="any" value="{{ old('latitude') }}" placeholder="{{ __('Latitude') }}" required class="border border-line px-2 py-1">
    <input id="longitude" name="longitude" type="number" step="any" value="{{ old('longitude') }}" placeholder="{{ __('Longitude') }}" required class="border border-line px-2 py-1">
    @include('admin.partials.geo')
    <div class="md:col-span-3"><button class="bg-ink px-4 py-1 text-white hover:bg-sea">{{ __('Add location') }}</button></div>
</form>
<div class="overflow-x-auto bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs text-muted"><tr><th class="p-3">{{ __('Name') }}</th><th class="p-3">{{ __('Code') }}</th><th class="p-3">{{ __('Country') }}</th><th class="p-3">{{ __('Type') }}</th><th class="p-3">{{ __('Coordinates') }}</th><th class="p-3"></th></tr></thead>
        <tbody>
        @foreach($locations as $l)
            <tr class="border-b border-line">
                <td class="p-3">{{ $l->name }}</td><td class="p-3">{{ $l->code }}</td><td class="p-3">{{ $l->country }}@if($l->currencyCode()) <span class="text-xs text-muted">&middot; {{ $l->currencyCode() }}</span>@endif</td><td class="p-3">{{ $l->type }}</td>
                <td class="p-3 tabular-nums">{{ $l->latitude }}, {{ $l->longitude }}</td>
                <td class="p-3 text-right">
                    <a class="text-sea underline" href="{{ route('admin.locations.edit', $l) }}">{{ __('Edit') }}</a>
                    <form method="post" action="{{ route('admin.locations.destroy', $l) }}" class="ml-3 inline" onsubmit="return confirm('{{ __('Delete this location?') }}')">@csrf @method('DELETE')<button class="text-alarm underline">{{ __('Delete') }}</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $locations->links() }}</div>
@endsection
