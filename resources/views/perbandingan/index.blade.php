@extends('layouts.app')

@section('title', 'Perbandingan Metode')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow"><span class="pulse-dot" aria-hidden="true"></span> Evaluasi Multi-Metode &amp; ML</span>
        <h2>Perbandingan Metode Deteksi ({{ ucfirst($jenis) }})</h2>
    </div>
</div>

<p class="hint">
    Membandingkan hasil deteksi <strong>Persen Perubahan</strong>, <strong>Z-Score Bergulir</strong>, dan <strong>Isolation Forest (Python)</strong> secara berdampingan.
    Hasil model Python menjadi pembanding tambahan, bukan satu-satunya penentu.
</p>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <form method="GET" class="filter">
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

        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit">Tampilkan</button>
    </form>

    <div class="card" style="margin-bottom: 18px;">
        <h3>Ringkasan per Komoditas &amp; Pasar</h3>
        <table>
            <thead>
                <tr>
                    <th>Komoditas</th>
                    <th>Pasar</th>
                    <th>Persen</th>
                    <th>Z-Score</th>
                    <th>iForest</th>
                    <th>Persen &cap; Z-Score</th>
                    <th>Persen &cap; iForest</th>
                    <th>Z-Score &cap; iForest</th>
                    <th>Ketiganya</th>
                </tr>
            </thead>
            <tbody>
            @forelse($ringkasan as $r)
                <tr>
                    <td>{{ $r['commodity_nama'] }}</td>
                    <td>{{ $r['market_nama'] }}</td>
                    <td>{{ $r['persen'] }}</td>
                    <td>{{ $r['zscore'] }}</td>
                    <td>{{ $r['iforest'] }}</td>
                    <td>{{ $r['p_z'] }}</td>
                    <td>{{ $r['p_if'] }}</td>
                    <td>{{ $r['z_if'] }}</td>
                    <td><strong>{{ $r['ketiganya'] }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="9">Belum ada data peringatan untuk dibandingkan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($tampilKesesuaian)
        <div class="card" style="margin-bottom: 18px;">
            <h3>Kesesuaian Antar Pasar Konsumen</h3>
            <p class="hint">Indikator jumlah tanggal yang ditandai bergejolak secara bersamaan pada kedua pasar konsumen (seri harga antar pasar tetap terpisah).</p>
            <table>
                <thead>
                    <tr>
                        <th>Komoditas</th>
                        <th>Ditandai di Kedua Pasar (Hari Sama)</th>
                        <th>Total Tanggal Ditandai</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($kesesuaianPasar as $k)
                    <tr>
                        <td>{{ $k['commodity_nama'] }}</td>
                        <td><strong>{{ $k['tanggal_kedua_pasar'] }}</strong></td>
                        <td>{{ $k['total_tanggal_ditandai'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Belum ada peringatan pada pasar konsumen.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif

    <div class="card">
        <h3>Rincian Tanggal yang Ditandai</h3>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Komoditas</th>
                    <th>Pasar</th>
                    <th>Persen</th>
                    <th>Z-Score</th>
                    <th>Isolation Forest</th>
                    <th>Jumlah Metode</th>
                </tr>
            </thead>
            <tbody>
            @forelse($rincian as $r)
                <tr>
                    <td>{{ $r['tanggal_label'] }}</td>
                    <td>{{ $r['commodity_nama'] }}</td>
                    <td>{{ $r['market_nama'] }}</td>
                    <td>
                        @if($r['persen'])
                            <span class="badge {{ $r['persen']['tingkat'] }}">
                                {{ ($r['persen']['nilai'] > 0 ? '+' : '').number_format($r['persen']['nilai'], 1, ',', '.') }}%
                            </span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($r['zscore'])
                            <span class="badge {{ $r['zscore']['tingkat'] }}">
                                Z = {{ ($r['zscore']['nilai'] > 0 ? '+' : '').number_format($r['zscore']['nilai'], 2, ',', '.') }}
                            </span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($r['isolation_forest'])
                            <span class="badge {{ $r['isolation_forest']['tingkat'] }}">
                                {{ number_format($r['isolation_forest']['nilai'], 4, ',', '.') }}
                            </span>
                        @else
                            -
                        @endif
                    </td>
                    <td><strong>{{ $r['jumlah_metode'] }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada tanggal yang ditandai untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
