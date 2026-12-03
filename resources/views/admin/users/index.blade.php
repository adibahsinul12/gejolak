@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
<div class="page-head">
    <h2>Data Pengguna</h2>
    <a href="{{ route('admin.users.create') }}" class="btn">+ Tambah Pengguna</a>
</div>

@if(isset($resetRequests) && $resetRequests->isNotEmpty())
    <div class="card" style="margin-bottom: 18px; border-color: var(--warna-peringatan-garis);">
        <div class="page-head">
            <div>
                <span class="eyebrow">Permintaan Masuk</span>
                <h3>Permintaan Reset Kata Sandi ({{ $resetRequests->count() }})</h3>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Keterangan</th>
                    <th>Reset Kata Sandi Baru</th>
                </tr>
            </thead>
            <tbody>
            @foreach($resetRequests as $req)
                <tr>
                    <td>{{ $req->created_at->timezone('Asia/Pontianak')->format('d-m-Y H:i') }} WIB</td>
                    <td>
                        <strong>{{ $req->user?->name ?? '-' }}</strong>
                        <span class="hint" style="display: block;"><code>{{ $req->user?->username ?? '-' }}</code> &middot; {{ ucfirst($req->user?->role ?? '-') }}</span>
                    </td>
                    <td>{{ $req->catatan ?: '-' }}</td>
                    <td>
                        <div class="aksi">
                            @if($req->user)
                                <form method="POST" action="{{ route('admin.users.reset-password', $req->user) }}" class="aksi">
                                    @csrf
                                    <input type="text" name="password_baru" minlength="6" placeholder="Sandi baru (min 6)" required style="width: 170px; margin: 0;">
                                    <button type="submit">Reset Password</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.users.reset-dismiss', $req) }}">
                                @csrf
                                <button type="submit" class="secondary">Tutup</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif

<table>
    <thead>
        <tr>
            <th>Nama</th>
            <th>Username</th>
            <th>Peran</th>
            <th>Jenis bawaan</th>
            <th>Pasar</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    @foreach($users as $u)
        <tr>
            <td>{{ $u->name }}</td>
            <td><code>{{ $u->username }}</code></td>
            <td>{{ ucfirst($u->role) }}</td>
            <td>{{ $u->jenis_default ? ucfirst($u->jenis_default) : '-' }}</td>
            <td>
                @php
                    $daftarPasarUser = $u->markets->pluck('nama')->all();
                    if (empty($daftarPasarUser) && $u->market) {
                        $daftarPasarUser = [$u->market->nama];
                    }
                @endphp
                {{ !empty($daftarPasarUser) ? implode(', ', $daftarPasarUser) : '-' }}
            </td>
            <td>
                @if($u->aktif)
                    <span class="badge aktif">Aktif</span>
                @else
                    <span class="badge nonaktif">Nonaktif</span>
                @endif
            </td>
            <td class="aksi">
                <a href="{{ route('admin.users.edit', $u) }}" class="btn">Ubah</a>
                @if($u->aktif && $u->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}"
                          data-confirm-title="Nonaktifkan Pengguna?"
                          data-confirm="Akun {{ $u->name }} ({{ $u->username }}) tidak akan bisa masuk ke HARPA sampai diaktifkan kembali."
                          data-confirm-ok="Ya, Nonaktifkan">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Nonaktifkan</button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection