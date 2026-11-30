@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="page-head">
    <h2>Dashboard Ringkasan ({{ ucfirst($jenis) }})</h2>
    <div class="aksi">
        @if(in_array(auth()->user()->role, ['admin', 'enumerator']) && empty($tanpaPasar))
            <a href="{{ route('import.create') }}" class="btn">Impor Data Excel</a>
        @endif
        <a href="{{ route('grafik.index') }}" class="btn secondary">Grafik Harga</a>
        <a href="{{ route('peringatan.index') }}" class="btn secondary">Peringatan</a>
        <a href="{{ route('import.index') }}" class="btn secondary">Riwayat Impor</a>
    </div>
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <div class="stat-grid">
        <div class="card stat-card">
            <div class="stat-label">Data Harga Tersimpan</div>
            <div class="stat-value">{{ number_format($jumlahHarga, 0, ',', '.') }}</div>
        </div>
        <div class="card stat-card">
            <div class="stat-label">Rentang Tanggal Data</div>
            <div class="stat-value stat-value-sm">{{ $rentangTanggal }}</div>
        </div>
        <div class="card stat-card">
            <div class="stat-label">Komoditas Terisi</div>
            <div class="stat-value">{{ $jumlahKomoditas }}</div>
        </div>
        <div class="card stat-card">
            <div class="stat-label">Impor Selesai</div>
            <div class="stat-value">{{ $jumlahImpor }}</div>
        </div>
    </div>

    <div class="card">
        <div class="page-head">
            <h3>Gejolak Terbaru (Maks. 10 Peringatan)</h3>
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
                        <td>{{ $g['commodity_nama'] }}</td>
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
            <p class="hint">Belum ada gejolak harga terdeteksi pada mode ini.</p>
        @endif
    </div>
@endif
@endsection
