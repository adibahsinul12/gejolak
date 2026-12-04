@extends('layouts.app')

@section('title', 'Selisih Harga Produsen vs Konsumen')

@section('content')
<div class="page-head">
    <h2>Selisih Harga Produsen vs Konsumen</h2>
</div>

<div class="tabs">
    <a href="{{ route('grafik.index') }}" class="tab">Grafik Harga</a>
    <a href="{{ route('grafik.bulanan-banding') }}" class="tab">Banding Bulanan</a>
    <a href="{{ route('grafik.selisih-telur') }}" class="tab aktif">Selisih Produsen-Konsumen</a>
</div>

<form method="GET" class="filter" style="flex-wrap: wrap;">
    <select name="pasangan">
        @foreach($daftarPasangan as $key => $info)
            <option value="{{ $key }}" @selected($key === $pasanganKey)>{{ $info['label'] }}</option>
        @endforeach
    </select>
    <select name="market_id">
        @foreach($marketsKonsumen as $m)
            <option value="{{ $m->id }}" @selected($m->id == $marketId)>{{ $m->nama }}</option>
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
        <canvas id="grafikSelisih"></canvas>
    </div>

    <p class="hint">
        Membandingkan <strong>{{ $pasanganAktif['label'] ?? '-' }}</strong> tingkat <strong>{{ $pasarProdusen?->nama ?? 'Produsen' }}</strong>
        terhadap <strong>{{ $pasarKonsumen?->nama ?? 'Pasar Konsumen' }}</strong>. Margin = Harga Konsumen &minus; Harga Produsen.
    </p>

    <table>
        <thead>
            <tr>
                <th>Periode</th>
                <th>Harga Produsen (Rp)</th>
                <th>Harga {{ $pasarKonsumen?->nama ?? 'Konsumen' }} (Rp)</th>
                <th>Selisih / Margin (Rp)</th>
                <th>Margin (%)</th>
            </tr>
        </thead>
        <tbody>
        @foreach($baris as $b)
            <tr>
                <td>{{ $b['label'] }}</td>
                <td>{{ $b['harga_produsen'] !== null ? 'Rp'.number_format($b['harga_produsen'], 0, ',', '.') : '-' }}</td>
                <td>{{ $b['harga_konsumen'] !== null ? 'Rp'.number_format($b['harga_konsumen'], 0, ',', '.') : '-' }}</td>
                <td>
                    @if($b['selisih_rp'] !== null)
                        {{ ($b['selisih_rp'] > 0 ? '+' : ($b['selisih_rp'] < 0 ? '-' : '')) }}Rp{{ number_format(abs($b['selisih_rp']), 0, ',', '.') }}
                    @else
                        -
                    @endif
                </td>
                <td>
                    @if($b['margin_pct'] !== null)
                        {{ ($b['margin_pct'] > 0 ? '+' : '').number_format($b['margin_pct'], 1, ',', '.') }}%
                    @else
                        -
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <script src="{{ asset('js/chart.umd.js') }}"></script>
    <script>
        new Chart(document.getElementById('grafikSelisih'), {
            type: 'line',
            data: {
                labels: @json($labels),
                datasets: [
                    {
                        label: @json(($pasarProdusen?->nama ?? 'Produsen') . ' (Rp)'),
                        data: @json($nilaiProdusen),
                        borderColor: '#1e3a5f',
                        backgroundColor: '#1e3a5f',
                        spanGaps: true,
                        tension: 0.2
                    },
                    {
                        label: @json(($pasarKonsumen?->nama ?? 'Konsumen') . ' (Rp)'),
                        data: @json($nilaiKonsumen),
                        borderColor: '#0f766e',
                        backgroundColor: '#0f766e',
                        spanGaps: true,
                        tension: 0.2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (c) => c.dataset.label + ': Rp' + Number(c.parsed.y).toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            autoSkip: true,
                            maxTicksLimit: 10,
                            maxRotation: 0,
                            minRotation: 0
                        }
                    },
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: (v) => 'Rp' + Number(v).toLocaleString('id-ID')
                        }
                    }
                }
            }
        });
    </script>
@else
    <div class="alert err">Belum ada data harga untuk perbandingan {{ $pasanganAktif['label'] ?? 'komoditas' }} ini.</div>
@endif
@endsection
