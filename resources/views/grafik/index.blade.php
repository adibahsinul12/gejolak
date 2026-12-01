@extends('layouts.app')

@section('title', 'Grafik Harga')

@section('content')
<div class="page-head">
    <h2>Grafik Harga ({{ ucfirst($jenis) }})</h2>
</div>

<div class="tabs">
    <a href="{{ route('grafik.index') }}" class="tab aktif">Grafik Harga</a>
    <a href="{{ route('grafik.bulanan-banding') }}" class="tab">Banding Bulanan</a>
    @if(in_array(auth()->user()->role, ['admin', 'pimpinan']))
        <a href="{{ route('grafik.selisih-telur') }}" class="tab">Selisih Produsen-Konsumen</a>
    @endif
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <form method="GET" class="filter">
        <select name="market_id">
            @if(!empty($bisaBanding))
                <option value="semua" @selected(!empty($bandingPasar))>Bandingkan Semua Pasar ({{ $markets->count() }} Pasar)</option>
            @endif
            @foreach($markets as $m)
                <option value="{{ $m->id }}" @selected(!($bandingPasar ?? false) && $m->id == $marketId)>{{ $m->nama }}</option>
            @endforeach
        </select>
        <select name="commodity_id">
            @foreach($commodities as $c)
                <option value="{{ $c->id }}" @selected($c->id == $commodityId)>{{ $c->nama }}</option>
            @endforeach
        </select>
        <select name="skala">
            @foreach(['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $k => $v)
                <option value="{{ $k }}" @selected($skala === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit">Tampilkan</button>
    </form>

    @if(!empty($bandingPasar))
        @if(count($labels))
            <div class="card chart-box">
                <canvas id="grafik"></canvas>
            </div>

            <p class="hint">
                Menampilkan <strong>{{ $komoditas?->nama }}</strong> pada {{ $markets->count() }} pasar dalam satu grafik (deteksi gejolak tetap dihitung terpisah per pasar).
                Titik <span class="tanda-naik">merah</span> = kenaikan, titik <span class="tanda-turun">oranye</span> = penurunan di atas ambang.
            </p>

            <table>
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>{{ $markets->values()->get(0)?->nama ?? 'Pasar 1' }} (Rp)</th>
                        <th>{{ $markets->values()->get(1)?->nama ?? 'Pasar 2' }} (Rp)</th>
                        <th>Selisih Antar Pasar</th>
                        <th>Rata-Rata Kota (Tampilan Saja)</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($barisBanding as $b)
                    <tr>
                        <td>{{ $b['label'] }}</td>
                        <td>{{ $b['harga_1'] !== null ? 'Rp'.number_format($b['harga_1'], 0, ',', '.') : '-' }}</td>
                        <td>{{ $b['harga_2'] !== null ? 'Rp'.number_format($b['harga_2'], 0, ',', '.') : '-' }}</td>
                        <td>
                            @if($b['selisih_rp'] !== null)
                                {{ ($b['selisih_rp'] > 0 ? '+' : ($b['selisih_rp'] < 0 ? '-' : '')) }}Rp{{ number_format(abs($b['selisih_rp']), 0, ',', '.') }}
                                @if($b['selisih_pct'] !== null)
                                    ({{ ($b['selisih_pct'] > 0 ? '+' : '').number_format($b['selisih_pct'], 1, ',', '.') }}%)
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $b['rata_kota'] !== null ? 'Rp'.number_format($b['rata_kota'], 0, ',', '.') : '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            <script src="{{ asset('js/chart.umd.js') }}"></script>
            <script>
                const labels = @json($labels);
                const rawSets = @json($datasetsBanding);
                const datasets = rawSets.map(s => ({
                    label: s.label,
                    data: s.data,
                    borderColor: s.borderColor,
                    backgroundColor: s.borderColor,
                    borderDash: s.dashed ? [6, 6] : [],
                    pointBackgroundColor: s.pointColors,
                    pointBorderColor: s.pointColors,
                    pointRadius: s.pointRadius,
                    spanGaps: true,
                    tension: 0.2
                }));

                new Chart(document.getElementById('grafik'), {
                    type: 'line',
                    data: { labels: labels, datasets: datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: false } }
                    }
                });
            </script>
        @else
            <div class="alert err">Belum ada data harga untuk pilihan ini.</div>
        @endif
    @elseif(count($baris))
        <div class="card chart-box">
            <canvas id="grafik"></canvas>
        </div>

        <p>
            @if($ambang !== null)
                Ambang gejolak aktif: <strong>{{ number_format($ambang, 1, ',', '.') }}%</strong> perubahan dibanding periode sebelumnya
                @if($skala === 'harian')
                    (aturan jeda maksimal <strong>{{ $jedaMaks }} hari</strong> — lonjakan lintas jeda lebih panjang tidak ditandai).
                @else
                    .
                @endif
            @else
                Ambang gejolak untuk komoditas ini sedang <strong>nonaktif</strong>.
            @endif
            Titik <span class="tanda-naik">merah</span> = kenaikan, titik <span class="tanda-turun">oranye</span> = penurunan di atas ambang.
            Periode bergejolak: <strong>{{ $jumlahTanda }}</strong> dari {{ count($baris) }}.
        </p>

        @if(!empty($acuanPerwali))
            <p class="hint">
                Garis putus-putus ungu: <strong>Acuan +25% dari rata-rata periode tampil (Rp{{ number_format($acuanPerwali, 0, ',', '.') }})</strong>
                sebagai garis bantu acuan Perwali Singkawang 36/2024 (bukan pengganti ambang komoditas).
            </p>
        @endif

        <table>
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Harga Rata-Rata (Rp)</th>
                    <th>Perubahan (%)</th>
                    <th>Selisih Hari</th>
                    <th>Status/Tanda</th>
                </tr>
            </thead>
            <tbody>
            @foreach($baris as $b)
                <tr>
                    <td>{{ $b['label'] }}</td>
                    <td>Rp{{ number_format($b['rata'], 0, ',', '.') }}</td>
                    <td>{{ $b['ubah'] === null ? '-' : ($b['ubah'] > 0 ? '+' : '').number_format($b['ubah'], 1, ',', '.').'%' }}</td>
                    <td>{{ $b['selisih_hari'] !== null ? $b['selisih_hari'].' hari' : '-' }}</td>
                    <td>
                        @if($b['tanda'] === 'naik')
                            <span class="tanda-naik">Naik</span>
                        @elseif($b['tanda'] === 'turun')
                            <span class="tanda-turun">Turun</span>
                        @else
                            <span class="tanda-normal">Normal</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <script src="{{ asset('js/chart.umd.js') }}"></script>
        <script>
            const labels = @json($labels);
            const nilai  = @json($nilai);
            const tanda  = @json($tanda);
            const warna  = tanda.map(t => t === 'naik' ? '#dc2626' : (t === 'turun' ? '#ea580c' : '#1e3a5f'));
            const acuanPerwali = @json($acuanPerwali ?? null);

            const datasets = [{
                label: @json(($komoditas?->nama ?? 'Harga') . ' (Rp)'),
                data: nilai,
                borderColor: '#1e3a5f',
                backgroundColor: '#1e3a5f',
                pointBackgroundColor: warna,
                pointBorderColor: warna,
                pointRadius: tanda.map(t => t ? 6 : 3),
                tension: 0.2
            }];

            if (acuanPerwali !== null) {
                datasets.push({
                    label: 'Acuan +25% Perwali 36/2024 (Rp)',
                    data: labels.map(() => acuanPerwali),
                    borderColor: '#7c3aed',
                    borderDash: [6, 6],
                    pointRadius: 0,
                    fill: false,
                    tension: 0
                });
            }

            new Chart(document.getElementById('grafik'), {
                type: 'line',
                data: { labels: labels, datasets: datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: false } }
                }
            });
        </script>
    @else
        <div class="alert err">Belum ada data harga untuk pilihan ini.</div>
    @endif
@endif
@endsection
