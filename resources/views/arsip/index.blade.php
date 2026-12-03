@extends('layouts.app')

@section('title', 'Arsip Data Harga')

@section('content')
<div class="page-head">
    <h2>Arsip Data Harga ({{ ucfirst($jenis) }})</h2>
    @if(empty($tanpaPasar) && ($totalBarisRaw ?? 0) > 0)
        <div class="aksi">
            <a href="{{ route('arsip.ekspor', request()->except(['page', 'tampilan'])) }}" class="btn">
                Unduh Excel Data Mentah ({{ number_format($totalBarisRaw, 0, ',', '.') }} baris)
            </a>
        </div>
    @endif
</div>

<div class="tabs">
    <a href="{{ route('import.index') }}" class="tab">Riwayat Impor</a>
    <a href="{{ route('arsip.index', array_merge(request()->except('page'), ['tampilan' => 'bulanan'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'bulanan' ? 'aktif' : '' }}">Ringkasan Bulanan</a>
    <a href="{{ route('arsip.index', array_merge(request()->except('page'), ['tampilan' => 'harian'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'harian' ? 'aktif' : '' }}">Rincian Harian</a>
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <form method="GET" class="filter" style="flex-wrap: wrap;">
        <input type="hidden" name="tampilan" value="{{ $tampilan ?? 'harian' }}">

        <select name="market_id">
            @if($markets->count() > 1 || auth()->user()->role !== 'enumerator')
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
        <input type="text" name="cari" value="{{ $cari }}" placeholder="Cari komoditas / pasar / toko...">
        <button type="submit">Cari</button>
    </form>

    @if(($tampilan ?? 'harian') === 'bulanan')
        <p class="hint" style="margin-bottom: 10px;">
            Menampilkan rangkuman <strong>1 baris per bulan &times; pasar &times; komoditas</strong> agar lebih ringkas. Klik <strong>Lihat Harian</strong> pada salah satu bulan untuk membuka data per tanggal.
        </p>
        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Komoditas</th>
                    <th>Pasar</th>
                    <th>Hari Terisi</th>
                    <th>Rata-Rata</th>
                    <th>Min – Maks</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($rekapBulanan as $rb)
                <tr>
                    <td><strong>{{ $rb['bulan_label'] }}</strong></td>
                    <td>{{ $rb['commodity_nama'] }}</td>
                    <td>{{ $rb['market_nama'] }}</td>
                    <td>
                        {{ $rb['hari'] }} / {{ $rb['hari_kalender'] }} hr
                        @if($rb['hari'] >= $rb['hari_kalender'])
                            <span class="badge aktif">Lengkap</span>
                        @endif
                    </td>
                    <td><strong>Rp{{ number_format($rb['rata'], 0, ',', '.') }}</strong></td>
                    <td>Rp{{ number_format($rb['min'], 0, ',', '.') }} – Rp{{ number_format($rb['maks'], 0, ',', '.') }}</td>
                    <td class="aksi">
                        <a href="{{ route('arsip.index', [
                            'tampilan'     => 'harian',
                            'market_id'    => $rb['market_id'],
                            'commodity_id' => $rb['commodity_id'],
                            'dari'         => $rb['awal'],
                            'sampai'       => $rb['akhir'],
                        ]) }}" class="btn secondary">Lihat Harian</a>
                        <a href="{{ route('arsip.ekspor', [
                            'market_id'    => $rb['market_id'],
                            'commodity_id' => $rb['commodity_id'],
                            'dari'         => $rb['awal'],
                            'sampai'       => $rb['akhir'],
                        ]) }}" class="btn">Excel</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Tidak ada data harga untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Komoditas</th>
                    <th>Pasar</th>
                    <th>Toko / Pedagang</th>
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
                    <td>{{ $p->nama_toko ?: '-' }}</td>
                    <td>{{ ucfirst($p->jenis) }}</td>
                    <td>Rp{{ number_format($p->harga, 0, ',', '.') }}</td>
                    <td><span class="badge info">{{ ucfirst($p->sumber) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7">Tidak ada data harga untuk filter ini.</td></tr>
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
@endif
@endsection
