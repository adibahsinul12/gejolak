@extends('layouts.app')

@section('title', 'Laporan Bulanan')

@section('content')
<div class="page-head">
    <h2>Laporan Bulanan Harga Pangan ({{ ucfirst($jenis) }})</h2>
    @if(!empty($baris))
        <div class="aksi no-print">
            <a href="{{ route('laporan.bulanan.ekspor', ['market_id' => $marketId, 'bulan' => $bulan]) }}" class="btn">Ekspor Excel (.xlsx)</a>
            <button type="button" class="secondary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    @endif
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <form method="GET" class="filter no-print">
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
            Bulan: <strong>{{ $bulanLabel }}</strong> |
            Total komoditas terisi: <strong>{{ count($baris) }}</strong>.
        </div>

        <table>
            <thead>
                <tr>
                    <th>Komoditas</th>
                    <th>Satuan</th>
                    <th>Hari Terisi</th>
                    <th>Rata-Rata (Rp)</th>
                    <th>Minimum (Rp)</th>
                    <th>Maksimum (Rp)</th>
                    <th>Peringatan</th>
                    <th>Daftar Alasan</th>
                </tr>
            </thead>
            <tbody>
            @foreach($baris as $b)
                <tr>
                    <td><strong>{{ $b['commodity']->nama }}</strong></td>
                    <td>{{ $b['commodity']->satuan }}</td>
                    <td>{{ $b['hari'] }}</td>
                    <td>Rp{{ number_format($b['rata'], 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($b['min'], 0, ',', '.') }}</td>
                    <td>Rp{{ number_format($b['maks'], 0, ',', '.') }}</td>
                    <td>{{ $b['jumlah_peringatan'] }}</td>
                    <td>
                        @if(count($b['alasan']))
                            <ul class="peringatan-list">
                                @foreach($b['alasan'] as $al)
                                    <li>{{ $al }}</li>
                                @endforeach
                            </ul>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @else
        <div class="alert err">Belum ada data harga untuk laporan bulan ini.</div>
    @endif
@endif
@endsection
