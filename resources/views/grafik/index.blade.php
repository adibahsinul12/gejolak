@extends('layouts.app')

@section('title', 'Grafik Harga')

@section('content')
<div class="page-head">
    <h2>Grafik Harga ({{ ucfirst($jenis) }})</h2>
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <form method="GET" class="filter">
        <select name="market_id">
            @foreach($markets as $m)
                <option value="{{ $m->id }}" @selected($m->id == $marketId)>{{ $m->nama }}</option>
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

    @if(count($baris))
        <div class="card chart-box">
            <canvas id="grafik"></canvas>
        </div>

        <p>
            Ambang gejolak: <strong>{{ $ambang }}%</strong> perubahan dibanding periode sebelumnya
            @if($skala === 'harian')
                (maksimal jeda <strong>{{ $jedaMaks }} hari</strong>).
            @else
                .
            @endif
            Titik <span class="tanda-naik">merah</span> = kenaikan, titik <span class="tanda-turun">oranye</span> = penurunan di atas ambang.
            Periode bergejolak: <strong>{{ $jumlahTanda }}</strong> dari {{ count($baris) }}.
        </p>

        <table>
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Harga Rata-Rata</th>
                    <th>Perubahan</th>
                    <th>Selisih Hari</th>
                    <th>Tanda</th>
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
                        @if($b['tanda'] === 'naik')<span class="tanda-naik">Naik</span>@endif
                        @if($b['tanda'] === 'turun')<span class="tanda-turun">Turun</span>@endif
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
            const warna  = tanda.map(t => t === 'naik' ? '#c0392b' : (t === 'turun' ? '#e67e22' : '#1e3a5f'));

            new Chart(document.getElementById('grafik'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: @json(($komoditas?->nama ?? 'Harga') . ' (Rp)'),
                        data: nilai,
                        borderColor: '#1e3a5f',
                        backgroundColor: '#1e3a5f',
                        pointBackgroundColor: warna,
                        pointBorderColor: warna,
                        pointRadius: tanda.map(t => t ? 6 : 3),
                        tension: 0.2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: false } }
                }
            });
        </script>
    @else
        <div class="alert err">Belum ada data harga untuk pilihan ini. Impor data terlebih dahulu atau ubah filter.</div>
    @endif
@endif
@endsection
