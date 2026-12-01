@extends('layouts.app')
@section('title', __('Edit carrier'))
@section('content')
<h1 class="mb-4 font-display text-3xl">{{ __('Edit carrier') }}</h1>
<form method="post" action="{{ route('admin.carriers.update', $c) }}" class="grid max-w-2xl gap-4 bg-white p-6 text-sm md:grid-cols-2">
    @csrf @method('PUT')
    <label>{{ __('Name') }} <input name="name" value="{{ old('name', $c->name) }}" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Code') }} <input name="code" value="{{ old('code', $c->code) }}" maxlength="10" required class="mt-1 w-full border border-line px-2 py-2"></label>
    <label>{{ __('Mode') }} <select name="mode" class="mt-1 w-full border border-line px-2 py-2">@foreach(['sea','air','road','rail'] as $m)<option @selected(old('mode', $c->mode) === $m)>{{ $m }}</option>@endforeach</select></label>
    <label class="flex items-center gap-2 pt-6"><input type="checkbox" name="active" value="1" @checked(old('active', $c->active))> {{ __('Active') }}</label>
    <div class="md:col-span-2 flex gap-3"><button class="bg-ink px-5 py-2 text-white hover:bg-sea">{{ __('Save') }}</button><a href="{{ route('admin.carriers.index') }}" class="px-2 py-2 underline">{{ __('Cancel') }}</a></div>
</form>
@endsection
