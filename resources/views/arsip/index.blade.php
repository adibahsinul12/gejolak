@extends('layouts.app')

@section('title', 'Arsip Data Harga')

@section('content')
<div class="page-head">
    <h2>Arsip Data Harga ({{ ucfirst($jenis) }})</h2>
    @if(empty($tanpaPasar) && $prices && $prices->total() > 0)
        <div class="aksi">
            <a href="{{ route('arsip.ekspor', request()->query()) }}" class="btn">
                Unduh Excel Data Mentah ({{ $prices->total() }} baris)
            </a>
        </div>
    @endif
</div>

<div class="tabs">
    <a href="{{ route('import.index') }}" class="tab">Riwayat Impor</a>
    <a href="{{ route('arsip.index') }}" class="tab aktif">Arsip Data Harga</a>
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <form method="GET" class="filter" style="flex-wrap: wrap;">
        <select name="market_id">
            @if(auth()->user()->role !== 'enumerator')
                <option value="">Semua Pasar</option>
            @endif
            @foreach($markets as $m)
                <option value="{{ $m->id }}" @selected($m->id == $marketId)>{{ $m->nama }}</option>
            @endforeach
        </select>

        <select name="commodity_id">
            <option value="">Semua Komoditas</option>
            @foreach($commodities as $c)
                <option value="{{ $c->id }}" @selected($c->id == $commodityId)>{{ $c->nama }}</option>
            @endforeach
        </select>

        <select name="sumber">
            <option value="semua" @selected($sumber === 'semua')>Semua Sumber</option>
            <option value="impor" @selected($sumber === 'impor')>Impor Excel</option>
            <option value="manual" @selected($sumber === 'manual')>Input Manual</option>
        </select>

        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <input type="text" name="cari" value="{{ $cari }}" placeholder="Cari komoditas / pasar...">
        <button type="submit">Cari</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Komoditas</th>
                <th>Pasar</th>
                <th>Jenis</th>
                <th>Harga (Rp)</th>
                <th>Sumber</th>
            </tr>
        </thead>
        <tbody>
        @forelse($prices as $p)
            <tr>
                <td>{{ $p->tanggal->format('d-m-Y') }}</td>
                <td>{{ $p->commodity?->nama ?? '-' }}</td>
                <td>{{ $p->market?->nama ?? '-' }}</td>
                <td>{{ ucfirst($p->jenis) }}</td>
                <td>Rp{{ number_format($p->harga, 0, ',', '.') }}</td>
                <td><span class="badge info">{{ ucfirst($p->sumber) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="6">Tidak ada data harga untuk filter ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($prices && $prices->hasPages())
        <div class="pager">
            @if($prices->onFirstPage())
                <span class="btn secondary disabled">Sebelumnya</span>
            @else
                <a href="{{ $prices->previousPageUrl() }}" class="btn secondary">Sebelumnya</a>
            @endif
            <span class="hint">Halaman {{ $prices->currentPage() }} dari {{ $prices->lastPage() }} ({{ $prices->total() }} data)</span>
            @if($prices->hasMorePages())
                <a href="{{ $prices->nextPageUrl() }}" class="btn secondary">Berikutnya</a>
            @else
                <span class="btn secondary disabled">Berikutnya</span>
            @endif
        </div>
    @endif
@endif
@endsection
