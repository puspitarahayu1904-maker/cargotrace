@extends('layouts.app')
@section('title', __('Edit user'))
@section('content')
<h1 class="mb-4 font-display text-3xl">{{ __('Edit user') }}</h1>
<form method="post" action="{{ route('admin.users.update', $u) }}" class="grid max-w-2xl gap-4 bg-white p-6 text-sm md:grid-cols-2">
    @csrf @method('PUT')
    <label>{{ __('Name') }} <input name="name" value="{{ old('name', $u->name) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Email') }} <input name="email" type="email" value="{{ old('email', $u->email) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Role') }}
        <select name="role" class="mt-1 w-full border border-line px-2 py-2">@foreach($roles as $ro)<option value="{{ $ro }}" @selected(old('role', $u->role) === $ro)>{{ $ro }}</option>@endforeach</select>
    </label>
    <label>{{ __('Company') }} <input name="company" value="{{ old('company', $u->company) }}" class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('New password (leave blank to keep)') }} <input name="password" type="password" class="mt-1 w-full border border-line px-2 py-2"></label>
    <label class="flex items-center gap-2 pt-6"><input type="checkbox" name="active" value="1" @checked(old('active', $u->active))> {{ __('Active (can log in)') }}</label>
    <div class="md:col-span-2 flex gap-3"><button class="bg-ink px-5 py-2 text-white hover:bg-sea">{{ __('Save') }}</button><a href="{{ route('admin.users.index') }}" class="px-2 py-2 underline">{{ __('Cancel') }}</a></div>
</form>
@endsection
