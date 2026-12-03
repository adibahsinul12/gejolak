@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Pemantauan Harga Pangan</span>
        <h2>Dashboard Ringkasan ({{ ucfirst($jenis) }})</h2>
    </div>
    <div class="aksi">
        @if(in_array(auth()->user()->role, ['admin', 'enumerator']) && empty($tanpaPasar))
            <a href="{{ route('harga-manual.create') }}" class="btn">Input Harga Manual</a>
            <a href="{{ route('import.create') }}" class="btn secondary">Impor Data Excel</a>
        @endif
        <a href="{{ route('grafik.index') }}" class="btn secondary">Grafik Harga</a>
        <a href="{{ route('peringatan.index', ['tampilan' => 'bulanan']) }}" class="btn secondary">Peringatan</a>
        <a href="{{ route('import.index') }}" class="btn secondary">Riwayat Impor</a>
    </div>
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <div class="stat-grid">
        <div class="card stat-card">
            <div>
                <div class="stat-label">Data Harga Tersimpan</div>
                <div class="stat-value">{{ number_format($jumlahHarga, 0, ',', '.') }}</div>
            </div>
            <span class="stat-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
            </span>
        </div>

        <div class="card stat-card">
            <div>
                <div class="stat-label">Rentang Tanggal Data</div>
                <div class="stat-value stat-value-sm">{{ $rentangTanggal }}</div>
            </div>
            <span class="stat-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </span>
        </div>

        <div class="card stat-card">
            <div>
                <div class="stat-label">Komoditas Terisi</div>
                <div class="stat-value">{{ $jumlahKomoditas }}</div>
            </div>
            <span class="stat-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            </span>
        </div>

        <div class="card stat-card">
            <div>
                <div class="stat-label">Impor Selesai</div>
                <div class="stat-value">{{ $jumlahImpor }}</div>
            </div>
            <span class="stat-icon" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><polyline points="9 15 11 17 15 13"/></svg>
            </span>
        </div>
    </div>

    @include('partials.bmkg-weather-card', ['cuaca' => $cuaca ?? null])

    @if(!empty($statusPasar))
        <section class="card" style="margin-bottom: 20px;" aria-label="Status Setoran Data Pasar">
            <div class="page-head">
                <div>
                    <span class="eyebrow">Tracking Pemantauan Pasar</span>
                    <h3>Status Setoran Data Pasar ({{ ucfirst($jenis) }})</h3>
                </div>
                <a href="{{ route('arsip.index') }}" class="btn secondary">Buka Arsip Data</a>
            </div>

            <div class="market-track-grid">
                @foreach($statusPasar as $sp)
                    <div class="market-track-item">
                        <div class="market-track-top">
                            <strong>{{ $sp['nama'] }}</strong>
                            @if(!$sp['tanggal_terakhir'])
                                <span class="badge nonaktif">Belum Ada Data</span>
                            @elseif($sp['sudah_hari_ini'])
                                <span class="badge aktif">Update Hari Ini</span>
                            @else
                                <span class="badge sedang">Belum Setor Hari Ini</span>
                            @endif
                        </div>

                        <div class="market-track-meta">
                            @if($sp['tanggal_terakhir'])
                                <span>Setoran terakhir: <strong>{{ $sp['tanggal_terakhir'] }}</strong></span>
                                <span>Kelengkapan hari terakhir: <strong>{{ $sp['komoditas_terakhir'] }}/{{ $sp['total_komoditas'] }} komoditas</strong> &middot; Total {{ number_format($sp['total_baris'], 0, ',', '.') }} baris</span>
                            @else
                                <span>Belum ada data harga tersimpan untuk pasar ini.</span>
                            @endif
                        </div>

                        <div class="market-track-actions">
                            <a href="{{ route('arsip.index', ['market_id' => $sp['id']]) }}" class="btn secondary">Lihat Arsip</a>
                            @if(in_array(auth()->user()->role, ['admin', 'enumerator']))
                                <a href="{{ route('harga-manual.create') }}" class="btn">Input Harga</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="card">
        <div class="page-head">
            <div>
                <span class="eyebrow"><span class="pulse-dot" aria-hidden="true"></span> Deteksi Gejolak Aktif</span>
                <h3>Gejolak Terbaru (Maks. 10 Peringatan)</h3>
            </div>
            <a href="{{ route('peringatan.index') }}" class="btn secondary">Lihat Semua Peringatan</a>
        </div>

        @if(count($gejolakTerbaru))
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Komoditas</th>
                        <th>Pasar</th>
                        <th>Metode</th>
                        <th>Nilai</th>
                        <th>Tingkat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($gejolakTerbaru as $g)
                    <tr>
                        <td>{{ $g['tanggal_label'] }}</td>
                        <td><strong>{{ $g['commodity_nama'] }}</strong></td>
                        <td>{{ $g['market_nama'] }}</td>
                        <td>
                            <span class="badge metode">
                                {{ $g['metode'] === 'persen' ? 'Persen' : ($g['metode'] === 'zscore' ? 'Z-Score' : 'Isolation Forest') }}
                            </span>
                        </td>
                        <td>
                            @if($g['metode'] === 'persen')
                                {{ ($g['nilai'] > 0 ? '+' : '').number_format($g['nilai'], 1, ',', '.') }}%
                            @elseif($g['metode'] === 'zscore')
                                Z = {{ ($g['nilai'] > 0 ? '+' : '').number_format($g['nilai'], 2, ',', '.') }}
                            @else
                                {{ number_format($g['nilai'], 4, ',', '.') }}
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $g['tingkat'] === 'tinggi' ? 'tinggi' : 'sedang' }}">
                                {{ ucfirst($g['tingkat']) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('grafik.index', [
                                'market_id'    => $g['market_id'],
                                'commodity_id' => $g['commodity_id'],
                                'skala'        => 'harian',
                                'dari'         => $g['dari'],
                                'sampai'       => $g['sampai'],
                            ]) }}" class="btn">Lihat Grafik</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-state">
                <p>Belum ada gejolak harga terdeteksi pada mode ini.</p>
            </div>
        @endif
    </div>
@endif
@endsection
