@extends('layouts.app')
@section('title', __('Audit log'))
@section('content')
<h1 class="mb-4 font-display text-3xl">{{ __('Audit log') }}</h1>
<form method="get" class="mb-4 grid gap-3 bg-white p-4 text-sm md:grid-cols-6">
    <input name="action" value="{{ $f['action'] ?? '' }}" placeholder="{{ __('Action (e.g. shipment)') }}" class="border border-line px-2 py-1">
    <select name="entity_type" class="border border-line px-2 py-1"><option value="">{{ __('Any entity') }}</option>@foreach($entities as $e)<option @selected(($f['entity_type'] ?? '') === $e)>{{ $e }}</option>@endforeach</select>
    <select name="user_id" class="border border-line px-2 py-1"><option value="">{{ __('Any user') }}</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected(($f['user_id'] ?? '') == $u->id)>{{ $u->name }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ $f['from'] ?? '' }}" class="border border-line px-2 py-1">
    <input type="date" name="to" value="{{ $f['to'] ?? '' }}" class="border border-line px-2 py-1">
    <div class="flex gap-2"><button class="bg-sea px-4 py-1 text-white">{{ __('Filter') }}</button><a href="{{ route('admin.audit.index') }}" class="px-2 py-1 underline">{{ __('Reset') }}</a></div>
</form>
<div class="overflow-x-auto bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs text-muted"><tr><th class="p-3">{{ __('Time') }}</th><th class="p-3">{{ __('Actor') }}</th><th class="p-3">{{ __('Action') }}</th><th class="p-3">{{ __('Entity') }}</th><th class="p-3">{{ __('Details') }}</th></tr></thead>
        <tbody>
        @forelse($logs as $l)
            <tr class="border-b border-line align-top">
                <td class="p-3 tabular-nums">{{ $l->created_at->translatedFormat('d M Y H:i:s') }}</td>
                <td class="p-3">{{ $l->user?->name ?? __('system') }}</td>
                <td class="p-3"><div class="font-medium">{{ $p->action($l->action) }}</div><div class="text-xs text-muted">{{ $l->action }}</div></td>
                <td class="p-3">
                    @if($p->entityUrl($l))
                        <a class="text-sea underline" href="{{ $p->entityUrl($l) }}">{{ $p->entity($l) }}</a>
                    @else
                        {{ $p->entity($l) }}
                    @endif
                </td>
                <td class="p-3 text-xs">
                    @forelse($p->details($l->changes) as $label => $value)
                        <div><span class="text-muted">{{ $label }}:</span> {{ $value }}</div>
                    @empty
                        <span class="text-muted">-</span>
                    @endforelse
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-center text-muted">{{ __('No audit entries match.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
