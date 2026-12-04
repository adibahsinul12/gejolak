<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - HARPA</title>
    <script>try{if(localStorage.getItem('harpa_lite_mode')==='1'){document.documentElement.classList.add('harpa-lite');}}catch(e){}</script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body class="login-page">
    <form method="POST" action="{{ route('login') }}" class="card login">
        @csrf
        <div class="login-head">
            <button type="button" class="brand-mark login-brand-trigger" data-harpa-about title="Klik untuk mengenal HARPA" aria-label="Kenali aplikasi HARPA" aria-haspopup="dialog" aria-controls="harpa-about-modal">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 17l6-6 4 4 8-8"/>
                    <path d="M17 7h4v4"/>
                </svg>
            </button>
            <h1>HARPA</h1>
            <p>Sistem Deteksi Gejolak Harga Pangan</p>
            <span class="login-sub">Bidang Ketahanan Pangan &middot; Kota Singkawang</span>
        </div>

        @if(session('ok'))
            <div class="alert ok" role="status">{{ session('ok') }}</div>
        @endif
        @if($errors->any())
            <div class="alert err" role="alert">{{ $errors->first() }}</div>
        @endif

        <label for="username">Username</label>
        <input id="username" type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" required autofocus>

        <label for="password">Password</label>
        <div class="password-field">
            <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
            <button type="button" class="password-toggle" id="toggle-login-password" aria-label="Tampilkan kata sandi" aria-pressed="false" title="Tampilkan kata sandi">
                <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                    <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                    <line x1="1" y1="1" x2="23" y2="23"/>
                </svg>
            </button>
        </div>

        <button type="submit">Masuk ke HARPA</button>

        <div class="login-links">
            <a href="{{ route('password.request') }}">Lupa kata sandi? Ajukan reset ke Admin</a>
        </div>
    </form>
    <div class="ambient-bg no-print" aria-hidden="true">
        <span class="ambient-orb orb-1"></span>
        <span class="ambient-orb orb-2"></span>
        <span class="ambient-orb orb-3"></span>
    </div>
    @include('partials.about-harpa-modal')
    <script>
        (function () {
            var input = document.getElementById('password');
            var btn = document.getElementById('toggle-login-password');
            if (!input || !btn) return;
            var iconEye = btn.querySelector('.icon-eye');
            var iconEyeOff = btn.querySelector('.icon-eye-off');

            btn.addEventListener('click', function () {
                var tampil = input.type === 'password';
                input.type = tampil ? 'text' : 'password';
                btn.setAttribute('aria-pressed', tampil ? 'true' : 'false');
                var label = tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
                btn.setAttribute('aria-label', label);
                btn.setAttribute('title', label);
                if (iconEye) iconEye.hidden = tampil;
                if (iconEyeOff) iconEyeOff.hidden = !tampil;
                input.focus();
            });
        })();
    </script>
</body>
</html>
