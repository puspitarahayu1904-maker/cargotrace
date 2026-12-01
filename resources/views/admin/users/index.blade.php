@extends('layouts.app')
@section('title', __('Users'))
@section('content')
<h1 class="mb-4 font-display text-3xl">{{ __('Users') }}</h1>
<form method="post" action="{{ route('admin.users.store') }}" class="mb-6 grid gap-3 bg-white p-4 text-sm md:grid-cols-6">
    @csrf
    <input name="name" value="{{ old('name') }}" placeholder="{{ __('Name') }}" required class="border border-line px-2 py-1">
    <input name="email" type="email" value="{{ old('email') }}" placeholder="{{ __('Email') }}" required class="border border-line px-2 py-1">
    <input name="password" type="password" placeholder="{{ __('Password (min 8)') }}" required class="border border-line px-2 py-1">
    <select name="role" class="border border-line px-2 py-1">@foreach($roles as $ro)<option value="{{ $ro }}">{{ $ro }}</option>@endforeach</select>
    <input name="company" value="{{ old('company') }}" placeholder="{{ __('Company (optional)') }}" class="border border-line px-2 py-1">
    <button class="bg-ink px-3 py-1 text-white hover:bg-sea">{{ __('Add user') }}</button>
</form>
<div class="overflow-x-auto bg-white">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs text-muted"><tr><th class="p-3">{{ __('Name') }}</th><th class="p-3">{{ __('Email') }}</th><th class="p-3">{{ __('Role') }}</th><th class="p-3">{{ __('Company') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3"></th></tr></thead>
        <tbody>
        @foreach($users as $u)
            <tr class="border-b border-line">
                <td class="p-3">{{ $u->name }}</td><td class="p-3">{{ $u->email }}</td><td class="p-3">{{ $u->role }}</td><td class="p-3">{{ $u->company }}</td>
                <td class="p-3">@if($u->active)<span class="text-ok">{{ __('Active') }}</span>@else<span class="text-alarm">{{ __('Deactivated') }}</span>@endif</td>
                <td class="p-3 text-right"><a class="text-sea underline" href="{{ route('admin.users.edit', $u) }}">{{ __('Edit') }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
