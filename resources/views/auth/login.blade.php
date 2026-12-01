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
        <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>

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
</body>
</html>
