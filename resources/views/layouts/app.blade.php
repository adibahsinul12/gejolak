<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'HARPA') - Deteksi Gejolak Harga Pangan</title>
    <script>try{if(localStorage.getItem('harpa_lite_mode')==='1'){document.documentElement.classList.add('harpa-lite');}}catch(e){}</script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
</head>
<body>
@php
    $user = auth()->user();
    $isDataActive = request()->routeIs('import.*', 'harga-manual.*', 'arsip.*', 'stok.*');
    $isAnalisisActive = request()->routeIs('grafik.*', 'peringatan.*', 'perbandingan.*', 'laporan.*');
    $isAdminActive = request()->routeIs('admin.*');
@endphp

<header class="topbar">
    <div class="topbar-inner">
        <button type="button" class="brand" data-harpa-about title="Klik untuk mengenal HARPA" aria-haspopup="dialog" aria-controls="harpa-about-modal">
            <span class="brand-mark" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 17l6-6 4 4 8-8"/>
                    <path d="M17 7h4v4"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>HARPA</strong>
                <small>Harga Pangan</small>
            </span>
        </button>

        <button type="button" class="nav-toggle" id="nav-toggle" data-open-drawer aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="harpa-side-drawer">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>

        <div class="nav-panel" id="nav-panel">
            <nav class="menu" aria-label="Navigasi utama">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    Dashboard
                </a>

                <div class="nav-group {{ $isDataActive ? 'is-active' : '' }}">
                    <button type="button" class="nav-trigger" aria-expanded="false">
                        <span>Data</span>
                        <svg class="chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div class="nav-dropdown">
                        @if(in_array($user->role, ['admin', 'enumerator']))
                            <a href="{{ route('import.create') }}" class="{{ request()->routeIs('import.create', 'import.preview') ? 'is-active' : '' }}">Impor Data</a>
                            <a href="{{ route('harga-manual.create') }}" class="{{ request()->routeIs('harga-manual.*') ? 'is-active' : '' }}">Input Harga Manual</a>
                        @endif
                        <a href="{{ route('import.index') }}" class="{{ request()->routeIs('import.index') ? 'is-active' : '' }}">Riwayat Impor</a>
                        <a href="{{ route('arsip.index', ['tampilan' => 'bulanan']) }}" class="{{ request()->routeIs('arsip.*') ? 'is-active' : '' }}">Arsip Data Harga</a>
                        <a href="{{ route('stok.index') }}" class="{{ request()->routeIs('stok.*') ? 'is-active' : '' }}">Stok Akhir Bulan</a>
                    </div>
                </div>

                <div class="nav-group {{ $isAnalisisActive ? 'is-active' : '' }}">
                    <button type="button" class="nav-trigger" aria-expanded="false">
                        <span>Analisis</span>
                        <svg class="chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div class="nav-dropdown">
                        <a href="{{ route('grafik.index') }}" class="{{ request()->routeIs('grafik.index') ? 'is-active' : '' }}">Grafik Harga</a>
                        <a href="{{ route('grafik.bulanan-banding') }}" class="{{ request()->routeIs('grafik.bulanan-banding') ? 'is-active' : '' }}">Banding Bulanan</a>
                        @if(in_array($user->role, ['admin', 'pimpinan']))
                            <a href="{{ route('grafik.selisih-telur') }}" class="{{ request()->routeIs('grafik.selisih-telur') ? 'is-active' : '' }}">Selisih Produsen-Konsumen</a>
                        @endif
                        <a href="{{ route('peringatan.index', ['tampilan' => 'bulanan']) }}" class="{{ request()->routeIs('peringatan.*') ? 'is-active' : '' }}">Peringatan</a>
                        <a href="{{ route('perbandingan.index') }}" class="{{ request()->routeIs('perbandingan.*') ? 'is-active' : '' }}">Perbandingan Metode</a>
                        <a href="{{ route('laporan.bulanan') }}" class="{{ request()->routeIs('laporan.*') ? 'is-active' : '' }}">Laporan Bulanan</a>
                    </div>
                </div>

                @if($user->isAdmin())
                    <div class="nav-group {{ $isAdminActive ? 'is-active' : '' }}">
                        <button type="button" class="nav-trigger" aria-expanded="false">
                            <span>Admin</span>
                            @if(($pendingResetCount ?? 0) > 0)
                                <span class="notif-badge" title="{{ $pendingResetCount }} permintaan reset sandi menunggu">{{ $pendingResetCount }}</span>
                            @endif
                            <svg class="chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </button>
                        <div class="nav-dropdown">
                            <a href="{{ route('admin.markets.index') }}" class="{{ request()->routeIs('admin.markets.*') ? 'is-active' : '' }}">Pasar</a>
                            <a href="{{ route('admin.commodities.index') }}" class="{{ request()->routeIs('admin.commodities.*') ? 'is-active' : '' }}">Komoditas</a>
                            <a href="{{ route('admin.reason-templates.index') }}" class="{{ request()->routeIs('admin.reason-templates.*') ? 'is-active' : '' }}">Template Alasan</a>
                            <a href="{{ route('admin.ambang.index') }}" class="{{ request()->routeIs('admin.ambang.*') ? 'is-active' : '' }}">Pengaturan Ambang</a>
                            <a href="{{ route('admin.acuan.index') }}" class="{{ request()->routeIs('admin.acuan.*') ? 'is-active' : '' }}">Harga Acuan</a>
                            <a href="{{ route('admin.log.index', ['tampilan' => 'bulanan']) }}" class="{{ request()->routeIs('admin.log.*') ? 'is-active' : '' }}">Log Aktivitas</a>
                            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                                Pengguna
                                @if(($pendingResetCount ?? 0) > 0)
                                    <span class="notif-badge" style="margin-left: 6px;">{{ $pendingResetCount }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                @endif
            </nav>

            <div class="userbox">
                @if($user->role === 'enumerator' && count($user->allowedJenis()) <= 1)
                    <span class="mode-terkunci" title="Mode dikunci sesuai jenis pasar enumerator">
                        Mode: {{ ucfirst($user->allowedJenis()[0] ?? session('jenis', 'konsumen')) }}
                    </span>
                @else
                    <form method="POST" action="{{ route('jenis.set') }}" class="mode-form">
                        @csrf
                        <select name="jenis" aria-label="Pilih mode harga" onchange="this.form.submit()">
                            <option value="produsen" @selected(session('jenis') === 'produsen')>Mode: Produsen</option>
                            <option value="konsumen" @selected(session('jenis', 'konsumen') === 'konsumen')>Mode: Konsumen</option>
                        </select>
                    </form>
                @endif

                <a href="{{ route('profil.show') }}" class="user-pill {{ request()->routeIs('profil.*') ? 'is-active' : '' }}" title="Profil & Ubah Kata Sandi">
                    <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    <span class="user-meta">
                        <span class="user-name">{{ $user->name }}</span>
                        <span class="user-role">{{ ucfirst($user->role) }}</span>
                    </span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-logout">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</header>

<button type="button" class="float-nav-btn no-print" id="harpa-float-nav-btn" data-open-drawer aria-label="Buka menu navigasi HARPA" aria-expanded="false" aria-controls="harpa-side-drawer" title="Buka Menu HARPA">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
        <line x1="4" y1="7" x2="20" y2="7"/>
        <line x1="4" y1="12" x2="20" y2="12"/>
        <line x1="4" y1="17" x2="15" y2="17"/>
    </svg>
</button>

<div id="harpa-side-drawer" class="side-drawer no-print" role="dialog" aria-modal="true" aria-label="Menu navigasi HARPA" hidden>
    <div class="side-drawer-backdrop" data-close-drawer></div>
    <aside class="side-drawer-panel">
        <div class="side-drawer-head">
            <button type="button" class="brand" data-harpa-about data-close-drawer title="Kenali HARPA">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 17l6-6 4 4 8-8"/>
                        <path d="M17 7h4v4"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong>HARPA</strong>
                    <small>Menu Navigasi</small>
                </span>
            </button>
            <button type="button" class="drawer-close-btn" data-close-drawer aria-label="Tutup menu">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div class="side-drawer-body">
            <a href="{{ route('profil.show') }}" class="drawer-profile {{ request()->routeIs('profil.*') ? 'is-active' : '' }}">
                <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                <span class="drawer-profile-meta">
                    <strong>{{ $user->name }}</strong>
                    <small>{{ ucfirst($user->role) }} &middot; Profil &amp; Sandi &rsaquo;</small>
                </span>
            </a>

            <div class="drawer-mode">
                @if($user->role === 'enumerator' && count($user->allowedJenis()) <= 1)
                    <span class="mode-terkunci" style="width: 100%; justify-content: center;">
                        Mode: {{ ucfirst($user->allowedJenis()[0] ?? session('jenis', 'konsumen')) }}
                    </span>
                @else
                    <form method="POST" action="{{ route('jenis.set') }}" class="mode-form" style="width: 100%;">
                        @csrf
                        <select name="jenis" aria-label="Pilih mode harga" onchange="this.form.submit()" style="width: 100%;">
                            <option value="produsen" @selected(session('jenis') === 'produsen')>Mode: Produsen</option>
                            <option value="konsumen" @selected(session('jenis', 'konsumen') === 'konsumen')>Mode: Konsumen</option>
                        </select>
                    </form>
                @endif
            </div>

            <nav class="drawer-nav" aria-label="Navigasi samping">
                <span class="drawer-section">Utama</span>
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}">Dashboard</a>

                <span class="drawer-section">Data</span>
                @if(in_array($user->role, ['admin', 'enumerator']))
                    <a href="{{ route('import.create') }}" class="{{ request()->routeIs('import.create', 'import.preview') ? 'is-active' : '' }}">Impor Data</a>
                    <a href="{{ route('harga-manual.create') }}" class="{{ request()->routeIs('harga-manual.*') ? 'is-active' : '' }}">Input Harga Manual</a>
                @endif
                <a href="{{ route('import.index') }}" class="{{ request()->routeIs('import.index') ? 'is-active' : '' }}">Riwayat Impor</a>
                <a href="{{ route('arsip.index', ['tampilan' => 'bulanan']) }}" class="{{ request()->routeIs('arsip.*') ? 'is-active' : '' }}">Arsip Data Harga</a>
                <a href="{{ route('stok.index') }}" class="{{ request()->routeIs('stok.*') ? 'is-active' : '' }}">Stok Akhir Bulan</a>

                <span class="drawer-section">Analisis</span>
                <a href="{{ route('grafik.index') }}" class="{{ request()->routeIs('grafik.index') ? 'is-active' : '' }}">Grafik Harga</a>
                <a href="{{ route('grafik.bulanan-banding') }}" class="{{ request()->routeIs('grafik.bulanan-banding') ? 'is-active' : '' }}">Banding Bulanan</a>
                @if(in_array($user->role, ['admin', 'pimpinan']))
                    <a href="{{ route('grafik.selisih-telur') }}" class="{{ request()->routeIs('grafik.selisih-telur') ? 'is-active' : '' }}">Selisih Produsen-Konsumen</a>
                @endif
                <a href="{{ route('peringatan.index', ['tampilan' => 'bulanan']) }}" class="{{ request()->routeIs('peringatan.*') ? 'is-active' : '' }}">Peringatan</a>
                <a href="{{ route('perbandingan.index') }}" class="{{ request()->routeIs('perbandingan.*') ? 'is-active' : '' }}">Perbandingan Metode</a>
                <a href="{{ route('laporan.bulanan') }}" class="{{ request()->routeIs('laporan.*') ? 'is-active' : '' }}">Laporan Bulanan</a>

                @if($user->isAdmin())
                    <span class="drawer-section">Admin</span>
                    <a href="{{ route('admin.markets.index') }}" class="{{ request()->routeIs('admin.markets.*') ? 'is-active' : '' }}">Pasar</a>
                    <a href="{{ route('admin.commodities.index') }}" class="{{ request()->routeIs('admin.commodities.*') ? 'is-active' : '' }}">Komoditas</a>
                    <a href="{{ route('admin.reason-templates.index') }}" class="{{ request()->routeIs('admin.reason-templates.*') ? 'is-active' : '' }}">Template Alasan</a>
                    <a href="{{ route('admin.ambang.index') }}" class="{{ request()->routeIs('admin.ambang.*') ? 'is-active' : '' }}">Pengaturan Ambang</a>
                    <a href="{{ route('admin.acuan.index') }}" class="{{ request()->routeIs('admin.acuan.*') ? 'is-active' : '' }}">Harga Acuan</a>
                    <a href="{{ route('admin.log.index', ['tampilan' => 'bulanan']) }}" class="{{ request()->routeIs('admin.log.*') ? 'is-active' : '' }}">Log Aktivitas</a>
                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}">
                        Pengguna
                        @if(($pendingResetCount ?? 0) > 0)
                            <span class="notif-badge" style="margin-left: 6px;">{{ $pendingResetCount }}</span>
                        @endif
                    </a>
                @endif
            </nav>
        </div>

        <div class="side-drawer-foot">
            <label class="lite-toggle-row" title="Matikan animasi latar, blur, dan 3D agar lebih ringan">
                <span>
                    <strong>Mode Ringan</strong>
                    <small>Hemat GPU &amp; baterai</small>
                </span>
                <input type="checkbox" class="lite-switch" data-lite-toggle>
            </label>
            <form method="POST" action="{{ route('logout') }}" style="margin: 0; width: 100%;">
                @csrf
                <button type="submit" class="btn-logout" style="width: 100%; justify-content: center;">Keluar dari HARPA</button>
            </form>
        </div>
    </aside>
