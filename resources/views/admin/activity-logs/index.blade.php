@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
<div class="page-head">
    <h2>Log Aktivitas Sistem</h2>
</div>

<form method="GET" class="filter">
    <select name="aksi">
        <option value="">Semua Aktivitas</option>
        @foreach($daftarAksi as $a)
            <option value="{{ $a }}" @selected($aksi === $a)>{{ $a }}</option>
        @endforeach
    </select>
    <button type="submit">Filter</button>
</form>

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

@if($logs->hasPages())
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
@endsection
