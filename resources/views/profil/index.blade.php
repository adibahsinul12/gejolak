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
                <dt>Jabatan</dt>
                <dd>{{ $user->jabatan ?: '-' }}</dd>
            </div>
            <div>
                <dt>No. HP / WhatsApp</dt>
                <dd>{{ $user->no_hp ?: '-' }}</dd>
            </div>
            <div>
                <dt>Tanggal Lahir</dt>
                <dd>{{ $user->tanggal_lahir ? $user->tanggal_lahir->format('d-m-Y') : '-' }}</dd>
            </div>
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
                @php
                    $pasarSaya = $user->markets->pluck('nama')->all();
                    if (empty($pasarSaya) && $user->market) {
                        $pasarSaya = [$user->market->nama];
                    }
                @endphp
                <dd>{{ !empty($pasarSaya) ? implode(', ', $pasarSaya) : ($user->role === 'enumerator' ? 'Belum ditetapkan' : 'Semua pasar') }}</dd>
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

    <div style="display: flex; flex-direction: column; gap: 18px;">
        <div class="card">
            <h3>Ubah Biodata Profil</h3>
            <p class="hint" style="margin-bottom: 14px;">
                Lengkapi nama asli, jabatan, kontak, dan tanggal lahir Anda. Username, peran, dan pasar tetap dikelola oleh Admin.
            </p>

            <form method="POST" action="{{ route('profil.update') }}">
                @csrf
                <label for="profil_name">Nama Lengkap *</label>
                <input id="profil_name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required>

                <label for="profil_jabatan">Jabatan</label>
                <input id="profil_jabatan" type="text" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" maxlength="120" placeholder="contoh: Enumerator Pasar Beringin">

                <label for="profil_no_hp">No. HP / WhatsApp (Opsional)</label>
                <input id="profil_no_hp" type="text" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" maxlength="25" placeholder="contoh: 0812-3456-7890">

                <label for="profil_tgl_lahir">Tanggal Lahir (Opsional)</label>
                <input id="profil_tgl_lahir" type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $user->tanggal_lahir?->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}">

                <button type="submit">Simpan Biodata</button>
            </form>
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
</div>
@endsection