</div>

<main class="container">
    @if(!request()->routeIs('dashboard'))
        <div class="back-bar no-print">
            <button type="button" class="btn-back" id="harpa-btn-back" data-fallback="{{ route('dashboard') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"/>
                    <polyline points="12 19 5 12 12 5"/>
                </svg>
                <span>Kembali</span>
            </button>
            <nav class="breadcrumb-mini" aria-label="Jejak halaman">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span>@yield('title', 'Halaman')</span>
            </nav>
        </div>
    @endif

    @if($user->role === 'enumerator' && !empty($bantuanAktif))
        <div class="admin-reset-notif no-print" role="status">
            <div class="admin-reset-notif-text">
                <span class="badge sedang">Mode Bantuan Aktif</span>
                <span>Anda sedang membantu <strong>{{ $bantuanAktif['market_nama'] }}</strong> ({{ ucfirst($bantuanAktif['jenis']) }}) &middot; Alasan: <em>{{ $bantuanAktif['alasan'] }}</em></span>
            </div>
            <form method="POST" action="{{ route('bantuan-pasar.deactivate') }}" style="margin: 0;">
                @csrf
                <button type="submit" class="btn secondary">Akhiri Mode Bantuan</button>
            </form>
        </div>
    @endif

    @if($user->isAdmin() && ($pendingResetCount ?? 0) > 0 && !request()->routeIs('admin.users.*'))
        <div class="admin-reset-notif no-print" role="status">
            <div class="admin-reset-notif-text">
                <span class="notif-badge">{{ $pendingResetCount }}</span>
                <span>Ada <strong>{{ $pendingResetCount }} permintaan reset kata sandi</strong> dari pengguna yang menunggu ditangani Admin.</span>
            </div>
            <a href="{{ route('admin.users.index') }}" class="btn">Tinjau &amp; Reset</a>
        </div>
    @endif

    @if(session('ok'))
        <div class="alert ok" role="status">{{ session('ok') }}</div>
    @endif
    @if($errors->any())
        <div class="alert err" role="alert">{{ $errors->first() }}</div>
    @endif

    @yield('content')
