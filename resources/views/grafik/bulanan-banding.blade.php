@extends('layouts.app')

@section('title', 'Banding Bulanan')

@section('content')
<div class="page-head">
    <h2>Perbandingan Bulan Ini vs Bulan Lalu ({{ ucfirst($jenis) }})</h2>
</div>

<div class="tabs">
    <a href="{{ route('grafik.index') }}" class="tab">Grafik Harga</a>
    <a href="{{ route('grafik.bulanan-banding') }}" class="tab aktif">Banding Bulanan</a>
    @if(in_array(auth()->user()->role, ['admin', 'pimpinan']))
        <a href="{{ route('grafik.selisih-telur') }}" class="tab">Selisih Produsen-Konsumen</a>
    @endif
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

        @if(count($daftarBulan))
            <select name="bulan">
                @foreach($daftarBulan as $ym => $label)
                    <option value="{{ $ym }}" @selected($ym === $bulan)>{{ $label }}</option>
                @endforeach
            </select>
        @endif

        <button type="submit">Tampilkan</button>
    </form>

    @if(count($baris))
        <div class="alert info">
            Pasar: <strong>{{ $pasar?->nama }}</strong> |
            Perbandingan: <strong>{{ $bulanLabel }}</strong> dibanding <strong>{{ $bulanLaluLabel }}</strong> |
            Komoditas bergejolak: <strong>{{ $jumlahGejolak }}</strong> dari {{ count($baris) }}.
        </div>

        <table>
            <thead>
                <tr>
                    <th>Komoditas</th>
                    <th>Satuan</th>
                    <th>Rata-Rata {{ $bulanLaluLabel }}</th>
                    <th>Rata-Rata {{ $bulanLabel }}</th>
                    <th>Selisih (Rp)</th>
                    <th>Perubahan (%)</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            @foreach($baris as $b)
                <tr>
                    <td>{{ $b['commodity']->nama }}</td>
                    <td>{{ $b['commodity']->satuan }}</td>
                    <td>
                        @if($b['avg_lalu'] !== null)
                            Rp{{ number_format($b['avg_lalu'], 0, ',', '.') }}
                            <span class="hint">({{ $b['hari_lalu'] }} hari)</span>
                        @else
                            <span class="hint">Bulan sebelumnya tidak punya data</span>
                        @endif
                    </td>
                    <td>
                        @if($b['avg_kini'] !== null)
                            Rp{{ number_format($b['avg_kini'], 0, ',', '.') }}
                            <span class="hint">({{ $b['hari_kini'] }} hari)</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($b['selisih_rp'] !== null)
                            {{ ($b['selisih_rp'] > 0 ? '+' : ($b['selisih_rp'] < 0 ? '-' : '')) }}Rp{{ number_format(abs($b['selisih_rp']), 0, ',', '.') }}
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($b['ubah'] !== null)
                            {{ ($b['ubah'] > 0 ? '+' : '').number_format($b['ubah'], 1, ',', '.') }}%
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @if($b['avg_lalu'] === null)
                            <span class="hint">-</span>
                        @elseif($b['tanda'] === 'naik')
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
    @else
        <div class="alert err">Belum ada data harga untuk pasar ini.</div>
    @endif
@endif
@endsection
