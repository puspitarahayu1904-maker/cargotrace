<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="color-scheme" content="dark">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Log in') }} - CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Sans+Condensed:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #06191c;
            --teal: #2dd4bf;
            --amber: #f2b84b;
            --text: #eaf6f5;
            --muted: rgba(234,246,245,.62);
            --glass: rgba(7,28,32,.62);
            --edge: rgba(255,255,255,.16);
            --alarm: #fca5a5;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; background: var(--bg); }
        body { font-family: 'IBM Plex Sans', system-ui, sans-serif; color: var(--text); -webkit-font-smoothing: antialiased; }
        .display { font-family: 'IBM Plex Sans Condensed', 'IBM Plex Sans', sans-serif; font-weight: 600; letter-spacing: -.01em; }
        a { color: inherit; }

        /* ================= FULL-SCREEN SCENE ================= */
        .scene { position: fixed; inset: 0; overflow: hidden; background: var(--bg); }
        .blob { position: absolute; border-radius: 50%; filter: blur(90px); opacity: .55; will-change: transform; }
        .blob.b1 { width: 55vw; height: 55vw; left: -12vw; top: -18vw; background: #0f766e; animation: drift1 22s ease-in-out infinite alternate; }
        .blob.b2 { width: 45vw; height: 45vw; right: -10vw; bottom: -16vw; background: #9a3412; opacity: .38; animation: drift2 26s ease-in-out infinite alternate; }
        .blob.b3 { width: 30vw; height: 30vw; left: 38vw; top: 30vh; background: #0e7490; opacity: .3; animation: drift3 30s ease-in-out infinite alternate; }
        @keyframes drift1 { to { transform: translate(18vw, 14vh) scale(1.15); } }
        @keyframes drift2 { to { transform: translate(-16vw, -12vh) scale(1.2); } }
        @keyframes drift3 { to { transform: translate(-14vw, 10vh) scale(.85); } }

        #map { position: absolute; inset: 0; width: 100%; height: 100%; transition: transform .6s cubic-bezier(.2,.7,.2,1); }
        .scene::after { /* readability scrim */
            content: ''; position: absolute; inset: 0; pointer-events: none;
            background:
                linear-gradient(90deg, rgba(6,25,28,.78) 0%, rgba(6,25,28,.25) 55%, rgba(6,25,28,.55) 100%),
                radial-gradient(ellipse at 50% 50%, transparent 55%, rgba(0,0,0,.45) 100%);
        }

        .land { fill: url(#dots); stroke: rgba(94,234,212,.22); stroke-width: 1.2; }
        .grid line { stroke: rgba(255,255,255,.05); stroke-width: 1; }
        .route { fill: none; stroke-linecap: round; stroke-width: 2; }
        .route.air { stroke: rgba(255,255,255,.55); stroke-dasharray: 3 10; animation: flow 1.5s linear infinite; }
        .route.sea { stroke: rgba(94,234,212,.6); stroke-dasharray: 10 9; animation: flow 2.6s linear infinite; }
        @keyframes flow { to { stroke-dashoffset: -26; } }
        .port { fill: #fff; }
        .port.home { fill: var(--amber); }
        .pulse { fill: none; stroke: var(--amber); stroke-width: 2; transform-box: fill-box; transform-origin: center; animation: pulse 3s ease-out infinite; }
        .pulse.d2 { animation-delay: 1s; } .pulse.d3 { animation-delay: 2s; }
        @keyframes pulse { from { transform: scale(.4); opacity: .95; } to { transform: scale(4); opacity: 0; } }
        .plane { fill: #fff; filter: drop-shadow(0 0 6px rgba(255,255,255,.6)); }
        .ship  { fill: #5eead4; filter: drop-shadow(0 0 6px rgba(45,212,191,.7)); }
        .ship .box { fill: #0b2b2f; opacity: .55; }
        .label { fill: rgba(255,255,255,.75); font-size: 15px; font-family: 'IBM Plex Sans', sans-serif; }

        /* ================= UI LAYER ================= */
        .ui { position: relative; z-index: 1; min-height: 100vh; display: grid; grid-template-columns: 1fr; gap: 2rem; padding: 1.5rem; align-items: center; }
        @media (min-width: 1024px) { .ui { grid-template-columns: 1fr minmax(380px, 450px); padding: 3rem 4rem; gap: 4rem; } }

        .intro { display: flex; flex-direction: column; justify-content: space-between; gap: 2rem; }
        @media (min-width: 1024px) { .intro { height: calc(100vh - 6rem); } }
        .intro h2 { margin: 0; font-size: clamp(2.2rem, 4vw, 3.2rem); line-height: 1; text-shadow: 0 2px 20px rgba(0,0,0,.4); }
        .intro .tag { margin: .8rem 0 0; max-width: 26rem; font-size: 1.1rem; line-height: 1.5; color: rgba(255,255,255,.85); text-shadow: 0 1px 12px rgba(0,0,0,.5); }

        .bottom { display: none; }
        @media (min-width: 1024px) { .bottom { display: block; } }
        .status { display: inline-flex; align-items: center; gap: .75rem; max-width: 30rem; padding: .65rem 1rem; font-size: .85rem; background: var(--glass); border: 1px solid var(--edge); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
        .status .dot { width: .55rem; height: .55rem; border-radius: 50%; background: #4ade80; flex: none; animation: blink 1.8s ease-in-out infinite; }
        @keyframes blink { 50% { opacity: .3; } }
        .status .txt { transition: opacity .35s ease, transform .35s ease; }
        .status .txt.out { opacity: 0; transform: translateY(4px); }
        .features { list-style: none; margin: 1.5rem 0 0; padding: 0; display: grid; gap: .55rem; font-size: .95rem; color: rgba(255,255,255,.9); }
        .features li { display: flex; gap: .75rem; align-items: baseline; }
        .features li::before { content: ''; width: .5rem; height: .5rem; border-radius: 50%; background: var(--amber); flex: none; transform: translateY(-1px); }
        .note { margin: 1.25rem 0 0; font-size: .75rem; color: var(--muted); }

        /* glass card */
        .card { width: 100%; max-width: 28rem; margin: 0 auto; padding: 1.75rem; background: var(--glass); border: 1px solid var(--edge); backdrop-filter: blur(18px) saturate(1.2); -webkit-backdrop-filter: blur(18px) saturate(1.2); box-shadow: 0 30px 80px rgba(0,0,0,.45); }
        @media (min-width: 640px) { .card { padding: 2.25rem; } }
        .lang { display: flex; justify-content: flex-end; gap: .5rem; font-size: .8rem; color: var(--muted); margin-bottom: 1.25rem; }
        .lang a { text-decoration: none; } .lang a:hover { text-decoration: underline; }
        .lang .on { color: #fff; font-weight: 600; text-decoration: underline; }
        h1 { margin: 0; font-size: 1.9rem; line-height: 1.15; }

        .errors { margin-top: 1.1rem; padding: .7rem 1rem; font-size: .875rem; color: var(--alarm); background: rgba(185,28,28,.18); border-left: 4px solid #ef4444; }

       <form method="POST" action="{{ route('register') }}">
    @csrf

    <label for="name">{{ __('Nama') }}</label>
    <input id="name" type="text" name="name" value="{{ old('name') }}" required>
    @error('name') <small class="error">{{ $message }}</small> @enderror

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required>
    @error('email') <small class="error">{{ $message }}</small> @enderror

    <label for="company">{{ __('Perusahaan (opsional)') }}</label>
    <input id="company" type="text" name="company" value="{{ old('company') }}">

    <label for="password">Password</label>
    <input id="password" type="password" name="password" required>
    @error('password') <small class="error">{{ $message }}</small> @enderror

    <label for="password_confirmation">{{ __('Konfirmasi password') }}</label>
    <input id="password_confirmation" type="password" name="password_confirmation" required>

    <button type="submit">{{ __('Daftar') }}</button>

    <p>
        {{ __('Sudah punya akun?') }}
        <a href="{{ route('login') }}">{{ __('Masuk') }}</a>
    </p>
</form>
round-color 9999s ease-in-out 0s;
        }
        .pw { position: relative; }
        .pw .input { padding-right: 4.5rem; }
        .toggle { position: absolute; top: .35rem; bottom: 0; right: 0; padding: 0 .9rem; font: inherit; font-size: .8rem; color: var(--muted); background: none; border: 0; cursor: pointer; }
        .toggle:hover { color: #fff; }
        .remember { display: flex; align-items: center; gap: .5rem; font-size: .875rem; color: var(--muted); cursor: pointer; }
        .remember input { accent-color: var(--teal); width: 1rem; height: 1rem; }

        .btn { position: relative; width: 100%; padding: .85rem 1rem; font: inherit; font-weight: 600; color: #1a1204; background: var(--amber); border: 0; cursor: pointer; overflow: hidden; transition: filter .15s, transform .1s; }
        .btn::before { content: ''; position: absolute; top: 0; bottom: 0; left: -60%; width: 40%; background: linear-gradient(100deg, transparent, rgba(255,255,255,.55), transparent); transform: skewX(-20deg); animation: sheen 4.5s ease-in-out infinite; }
        @keyframes sheen { 0%, 60% { left: -60%; } 100% { left: 130%; } }
        .btn:hover { filter: brightness(1.08); }
        .btn:active { transform: translateY(1px); }
        .btn:focus-visible, .chip:focus-visible, .toggle:focus-visible { outline: 3px solid rgba(45,212,191,.6); outline-offset: 2px; }
        .btn.loading { pointer-events: none; filter: brightness(.9); }
        .btn.loading::after { content: ''; position: absolute; right: 1rem; top: 50%; width: 1rem; height: 1rem; margin-top: -.5rem; border: 2px solid rgba(26,18,4,.3); border-top-color: #1a1204; border-radius: 50%; animation: spin .7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .demo { margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px solid var(--edge); }
        .demo h3 { margin: 0 0 .6rem; font-size: .85rem; font-weight: 600; color: var(--muted); }
        .chips { display: flex; flex-wrap: wrap; gap: .5rem; }
        .chip { padding: .45rem .9rem; font: inherit; font-size: .875rem; color: var(--text); background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.22); cursor: pointer; transition: border-color .15s, color .15s, background .15s; }
        .chip:hover { border-color: var(--teal); color: var(--teal); }
        .chip.active { background: var(--teal); border-color: var(--teal); color: #052024; }
        .hint { margin: .6rem 0 0; font-size: .8rem; color: var(--muted); }

        @media (prefers-reduced-motion: reduce) {
            .blob, .route, .pulse, .btn::before, .status .dot { animation: none; }
            #map, .status .txt { transition: none; }
        }
    </style>
</head>
<body>

{{-- ============ full-screen animated background ============ --}}
<div class="scene" aria-hidden="true">
    <div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div>

    <svg id="map" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMid slice" fill="none">
        <defs>
            <pattern id="dots" width="11" height="11" patternUnits="userSpaceOnUse">
                <circle cx="5.5" cy="5.5" r="1.7" fill="#5eead4" fill-opacity=".6"/>
            </pattern>
            <linearGradient id="scan" x1="0" x2="1">
                <stop offset="0" stop-color="#5eead4" stop-opacity="0"/>
                <stop offset=".5" stop-color="#5eead4" stop-opacity=".16"/>
                <stop offset="1" stop-color="#5eead4" stop-opacity="0"/>
            </linearGradient>

            <g id="plane"><g transform="rotate(90) scale(1.5) translate(-12 -12)"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></g></g>
            <g id="ship">
                <path d="M-18 -6 L8 -6 L19 0 L8 6 L-18 6 Z"/>
                <rect class="box" x="-14" y="-4" width="7" height="8"/><rect class="box" x="-5" y="-4" width="7" height="8"/>
            </g>
        </defs>

        {{-- latitude / longitude grid --}}
        <g class="grid">
            @for($x = 0; $x <= 1600; $x += 100)<line x1="{{ $x }}" y1="0" x2="{{ $x }}" y2="900"/>@endfor
            @for($y = 0; $y <= 900; $y += 100)<line x1="0" y1="{{ $y }}" x2="1600" y2="{{ $y }}"/>@endfor
        </g>

        {{-- stylised continents --}}
        <g>
            <path class="land" d="M120 150 L330 110 L450 160 L420 260 L350 330 L300 400 L240 340 L170 260 Z"/>
            <path class="land" d="M340 450 L430 440 L470 540 L420 700 L370 780 L350 620 Z"/>
            <path class="land" d="M760 150 L880 130 L930 200 L860 260 L780 240 Z"/>
            <path class="land" d="M780 290 L900 290 L960 400 L920 560 L850 640 L800 520 L760 380 Z"/>
            <path class="land" d="M930 140 L1300 120 L1450 220 L1380 360 L1230 400 L1120 330 L1040 280 L940 240 Z"/>
            <path class="land" d="M1180 430 L1400 450 L1450 500 L1300 520 L1200 490 Z"/>
            <path class="land" d="M1330 580 L1500 570 L1540 680 L1400 720 Z"/>
        </g>

        {{-- radar scan band --}}
        <rect x="-300" y="0" width="300" height="900" fill="url(#scan)">
            <animateTransform attributeName="transform" type="translate" from="0 0" to="2000 0" dur="12s" repeatCount="indefinite"/>
        </rect>

        {{-- routes --}}
        <path id="air1" class="route air" d="M1215 445 C 1120 160 940 90 800 195"/>
        <path id="air2" class="route air" d="M800 195 C 640 40 380 70 250 220"/>
        <path id="air3" class="route air" d="M250 220 C 620 520 1020 600 1290 470"/>
        <path id="air4" class="route air" d="M1385 330 C 1300 120 1000 40 800 195"/>
        <path id="sea1" class="route sea" d="M1215 445 C 1080 560 930 520 850 300 C 830 250 810 225 800 195"/>
        <path id="sea2" class="route sea" d="M1290 470 C 1150 700 700 740 430 560"/>
        <path id="sea3" class="route sea" d="M1215 445 C 1330 480 1410 430 1385 330"/>
        <path id="sea4" class="route sea" d="M250 220 C 330 330 390 420 430 560"/>

        {{-- ports --}}
        <g>
            <circle class="pulse" cx="1215" cy="445" r="8"/><circle class="pulse d2" cx="1215" cy="445" r="8"/><circle class="pulse d3" cx="1215" cy="445" r="8"/>
            <circle class="port home" cx="1215" cy="445" r="7"/>
            <text class="label" x="1188" y="478" text-anchor="end">Lhokseumawe</text>

            <circle class="pulse d2" cx="800" cy="195" r="7"/><circle class="port" cx="800" cy="195" r="5"/>
            <circle class="pulse d3" cx="250" cy="220" r="7"/><circle class="port" cx="250" cy="220" r="5"/>
            <circle class="pulse" cx="1290" cy="470" r="7"/><circle class="port" cx="1290" cy="470" r="5"/>
            <circle class="pulse d2" cx="1385" cy="330" r="7"/><circle class="port" cx="1385" cy="330" r="5"/>
            <circle class="pulse d3" cx="430" cy="560" r="7"/><circle class="port" cx="430" cy="560" r="5"/>
        </g>

        {{-- aircraft --}}
        <g class="plane"><use href="#plane"/><animateMotion dur="12s" begin="-2s" repeatCount="indefinite" rotate="auto"><mpath href="#air1"/></animateMotion></g>
        <g class="plane"><use href="#plane"/><animateMotion dur="15s" begin="-9s" repeatCount="indefinite" rotate="auto"><mpath href="#air2"/></animateMotion></g>
        <g class="plane"><use href="#plane"/><animateMotion dur="18s" begin="-5s" repeatCount="indefinite" rotate="auto"><mpath href="#air3"/></animateMotion></g>
        <g class="plane"><use href="#plane"/><animateMotion dur="14s" begin="-11s" repeatCount="indefinite" rotate="auto"><mpath href="#air4"/></animateMotion></g>
        <g class="plane"><use href="#plane"/><animateMotion dur="12s" begin="-8s" repeatCount="indefinite" rotate="auto"><mpath href="#air1"/></animateMotion></g>

        {{-- ships --}}
        <g class="ship"><use href="#ship"/><animateMotion dur="26s" begin="-4s" repeatCount="indefinite" rotate="auto"><mpath href="#sea1"/></animateMotion></g>
        <g class="ship"><use href="#ship"/><animateMotion dur="26s" begin="-17s" repeatCount="indefinite" rotate="auto"><mpath href="#sea1"/></animateMotion></g>
        <g class="ship"><use href="#ship"/><animateMotion dur="34s" begin="-12s" repeatCount="indefinite" rotate="auto"><mpath href="#sea2"/></animateMotion></g>
        <g class="ship"><use href="#ship"/><animateMotion dur="16s" begin="-3s" repeatCount="indefinite" rotate="auto"><mpath href="#sea3"/></animateMotion></g>
        <g class="ship"><use href="#ship"/><animateMotion dur="20s" begin="-14s" repeatCount="indefinite" rotate="auto"><mpath href="#sea4"/></animateMotion></g>
    </svg>
</div>

{{-- ============ UI ============ --}}
<div class="ui">

    <section class="intro">
        <div>
            <h2 class="display">CargoTrace</h2>
            <p class="tag">{{ __('Track sea and air shipments on one live world map.') }}</p>
        </div>

        <div class="bottom">
            <div class="status" role="status" aria-live="polite"><span class="dot"></span><span class="txt" id="status-txt"></span></div>
            <ul class="features">
                @foreach(['Live map with ships and aircraft', 'ETA and delay detection', 'Weather at every port and airport', 'Exceptions, alerts and audit log'] as $f)
                    <li>{{ __($f) }}</li>
                @endforeach
            </ul>
            <p class="note">{{ __('Demo data: ports and airports are real; carriers, shipments and positions are simulated.') }}</p>
        </div>
    </section>

    <main class="card">
        <div class="lang">
            <a href="{{ route('lang.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'on' : '' }}">English</a>
            <span>|</span>
            <a href="{{ route('lang.switch', 'id') }}" class="{{ app()->getLocale() === 'id' ? 'on' : '' }}">Indonesia</a>
        </div>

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
    </main>
</div>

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

    // live status ticker (simulated shipments)
    var items = [
        '<b>MV Nusantara</b> · Lhokseumawe → Rotterdam · ETA 18 d',
        '<b>CT-AIR 204</b> · Jakarta → Singapore · on time',
        '<b>MV Selat Malaka</b> · Port Klang → Lhokseumawe · ETA 2 d',
        '<b>CT-AIR 318</b> · Medan → Dubai · delayed 40 min'
    ];
    var el = document.getElementById('status-txt'), i = 0;
    el.innerHTML = items[0];
    setInterval(function () {
        el.classList.add('out');
        setTimeout(function () { i = (i + 1) % items.length; el.innerHTML = items[i]; el.classList.remove('out'); }, 350);
    }, 4000);

    // motion: parallax follows the mouse; paused for reduced-motion users
    var map = document.getElementById('map');
    if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) {
        if (map.pauseAnimations) map.pauseAnimations();
    } else {
        map.style.transform = 'scale(1.05)';
        window.addEventListener('mousemove', function (e) {
            var dx = (e.clientX / window.innerWidth - .5) * -24;
            var dy = (e.clientY / window.innerHeight - .5) * -16;
            map.style.transform = 'scale(1.05) translate(' + dx + 'px,' + dy + 'px)';
        });
    }
</script>
</body>
</html>
