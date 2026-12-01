@extends('layouts.auth')
@section('title', __('Create account'))

@section('card')
        <h1 class="display">{{ __('Create your account') }}</h1>
        <p class="sub">{{ __('Register to follow your shipments, ETA and delivery reports in one place.') }}</p>

        @if($errors->any())
            <div class="errors" role="alert">
                @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
            </div>
        @endif

        <form method="post" action="{{ route('register') }}" id="register-form">
            @csrf
            <label class="f" for="name">{{ __('Full name') }}
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus maxlength="100" autocomplete="name"
                       class="input {{ $errors->has('name') ? 'invalid' : '' }}">
            </label>
            <label class="f" for="email">{{ __('Email') }}
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="150" autocomplete="username"
                       class="input {{ $errors->has('email') ? 'invalid' : '' }}">
            </label>
            <label class="f" for="company">{{ __('Company') }} <span class="opt">({{ __('optional') }})</span>
                <input id="company" name="company" type="text" value="{{ old('company') }}" maxlength="150" autocomplete="organization" class="input">
            </label>
            <label class="f" for="password">{{ __('Password') }}
                <div class="pw">
                    <input id="password" name="password" type="password" required minlength="8" maxlength="100" autocomplete="new-password"
                           class="input {{ $errors->has('password') ? 'invalid' : '' }}">
                    <button type="button" id="toggle-pw" class="toggle" data-show="{{ __('Show') }}" data-hide="{{ __('Hide') }}">{{ __('Show') }}</button>
                </div>
            </label>
            <label class="f" for="password_confirmation">{{ __('Confirm password') }}
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="100" autocomplete="new-password" class="input">
            </label>
            <button class="btn" id="submit-btn">{{ __('Create account') }}</button>
        </form>

        <p class="perks">{{ __('New accounts are created as Customer: you can only see your own shipments.') }}</p>
        <p class="alt">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
@endsection

@push('scripts')
<script>
    var pw = document.getElementById('password'), pc = document.getElementById('password_confirmation'), tg = document.getElementById('toggle-pw');
    tg.addEventListener('click', function () {
        var hidden = pw.type === 'password';
        pw.type = pc.type = hidden ? 'text' : 'password';
        tg.textContent = hidden ? tg.dataset.hide : tg.dataset.show;
    });
    pc.addEventListener('input', function () {
        pc.classList.toggle('invalid', pc.value !== '' && pc.value !== pw.value);
    });
    document.getElementById('register-form').addEventListener('submit', function () {
        document.getElementById('submit-btn').classList.add('loading');
    });
</script>
@endpush
