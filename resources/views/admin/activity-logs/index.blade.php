@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
<div class="page-head">
    <h2>Log Aktivitas Sistem</h2>
</div>

<div class="tabs">
    <a href="{{ route('admin.log.index', array_merge(request()->except('page'), ['tampilan' => 'bulanan'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'bulanan' ? 'aktif' : '' }}">Ringkasan Bulanan</a>
    <a href="{{ route('admin.log.index', array_merge(request()->except('page'), ['tampilan' => 'harian'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'harian' ? 'aktif' : '' }}">Rincian Log</a>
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

@if(($tampilan ?? 'harian') === 'bulanan')
    <p class="hint" style="margin-bottom: 10px;">
        Menampilkan rangkuman <strong>1 baris per bulan &times; jenis aktivitas</strong> agar lebih ringkas. Klik <strong>Lihat Rincian</strong> untuk melihat catatan detailnya.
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
