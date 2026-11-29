@extends('layouts.app')

@section('title', 'Pratinjau Impor')

@section('content')
<div class="card">
    <h2>Pratinjau Impor</h2>

    <table>
        <tr><th>Berkas</th><td>{{ $namaFile }}</td></tr>
        <tr><th>Jenis</th><td>{{ ucfirst($jenis) }}</td></tr>
        <tr><th>Pasar</th><td>{{ $pasar->nama }}</td></tr>
        <tr><th>Periode terbaca</th><td>{{ $hasil['ringkasan']['tanggal_awal'] }} sampai {{ $hasil['ringkasan']['tanggal_akhir'] }}</td></tr>
        <tr><th>Jumlah harga terbaca</th><td>{{ $hasil['ringkasan']['harga_terbaca'] }}</td></tr>
        <tr><th>Data yang sudah ada pada periode ini</th><td>{{ $sudahAda }} (akan diperbarui)</td></tr>
    </table>

    <h3>Rincian per komoditas</h3>
    <table>
        <thead><tr><th>Komoditas</th><th>Hari terisi</th></tr></thead>
        <tbody>
        @foreach($hasil['ringkasan']['per_komoditas'] as $id => $jumlah)
            <tr><td>{{ $komoditas[$id] ?? $id }}</td><td>{{ $jumlah }}</td></tr>
        @endforeach
        </tbody>
    </table>

    @if(count($hasil['tidak_dikenal']))
        <div class="alert err">
            <strong>Kolom tidak dikenali (berisi angka tetapi tidak cocok komoditas):</strong>
            {{ implode(', ', $hasil['tidak_dikenal']) }}.
            Tambahkan sebagai alias di menu Komoditas bila perlu.
        </div>
    @endif

    @foreach($hasil['peringatan'] as $p)
        <p>{{ $p }}</p>
    @endforeach

    <h3>Contoh data (10 baris pertama)</h3>
    <table>
        <thead><tr><th>Tanggal</th><th>Komoditas</th><th>Harga</th></tr></thead>
        <tbody>
        @foreach($contoh as $c)
            <tr>
                <td>{{ $c['tanggal'] }}</td>
                <td>{{ $komoditas[$c['commodity_id']] ?? $c['commodity_id'] }}</td>
                <td>Rp{{ number_format($c['harga'], 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="aksi">
        <form method="POST" action="{{ route('import.store') }}">
            @csrf
            <button type="submit">Simpan ke Database</button>
        </form>
        <form method="POST" action="{{ route('import.batal') }}">
            @csrf
            <button type="submit" class="secondary">Batal</button>
        </form>
    </div>
</div>
@endsection