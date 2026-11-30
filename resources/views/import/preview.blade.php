@extends('layouts.app')

@section('title', 'Pratinjau Impor')

@section('content')
<div class="card">
    <h2>Pratinjau Impor</h2>

    @if(!empty($peringatanPasar))
        <div class="alert err">
            <strong>Peringatan Validasi Pasar:</strong> {{ $peringatanPasar }}
        </div>
    @endif

    <table>
        <tr><th>Berkas</th><td>{{ $namaFile }}</td></tr>
        <tr><th>Jenis</th><td>{{ ucfirst($jenis) }}</td></tr>
        <tr><th>Pasar</th><td>{{ $pasar->nama }}</td></tr>
        <tr><th>Periode terbaca (pilihan awal)</th><td>{{ $hasil['ringkasan']['tanggal_awal'] ?? '-' }} sampai {{ $hasil['ringkasan']['tanggal_akhir'] ?? '-' }}</td></tr>
        <tr><th>Jumlah harga terbaca (pilihan awal)</th><td>{{ $hasil['ringkasan']['harga_terbaca'] }}</td></tr>
        <tr><th>Data yang sudah ada pada periode ini</th><td>{{ $sudahAda }} (akan diperbarui)</td></tr>
    </table>

    <form id="form-simpan" method="POST" action="{{ route('import.store') }}"
          onsubmit="this.querySelector('button[type=submit]').disabled = true;">
        @csrf

        <h3>Daftar Lembar dalam Berkas</h3>
        <p class="hint">Secara bawaan hanya lembar valid pertama yang dicentang untuk mencegah duplikasi dari lembar salinan (seperti "Laporan (2)" atau "Sheet1"). Centang lembar tambahan hanya jika memang berisi data berbeda.</p>

        <table>
            <thead>
                <tr>
                    <th>Impor lembar ini</th>
                    <th>Nama Lembar</th>
                    <th>Jumlah Hari</th>
                    <th>Rentang Tanggal</th>
                    <th>Jumlah Harga</th>
                    <th>Peringatan</th>
                </tr>
            </thead>
            <tbody>
            @foreach($hasil['lembar'] as $l)
                <tr>
                    <td>
                        @if($l['valid'] && $l['jumlah_harga'] > 0)
                            <input type="checkbox" name="lembar[]" value="{{ $l['nama_lembar'] }}"
                                   class="chk-inline" @checked($l['terpilih_default'])>
                        @else
                            <span class="badge nonaktif">Dilewati</span>
                        @endif
                    </td>
                    <td>{{ $l['nama_lembar_trim'] }}</td>
                    <td>{{ $l['jumlah_hari'] }}</td>
                    <td>
                        @if($l['tanggal_mulai'])
                            {{ $l['tanggal_mulai'] }} s.d. {{ $l['tanggal_akhir'] }}
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $l['jumlah_harga'] }}</td>
                    <td>
                        @if(count($l['daftar_peringatan']))
                            <ul class="peringatan-list">
                                @foreach($l['daftar_peringatan'] as $p)
                                    <li>{{ $p }}</li>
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

        <h3>Rincian per Komoditas (Pilihan Awal)</h3>
        <table>
            <thead><tr><th>Komoditas</th><th>Hari terisi</th></tr></thead>
            <tbody>
            @forelse($hasil['ringkasan']['per_komoditas'] as $id => $jumlah)
                <tr><td>{{ $komoditas[$id] ?? $id }}</td><td>{{ $jumlah }}</td></tr>
            @empty
                <tr><td colspan="2">Belum ada data pada lembar pilihan awal.</td></tr>
            @endforelse
            </tbody>
        </table>

        @if(count($hasil['tidak_dikenal']))
            <div class="alert info">
                <strong>Informasi — Kolom tidak dikenali (diabaikan):</strong>
                {{ implode(', ', $hasil['tidak_dikenal']) }}.
                Tambahkan sebagai alias di menu Komoditas bila kolom tersebut merupakan komoditas pangan.
            </div>
        @endif

        <h3>Contoh Data (10 Baris Pertama)</h3>
        <table>
            <thead><tr><th>Tanggal</th><th>Komoditas</th><th>Harga</th></tr></thead>
            <tbody>
            @forelse($contoh as $c)
                <tr>
                    <td>{{ $c['tanggal'] }}</td>
                    <td>{{ $komoditas[$c['commodity_id']] ?? $c['commodity_id'] }}</td>
                    <td>Rp{{ number_format($c['harga'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Tidak ada contoh data.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="aksi" style="margin-top: 16px;">
            <button type="submit">Simpan ke Database</button>
            <button type="submit" form="form-batal" class="secondary">Batal</button>
        </div>
    </form>

    <form id="form-batal" method="POST" action="{{ route('import.batal') }}">
        @csrf
    </form>
</div>
@endsection
