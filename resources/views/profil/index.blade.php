@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Akun Pengguna</span>
        <h2>Profil Saya</h2>
    </div>
</div>

<div class="profile-grid">
    <div class="card profile-summary">
        <div class="profile-head">
            <span class="profile-avatar" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
            <div>
                <h3>{{ $user->name }}</h3>
                <p class="hint" style="margin: 2px 0 0;"><code>{{ $user->username }}</code></p>
            </div>
        </div>

        <dl class="profile-meta">
            <div>
                <dt>Peran</dt>
                <dd><span class="badge info">{{ ucfirst($user->role) }}</span></dd>
            </div>
            <div>
                <dt>Status Akun</dt>
                <dd>
                    @if($user->aktif)
                        <span class="badge aktif">Aktif</span>
                    @else
                        <span class="badge nonaktif">Nonaktif</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt>Pasar Ditugaskan</dt>
                <dd>{{ $user->market?->nama ?? ($user->role === 'enumerator' ? 'Belum ditetapkan' : 'Semua pasar') }}</dd>
            </div>
            @if($user->market)
                <div>
                    <dt>Mode Pasar</dt>
                    <dd>{{ ucfirst($user->market->jenis) }}</dd>
                </div>
            @endif
        </dl>

        <div class="profile-lite-box">
            <label class="lite-toggle-row" style="margin: 0; padding: 0; border: 0; background: transparent;">
                <span>
                    <strong>Mode Ringan (Saver Mode)</strong>
                    <small>Matikan animasi latar, efek blur, dan 3D WebGL agar lebih ringan di HP/PC spek rendah.</small>
                </span>
                <input type="checkbox" class="lite-switch" data-lite-toggle>
            </label>
        </div>
    </div>

    <div class="card">
        <h3>Ubah Kata Sandi</h3>
        <p class="hint" style="margin-bottom: 14px;">
            Gunakan minimal 6 karakter. Setelah diubah, gunakan kata sandi baru saat masuk berikutnya.
        </p>

        <form method="POST" action="{{ route('profil.password') }}">
            @csrf
            <label for="password_lama">Kata Sandi Saat Ini</label>
            <input id="password_lama" type="password" name="password_lama" autocomplete="current-password" required>

            <label for="password_baru">Kata Sandi Baru</label>
            <input id="password_baru" type="password" name="password_baru" autocomplete="new-password" minlength="6" required>

            <label for="password_baru_confirmation">Ulangi Kata Sandi Baru</label>
            <input id="password_baru_confirmation" type="password" name="password_baru_confirmation" autocomplete="new-password" minlength="6" required>

            <button type="submit">Simpan Kata Sandi Baru</button>
        </form>
    </div>
</div>
@endsection
