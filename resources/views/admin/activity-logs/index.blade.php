@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
<div class="page-head">
    <h2>Log Aktivitas Sistem</h2>
    <div class="aksi">
        <form method="POST" action="{{ route('admin.log.rapikan') }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn secondary">Rapikan &amp; Arsipkan (&gt;30 Hari)</button>
        </form>
        @if(($tampilan ?? 'harian') === 'arsip' && ($jumlahArsip ?? 0) > 0)
            <form method="POST" action="{{ route('admin.log.arsip.kosongkan') }}" style="display:inline;"
                  data-confirm="Yakin ingin menghapus permanen seluruh {{ number_format($jumlahArsip, 0, ',', '.') }} catatan di Arsip Log sekarang?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn danger">Kosongkan Arsip</button>
            </form>
        @endif
    </div>
</div>

<div class="tabs">
    <a href="{{ route('admin.log.index', array_merge(request()->except('page'), ['tampilan' => 'bulanan'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'bulanan' ? 'aktif' : '' }}">Ringkasan Bulanan</a>
    <a href="{{ route('admin.log.index', array_merge(request()->except('page'), ['tampilan' => 'harian'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'harian' ? 'aktif' : '' }}">Rincian Log</a>
    <a href="{{ route('admin.log.index', array_merge(request()->except('page'), ['tampilan' => 'arsip'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'arsip' ? 'aktif' : '' }}">
        Arsip Log
        @if(($jumlahArsip ?? 0) > 0)
            <span class="badge info" style="margin-left: 6px;">{{ number_format($jumlahArsip, 0, ',', '.') }}</span>
        @endif
    </a>
</div>

<form method="GET" class="filter">
    <input type="hidden" name="tampilan" value="{{ $tampilan ?? 'harian' }}">
    <select name="aksi">
        <option value="">Semua Aktivitas</option>
        @foreach($daftarAksi as $a)
            <option value="{{ $a }}" @selected($aksi === $a)>{{ $a }}</option>
        @endforeach
    </select>
    @if(!empty($bulan))
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <a href="{{ route('admin.log.index', ['tampilan' => $tampilan ?? 'harian', 'aksi' => $aksi]) }}" class="btn secondary">Hapus Filter Bulan ({{ $bulan }})</a>
    @endif
    <button type="submit">Filter</button>
</form>

@if(($tampilan ?? 'harian') === 'arsip')
    <p class="hint" style="margin-bottom: 10px;">
        Log aktivitas aktif yang berusia lebih dari <strong>30 hari</strong> dipindahkan otomatis ke Arsip ini agar tabel utama tetap ringan.
        Catatan di Arsip akan <strong>dihapus permanen otomatis 30 hari</strong> setelah diarsipkan.
    </p>
    <table>
        <thead>
            <tr>
                <th>Waktu Kejadian (WIB)</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Keterangan</th>
                <th>IP</th>
                <th>Hapus Otomatis</th>
            </tr>
        </thead>
        <tbody>
        @forelse(($arsipLogs ?? []) as $log)
            @php
                $sisaHari = max(0, (int) now()->diffInDays($log->expires_at, false));
            @endphp
            <tr>
                <td>{{ $log->logged_at->timezone('Asia/Pontianak')->format('d-m-Y H:i:s') }}</td>
                <td>{{ $log->user?->name ?? $log->user_name ?? 'Sistem / Tamu' }}</td>
                <td><span class="badge info">{{ $log->aksi }}</span></td>
                <td>{{ $log->keterangan }}</td>
                <td>{{ $log->ip_address ?? '-' }}</td>
                <td>
                    <span class="badge warn">
                        {{ $sisaHari > 0 ? "Sisa {$sisaHari} hari" : 'Segera dihapus' }}
                    </span>
                    <div class="hint" style="margin-top: 2px;">{{ $log->expires_at->timezone('Asia/Pontianak')->format('d-m-Y') }}</div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada catatan pada arsip log aktivitas.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($arsipLogs && $arsipLogs->hasPages())
        <div class="pager">
            @if($arsipLogs->onFirstPage())
                <span class="btn secondary disabled">Sebelumnya</span>
            @else
                <a href="{{ $arsipLogs->previousPageUrl() }}" class="btn secondary">Sebelumnya</a>
            @endif
            <span class="hint">Halaman {{ $arsipLogs->currentPage() }} dari {{ $arsipLogs->lastPage() }} ({{ $arsipLogs->total() }} arsip)</span>
            @if($arsipLogs->hasMorePages())
                <a href="{{ $arsipLogs->nextPageUrl() }}" class="btn secondary">Berikutnya</a>
            @else
                <span class="btn secondary disabled">Berikutnya</span>
            @endif
        </div>
    @endif
@elseif(($tampilan ?? 'harian') === 'bulanan')
    <p class="hint" style="margin-bottom: 10px;">
        Menampilkan rangkuman <strong>1 baris per bulan &times; jenis aktivitas</strong> untuk log aktif (30 hari terakhir). Klik <strong>Lihat Rincian</strong> untuk melihat catatan detailnya.
    </p>
    <table>
        <thead>
            <tr>
                <th>Bulan</th>
                <th>Jenis Aksi</th>
                <th>Jumlah Kejadian</th>
                <th>Terakhir Tercatat (WIB)</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($rekapBulanan as $rb)
            <tr>
                <td><strong>{{ $rb['bulan_label'] }}</strong></td>
                <td><span class="badge info">{{ $rb['aksi'] }}</span></td>
                <td><strong>{{ number_format($rb['jumlah'], 0, ',', '.') }}</strong> kali</td>
                <td>{{ $rb['terakhir'] }} WIB</td>
                <td>
                    <a href="{{ route('admin.log.index', [
                        'tampilan' => 'harian',
                        'aksi'     => $rb['aksi'],
                        'bulan'    => $rb['ym'],
                    ]) }}" class="btn secondary">Lihat Rincian</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada log aktivitas tercatat.</td></tr>
        @endforelse
        </tbody>
    </table>
@else
    <p class="hint" style="margin-bottom: 10px;">
        Menampilkan log aktivitas aktif (30 hari terakhir). Catatan yang lebih lama otomatis dipindahkan ke tab <strong>Arsip Log</strong> dan dihapus permanen 30 hari kemudian.
    </p>
    <table>
        <thead>
            <tr>
                <th>Waktu (WIB)</th>
                <th>Pengguna</th>
                <th>Aksi</th>
                <th>Keterangan</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td>{{ $log->created_at->timezone('Asia/Pontianak')->format('d-m-Y H:i:s') }}</td>
                <td>{{ $log->user?->name ?? 'Sistem / Tamu' }}</td>
                <td><span class="badge info">{{ $log->aksi }}</span></td>
                <td>{{ $log->keterangan }}</td>
                <td>{{ $log->ip_address ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada log aktivitas tercatat.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($logs && $logs->hasPages())
        <div class="pager">
            @if($logs->onFirstPage())
                <span class="btn secondary disabled">Sebelumnya</span>
            @else
                <a href="{{ $logs->previousPageUrl() }}" class="btn secondary">Sebelumnya</a>
            @endif
            <span class="hint">Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }} ({{ $logs->total() }} log)</span>
            @if($logs->hasMorePages())
                <a href="{{ $logs->nextPageUrl() }}" class="btn secondary">Berikutnya</a>
            @else
                <span class="btn secondary disabled">Berikutnya</span>
            @endif
        </div>
    @endif
@endif
@endsection
