@extends('layouts.auth')
@section('title', __('Log in'))

@section('card')
        <h1 class="display">{{ __('Sign in to your account') }}</h1>

        @if($errors->any())
            <div class="errors" role="alert">
                @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
            </div>
        @endif

        <form method="post" action="/login" id="login-form">
            @csrf
            <label class="f" for="email">{{ __('Email') }}
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
            </label>
            <label class="f" for="password">{{ __('Password') }}
                <div class="pw">
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
                    <button type="button" id="toggle-pw" class="toggle" data-show="{{ __('Show') }}" data-hide="{{ __('Hide') }}">{{ __('Show') }}</button>
                </div>
            </label>
            <label class="remember"><input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}</label>
            <button class="btn" id="submit-btn">{{ __('Log in') }}</button>
        </form>

        <div class="demo">
            <h3>{{ __('Demo accounts') }}</h3>
            <div class="chips">
                @foreach([['Admin', 'admin@cargotrace.test'], ['Operator', 'operator@cargotrace.test'], ['Customer', 'customer1@cargotrace.test']] as [$role, $mail])
                    <button type="button" data-email="{{ $mail }}" class="chip demo-chip">{{ __($role) }}</button>
                @endforeach
            </div>
            <p class="hint">{{ __('Click an account to fill in the form. Password: :password', ['password' => 'password']) }}</p>
        </div>

        <p class="alt">{{ __("Don't have an account yet?") }} <a href="{{ route('register') }}">{{ __('Create account') }}</a></p>
@endsection

@push('scripts')
<script>
    var chips = document.querySelectorAll('.demo-chip');
    chips.forEach(function (b) {
        b.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('active'); });
            b.classList.add('active');
            document.getElementById('email').value = b.dataset.email;
            document.getElementById('password').value = 'password';
            document.getElementById('password').focus();
        });
    });

    var pw = document.getElementById('password'), tg = document.getElementById('toggle-pw');
    tg.addEventListener('click', function () {
        var hidden = pw.type === 'password';
        pw.type = hidden ? 'text' : 'password';
        tg.textContent = hidden ? tg.dataset.hide : tg.dataset.show;
    });

    document.getElementById('login-form').addEventListener('submit', function () {
        document.getElementById('submit-btn').classList.add('loading');
    });

</script>
@endpush
