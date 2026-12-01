@extends('layouts.app')
@section('title', __('Carriers'))
@section('content')
<h1 class="mb-4 font-display text-3xl">{{ __('Carriers') }}</h1>
<form method="post" action="{{ route('admin.carriers.store') }}" class="mb-6 grid gap-3 bg-white p-4 text-sm md:grid-cols-4">
    @csrf
    <input name="name" value="{{ old('name') }}" placeholder="{{ __('Carrier name') }}" required class="border border-line px-2 py-1">
    <input name="code" value="{{ old('code') }}" placeholder="{{ __('Code (e.g. NOL)') }}" maxlength="10" required class="border border-line px-2 py-1">
    <select name="mode" class="border border-line px-2 py-1"><option>sea</option><option>air</option><option>road</option><option>rail</option></select>
    <button class="bg-ink px-3 py-1 text-white hover:bg-sea">{{ __('Add carrier') }}</button>
</form>
<div class="overflow-x-auto bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs text-muted"><tr><th class="p-3">{{ __('Name') }}</th><th class="p-3">{{ __('Code') }}</th><th class="p-3">{{ __('Mode') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3"></th></tr></thead>
        <tbody>
        @foreach($carriers as $c)
            <tr class="border-b border-line">
                <td class="p-3">{{ $c->name }}</td><td class="p-3">{{ $c->code }}</td><td class="p-3">{{ $c->mode }}</td>
                <td class="p-3">@if($c->active)<span class="text-ok">{{ __('Active') }}</span>@else<span class="text-muted">{{ __('Inactive') }}</span>@endif</td>
                <td class="p-3 text-right">
                    <a class="text-sea underline" href="{{ route('admin.carriers.edit', $c) }}">{{ __('Edit') }}</a>
                    <form method="post" action="{{ route('admin.carriers.destroy', $c) }}" class="ml-3 inline" onsubmit="return confirm('{{ __('Delete this carrier?') }}')">@csrf @method('DELETE')<button class="text-alarm underline">{{ __('Delete') }}</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $carriers->links() }}</div>
@endsection