</main>

<div class="ambient-bg no-print" aria-hidden="true">
    <span class="ambient-orb orb-1"></span>
    <span class="ambient-orb orb-2"></span>
    <span class="ambient-orb orb-3"></span>
</div>

@include('partials.about-harpa-modal')
@include('partials.harpa-dialog')
@if(request()->routeIs('harga-manual.*', 'import.*'))
    @include('partials.uac-market-modal')
@endif
@include('partials.harpa-chatbot')

<div id="harpa-idle-banner" class="harpa-idle-banner no-print" role="status" aria-live="polite" hidden>
    <span>Sesi akan terkunci otomatis dalam <strong id="harpa-idle-countdown">30</strong> detik karena tidak ada aktivitas.</span>
</div>
<form id="harpa-auto-logout-form" method="POST" action="{{ route('logout') }}" hidden>
    @csrf
    <input type="hidden" name="alasan" value="idle">
</form>

<script src="{{ asset('js/harpa-combobox.js') }}?v={{ filemtime(public_path('js/harpa-combobox.js')) }}" defer></script>

<script>
(function () {
    // 1. Bungkus otomatis setiap tabel agar responsif + paginasi 10 baris/halaman untuk tabel panjang non-form
    document.querySelectorAll('main table').forEach(function (tbl) {
        var wrap = tbl.parentElement && tbl.parentElement.classList.contains('table-wrap')
            ? tbl.parentElement
            : null;

        if (!wrap) {
            wrap = document.createElement('div');
            wrap.className = 'table-wrap';
            tbl.parentNode.insertBefore(wrap, tbl);
            wrap.appendChild(tbl);
        }

        var rows = Array.prototype.slice.call(tbl.querySelectorAll('tbody tr'));
        rows.forEach(function (tr, idx) {
            if (idx < 10) {
                tr.style.setProperty('--stagger-i', idx);
                tr.classList.add('stagger-item');
            }
        });

        // Lewati tabel di dalam form input, tabel tanpa thead, tabel <= 10 baris, atau yang sudah punya .pager server
        var sudahAdaPager = wrap.nextElementSibling && wrap.nextElementSibling.classList.contains('pager');
        if (tbl.closest('form') || !tbl.querySelector('thead') || rows.length <= 10 || sudahAdaPager) {
            return;
        }

        var perHal = 10;
        var hal = 1;

        var bar = document.createElement('div');
        bar.className = 'pager table-pager no-print';
        bar.innerHTML =
            '<span class="hint pager-info"></span>' +
            '<div class="pager-controls">' +
                '<select class="pager-size" aria-label="Baris per halaman">' +
                    '<option value="10" selected>10 / hal</option>' +
                    '<option value="25">25 / hal</option>' +
                    '<option value="50">50 / hal</option>' +
                    '<option value="all">Semua</option>' +
                '</select>' +
                '<button type="button" class="secondary pager-prev">Sebelumnya</button>' +
                '<button type="button" class="secondary pager-next">Berikutnya</button>' +
            '</div>';

        wrap.parentNode.insertBefore(bar, wrap.nextSibling);

        var infoEl = bar.querySelector('.pager-info');
        var sizeEl = bar.querySelector('.pager-size');
        var prevEl = bar.querySelector('.pager-prev');
        var nextEl = bar.querySelector('.pager-next');

        function renderPage() {
            var total = rows.length;
            var limit = perHal === 'all' ? total : Number(perHal);
            var totalHal = Math.max(1, Math.ceil(total / limit));
            if (hal > totalHal) hal = totalHal;
            var mulai = (hal - 1) * limit;
            var akhir = Math.min(mulai + limit, total);

            rows.forEach(function (tr, idx) {
                tr.classList.toggle('is-paged-hidden', idx < mulai || idx >= akhir);
            });

            infoEl.textContent = 'Menampilkan ' + (mulai + 1) + '–' + akhir + ' dari ' + total + ' data (Hal ' + hal + '/' + totalHal + ')';
            prevEl.disabled = hal <= 1;
            nextEl.disabled = hal >= totalHal;
        }

        sizeEl.addEventListener('change', function () {
            perHal = sizeEl.value;
            hal = 1;
            renderPage();
        });
        prevEl.addEventListener('click', function () { if (hal > 1) { hal--; renderPage(); } });
        nextEl.addEventListener('click', function () { hal++; renderPage(); });

        renderPage();
    });

    // 1b. Beri label prefix pada input tanggal di filter agar tidak terlihat kotak kosong di HP/Android
    var labelTanggalMap = {
        dari: 'Dari Tanggal',
        sampai: 'Sampai Tanggal',
        berlaku_mulai: 'Mulai Berlaku',
        berlaku_sampai: 'Berlaku Sampai'
    };
    document.querySelectorAll('.filter input[type="date"]').forEach(function (inp) {
        if (inp.closest('.date-pill')) return;
        var teksLabel = labelTanggalMap[inp.name] || inp.getAttribute('title') || 'Tanggal';
        var wrap = document.createElement('label');
        wrap.className = 'date-pill';
        var prefix = document.createElement('span');
        prefix.className = 'date-pill-label';
        prefix.textContent = teksLabel;
        inp.parentNode.insertBefore(wrap, inp);
        wrap.appendChild(prefix);
        wrap.appendChild(inp);
    });

    // 2. Tombol Kembali pintar (kembali ke halaman sebelumnya dalam HARPA, atau fallback ke Dashboard)
    var backBtn = document.getElementById('harpa-btn-back');
    if (backBtn) {
        backBtn.addEventListener('click', function () {
            var fallback = backBtn.dataset.fallback || '/';
            var sameOriginRef = false;
            try {
                if (document.referrer) {
                    var refUrl = new URL(document.referrer);
                    sameOriginRef = refUrl.origin === window.location.origin && refUrl.href !== window.location.href;
                }
            } catch (err) {}

            if (sameOriginRef && window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = fallback;
            }
        });
    }

    // 3. Tombol menu melayang saat scroll + jendela menu samping (Side Drawer)
    var drawer = document.getElementById('harpa-side-drawer');
    var floatBtn = document.getElementById('harpa-float-nav-btn');
    var drawerTriggers = document.querySelectorAll('[data-open-drawer]');
    var drawerCloseTimer = null;

    function bukaDrawer() {
        if (!drawer) return;
        if (drawerCloseTimer) {
            clearTimeout(drawerCloseTimer);
            drawerCloseTimer = null;
        }
        drawer.hidden = false;
        void drawer.offsetWidth;
        drawer.classList.add('is-open');
        document.body.classList.add('has-side-drawer');
        drawerTriggers.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
    }

    function tutupDrawer() {
        if (!drawer || drawer.hidden) return;
        drawer.classList.remove('is-open');
        document.body.classList.remove('has-side-drawer');
        drawerTriggers.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
        drawerCloseTimer = setTimeout(function () {
            drawer.hidden = true;
        }, 240);
    }

    drawerTriggers.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (drawer && drawer.classList.contains('is-open')) {
                tutupDrawer();
            } else {
                bukaDrawer();
            }
        });
    });

    if (drawer) {
        drawer.querySelectorAll('[data-close-drawer]').forEach(function (el) {
            el.addEventListener('click', tutupDrawer);
        });
    }

    if (floatBtn) {
        var perbaruiTombolMelayang = function () {
            var tampil = window.scrollY >= 80;
            floatBtn.classList.toggle('is-visible', tampil);
        };
        window.addEventListener('scroll', perbaruiTombolMelayang, { passive: true });
        perbaruiTombolMelayang();
    }

    // 3. Dropdown menu yang rapi di desktop maupun sentuh (mobile/tablet)
    var groups = document.querySelectorAll('.nav-group');
    function tutupSemua(kecuali) {
        groups.forEach(function (g) {
            if (g !== kecuali) {
                g.classList.remove('is-open');
                var btn = g.querySelector('.nav-trigger');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    groups.forEach(function (group) {
        var trigger = group.querySelector('.nav-trigger');
        if (!trigger) return;
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            var akanBuka = !group.classList.contains('is-open');
            tutupSemua(group);
            group.classList.toggle('is-open', akanBuka);
            trigger.setAttribute('aria-expanded', akanBuka ? 'true' : 'false');
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.nav-group')) tutupSemua(null);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            tutupSemua(null);
            tutupDrawer();
        }
    });

    // 4. Dialog konfirmasi & notifikasi kustom HARPA (pengganti "localhost says" bawaan browser)
    var dlg = document.getElementById('harpa-dialog-modal');
    if (dlg) {
        var dlgTitle = document.getElementById('harpa-dialog-title');
        var dlgMsg = document.getElementById('harpa-dialog-msg');
        var dlgIcon = document.getElementById('harpa-dialog-icon');
        var dlgCancel = document.getElementById('harpa-dialog-cancel');
        var dlgOk = document.getElementById('harpa-dialog-ok');
        var dlgResolver = null;
        var dlgTimer = null;

        function tutupDialog(hasil) {
            if (!dlgResolver) return;
            var resolve = dlgResolver;
            dlgResolver = null;
            dlg.classList.remove('is-open');
            dlgTimer = setTimeout(function () {
                dlg.hidden = true;
            }, 180);
            resolve(hasil);
        }

        function bukaDialog(opts) {
            if (dlgTimer) {
                clearTimeout(dlgTimer);
                dlgTimer = null;
            }
            var tone = opts.tone || 'danger';
            dlgTitle.textContent = opts.title || 'Konfirmasi';
            dlgMsg.textContent = opts.message || '';
            dlgOk.textContent = opts.okText || 'Ya, Lanjutkan';
            dlgCancel.style.display = opts.alertOnly ? 'none' : '';

            dlgIcon.classList.remove('is-danger', 'is-info', 'is-warning');
            dlgIcon.classList.add('is-' + tone);

            dlgOk.classList.remove('danger');
            if (tone === 'danger') {
                dlgOk.classList.add('danger');
            }

            dlg.hidden = false;
            void dlg.offsetWidth;
            dlg.classList.add('is-open');
            setTimeout(function () {
                (opts.alertOnly ? dlgOk : dlgCancel).focus();
            }, 40);

            return new Promise(function (resolve) {
                dlgResolver = resolve;
            });
        }

        window.harpaConfirm = function (opts) {
            return bukaDialog(typeof opts === 'string' ? { message: opts } : (opts || {}));
        };

        window.harpaAlert = function (opts) {
            var cfg = typeof opts === 'string' ? { message: opts } : (opts || {});
            cfg.alertOnly = true;
            cfg.tone = cfg.tone || 'info';
            cfg.okText = cfg.okText || 'Mengerti';
            return bukaDialog(cfg);
        };

        dlg.querySelectorAll('[data-dialog-cancel]').forEach(function (el) {
            el.addEventListener('click', function () { tutupDialog(false); });
        });
        dlgOk.addEventListener('click', function () { tutupDialog(true); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && dlgResolver) {
                tutupDialog(false);
            }
        });

        // Tangkap otomatis semua form dengan atribut data-confirm="..."
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || !form.matches || !form.matches('form[data-confirm]')) return;
            if (form.dataset.confirmed === '1') return;

            e.preventDefault();
            window.harpaConfirm({
                title: form.dataset.confirmTitle || 'Konfirmasi Tindakan',
                message: form.dataset.confirm,
                okText: form.dataset.confirmOk || 'Ya, Lanjutkan',
                tone: form.dataset.confirmTone || 'danger'
            }).then(function (ok) {
                if (!ok) return;
                form.dataset.confirmed = '1';
                var submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;
                form.submit();
            });
        });
    }

    // 5. Asisten Data Lokal HARPA (Chatbot berbasis database & BMKG)
    var chatWrap = document.getElementById('harpa-chat-wrap');
    if (chatWrap) {
        var chatFab = document.getElementById('harpa-chat-fab');
        var chatBox = document.getElementById('harpa-chat-box');
        var chatClose = document.getElementById('harpa-chat-close');
        var chatMsgs = document.getElementById('harpa-chat-messages');
        var chatChips = document.getElementById('harpa-chat-chips');
        var chatForm = document.getElementById('harpa-chat-form');
        var chatInput = document.getElementById('harpa-chat-input');
        var chatSend = document.getElementById('harpa-chat-send');
        var sedangKirim = false;
        var chatIdleTimer = null;
        var chatPointerInside = false;

        function batalkanTutupOtomatis() {
            if (chatIdleTimer) {
                clearTimeout(chatIdleTimer);
                chatIdleTimer = null;
            }
        }

        function jadwalkanTutupOtomatis() {
            batalkanTutupOtomatis();
            if (chatBox.hidden || sedangKirim || chatPointerInside || document.activeElement === chatInput) {
                return;
            }
            chatIdleTimer = setTimeout(function () {
                if (!chatBox.hidden && !sedangKirim && !chatPointerInside && document.activeElement !== chatInput) {
                    aturChatTerbuka(false);
                }
            }, 5000);
        }

        function aturChatTerbuka(buka) {
            batalkanTutupOtomatis();
            chatBox.hidden = !buka;
            chatFab.classList.toggle('is-compact', !buka);
            chatFab.setAttribute('aria-expanded', buka ? 'true' : 'false');
            if (buka) {
                setTimeout(function () { chatInput.focus(); }, 40);
            }
        }

        function tambahPesan(pengirim, teks, links) {
            var bubble = document.createElement('div');
            bubble.className = 'harpa-msg ' + (pengirim === 'user' ? 'is-user' : 'is-bot');

            String(teks || '').split('\n').forEach(function (baris) {
                var p = document.createElement('p');
                p.textContent = baris;
                bubble.appendChild(p);
            });

            if (Array.isArray(links) && links.length > 0) {
                var linkWrap = document.createElement('div');
                linkWrap.className = 'harpa-msg-links';
                links.forEach(function (item) {
                    if (!item || !item.url || !item.label) return;
                    var a = document.createElement('a');
                    a.href = item.url;
                    a.textContent = item.label;
                    linkWrap.appendChild(a);
                });
                bubble.appendChild(linkWrap);
            }

            chatMsgs.appendChild(bubble);
            chatMsgs.scrollTop = chatMsgs.scrollHeight;
            return bubble;
        }

        function perbaruiChips(daftar) {
            if (!Array.isArray(daftar) || daftar.length === 0) return;
            chatChips.innerHTML = '';
            daftar.forEach(function (teks) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'harpa-chip';
                btn.textContent = teks;
                btn.addEventListener('click', function () { kirimPertanyaan(teks); });
                chatChips.appendChild(btn);
            });
        }

        function kirimPertanyaan(teks) {
            var pesan = String(teks || '').trim();
            if (!pesan || sedangKirim) return;

            sedangKirim = true;
            chatSend.disabled = true;
            tambahPesan('user', pesan);
            chatInput.value = '';
            var loadingBubble = tambahPesan('bot', 'Memeriksa data HARPA...');

            fetch(chatWrap.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': chatWrap.dataset.csrf
                },
                body: JSON.stringify({ pesan: pesan })
            })
                .then(function (resp) {
                    if (!resp.ok) throw new Error('HTTP ' + resp.status);
                    return resp.json();
                })
                .then(function (data) {
                    if (loadingBubble && loadingBubble.parentNode) {
                        loadingBubble.parentNode.removeChild(loadingBubble);
                    }
                    tambahPesan('bot', data.reply || 'Maaf, tidak ada jawaban.', data.links || []);
                    perbaruiChips(data.suggestions || []);
                })
                .catch(function () {
                    if (loadingBubble && loadingBubble.parentNode) {
                        loadingBubble.parentNode.removeChild(loadingBubble);
                    }
                    tambahPesan('bot', 'Maaf, gagal mengambil data saat ini. Silakan coba lagi.');
                })
                .finally(function () {
                    sedangKirim = false;
                    chatSend.disabled = false;
                    chatInput.focus();
                });
        }

        chatFab.addEventListener('click', function () {
            aturChatTerbuka(chatBox.hidden);
        });
        chatClose.addEventListener('click', function () {
            aturChatTerbuka(false);
        });
        chatWrap.addEventListener('pointerenter', function () {
            chatPointerInside = true;
            batalkanTutupOtomatis();
        });
        chatWrap.addEventListener('pointerleave', function () {
            chatPointerInside = false;
            jadwalkanTutupOtomatis();
        });
        chatInput.addEventListener('focus', batalkanTutupOtomatis);
        chatInput.addEventListener('input', batalkanTutupOtomatis);
        chatInput.addEventListener('blur', function () {
            jadwalkanTutupOtomatis();
        });
        document.addEventListener('click', function (e) {
            if (!chatBox.hidden && !chatWrap.contains(e.target)) {
                aturChatTerbuka(false);
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !chatBox.hidden) {
                aturChatTerbuka(false);
            }
        });
        chatChips.querySelectorAll('[data-chat-prompt]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                kirimPertanyaan(btn.dataset.chatPrompt || btn.textContent);
            });
        });
        chatForm.addEventListener('submit', function (e) {
            e.preventDefault();
            kirimPertanyaan(chatInput.value);
        });
    }

    // 6. Mode Ringan (Saver Mode — tersimpan di localStorage browser)
    var liteToggles = document.querySelectorAll('[data-lite-toggle]');
    if (liteToggles.length > 0) {
        function sinkronLite(aktif) {
            document.documentElement.classList.toggle('harpa-lite', aktif);
            try {
                localStorage.setItem('harpa_lite_mode', aktif ? '1' : '0');
            } catch (err) {}
            liteToggles.forEach(function (chk) { chk.checked = aktif; });
        }

        var awalAktif = document.documentElement.classList.contains('harpa-lite');
        liteToggles.forEach(function (chk) {
            chk.checked = awalAktif;
            chk.addEventListener('change', function () {
                sinkronLite(chk.checked);
            });
        });
    }

    // 7. Kunci / Logout otomatis setelah 300 detik (5 menit) tidak ada aktivitas (tersinkron antar tab)
    var autoLogoutForm = document.getElementById('harpa-auto-logout-form');
    var idleBanner = document.getElementById('harpa-idle-banner');
    var idleCountEl = document.getElementById('harpa-idle-countdown');
    if (autoLogoutForm) {
        var BATAS_IDLE_DETIK = {{ max(30, (int) config('session.idle_timeout', 300)) }};
        var PERINGATAN_DETIK = 30;
        var IDLE_STORAGE_KEY = 'harpa_last_active_ts';
        var terakhirAktif = Date.now();
        var sudahKeluar = false;

        function simpanAktivitas(ts) {
            terakhirAktif = ts;
            try { localStorage.setItem(IDLE_STORAGE_KEY, String(ts)); } catch (err) {}
        }

        function ambilAktivitasTerakhir() {
            try {
                var tersimpan = parseInt(localStorage.getItem(IDLE_STORAGE_KEY) || '0', 10);
                if (tersimpan > terakhirAktif) {
                    terakhirAktif = tersimpan;
                }
            } catch (err) {}
            return terakhirAktif;
        }

        simpanAktivitas(Date.now());

        function catatAktivitas() {
            if (sudahKeluar) return;
            simpanAktivitas(Date.now());
            if (idleBanner && !idleBanner.hidden) {
                idleBanner.hidden = true;
            }
        }

        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (ev) {
            window.addEventListener(ev, catatAktivitas, { passive: true });
        });

        window.addEventListener('storage', function (e) {
            if (e.key === IDLE_STORAGE_KEY && e.newValue) {
                var tsBaru = parseInt(e.newValue, 10);
                if (tsBaru > terakhirAktif) {
                    terakhirAktif = tsBaru;
                    if (idleBanner && !idleBanner.hidden) {
                        idleBanner.hidden = true;
                    }
                }
            }
        });

        setInterval(function () {
            if (sudahKeluar) return;
            var diamDetik = Math.floor((Date.now() - ambilAktivitasTerakhir()) / 1000);
            var sisa = BATAS_IDLE_DETIK - diamDetik;

            if (sisa <= 0) {
                sudahKeluar = true;
                autoLogoutForm.submit();
                return;
            }

            if (sisa <= PERINGATAN_DETIK && idleBanner && idleCountEl) {
                idleCountEl.textContent = String(sisa);
                idleBanner.hidden = false;
            } else if (idleBanner && !idleBanner.hidden) {
                idleBanner.hidden = true;
            }
        }, 1000);
    }

    // 8. Dialog Perizinan Pasar Lain ala UAC (Mode Bantuan Darurat Enumerator)
    var uacModal = document.getElementById('harpa-uac-modal');
    if (uacModal) {
        function bukaUac() {
            uacModal.hidden = false;
            void uacModal.offsetWidth;
            uacModal.classList.add('is-open');
        }
        function tutupUac() {
            uacModal.classList.remove('is-open');
            setTimeout(function () { uacModal.hidden = true; }, 180);
        }
        document.querySelectorAll('[data-open-uac]').forEach(function (btn) {
            btn.addEventListener('click', bukaUac);
        });
        uacModal.querySelectorAll('[data-uac-close]').forEach(function (el) {
            el.addEventListener('click', tutupUac);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !uacModal.hidden) tutupUac();
        });
    }
})();
</script>
</body>
</html>
