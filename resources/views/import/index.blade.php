@extends('layouts.app')

@section('title', 'Riwayat Impor')

@section('content')
<div class="page-head">
    <h2>Riwayat Impor</h2>
    @if(in_array(auth()->user()->role, ['admin','enumerator']))
        <a href="{{ route('import.create') }}" class="btn">+ Impor Baru</a>
    @endif
</div>

<div class="tabs">
    <a href="{{ route('import.index') }}" class="tab aktif">Riwayat Impor</a>
    <a href="{{ route('arsip.index') }}" class="tab">Arsip Data Harga</a>
</div>

<p class="hint">
    Catatan: Harga yang diperbarui oleh impor lebih baru berpindah kepemilikan ke impor terakhir.
    Membatalkan impor hanya menghapus data pada kolom <strong>Harga dimiliki</strong>.
</p>

@php
    $bulanSingkat = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
@endphp

<div class="table-wrap">
<table class="table-import-riwayat">
    <thead>
        <tr>
            <th>Waktu</th>
            <th>Berkas</th>
            <th>Jenis</th>
            <th>Pasar</th>
            <th>Periode</th>
            <th title="Jumlah harga yang diimpor">Diimpor</th>
            <th title="Jumlah harga yang masih dimiliki impor ini">Dimiliki</th>
            <th>Oleh</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    @forelse($imports as $i)
        @php
            $mulai = $i->periode_mulai;
            $akhir = $i->periode_akhir;
            if ($mulai && $akhir) {
                $mTeks = $mulai->format('d').' '.$bulanSingkat[$mulai->month].($mulai->year !== $akhir->year ? ' '.$mulai->year : '');
                $aTeks = $akhir->format('d').' '.$bulanSingkat[$akhir->month].' '.$akhir->year;
                $periodeTeks = $mTeks.' – '.$aTeks;
            } elseif ($mulai) {
                $periodeTeks = $mulai->format('d').' '.$bulanSingkat[$mulai->month].' '.$mulai->year;
            } else {
                $periodeTeks = '-';
            }
        @endphp
        <tr>
            <td class="col-nowrap">{{ $i->created_at->format('d-m-Y H:i') }}</td>
            <td class="col-berkas" title="{{ $i->nama_file }}">{{ $i->nama_file }}</td>
            <td>{{ ucfirst($i->jenis) }}</td>
            <td>{{ $i->market->nama }}</td>
            <td class="col-nowrap">{{ $periodeTeks }}</td>
            <td>{{ number_format($i->jumlah_baris, 0, ',', '.') }}</td>
            <td>{{ number_format($i->prices_count, 0, ',', '.') }}</td>
            <td>{{ $i->user->name }}</td>
            <td>
                @if($i->status === 'selesai')
                    <span class="badge aktif">Selesai</span>
                @else
                    <span class="badge nonaktif">Dibatalkan</span>
                @endif
            </td>
            <td class="aksi col-nowrap">
                @if($i->status === 'selesai' && in_array(auth()->user()->role, ['admin','enumerator']))
                    <form method="POST" action="{{ route('import.undo', $i) }}"
                          data-confirm-title="Batalkan Impor?"
                          data-confirm="Batalkan impor ini? {{ $i->prices_count }} data harga yang masih dimiliki impor ini akan dihapus dan dicatat pada audit."
                          data-confirm-ok="Ya, Batalkan Impor">
                        @csrf
                        <button type="submit">Batalkan</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="10">Belum ada riwayat impor.</td></tr>
    @endforelse
    </tbody>
</table>
</div>

@if($imports->hasPages())
    <div class="pager">
        @if($imports->onFirstPage())
            <span class="btn secondary disabled">Sebelumnya</span>
        @else
            <a href="{{ $imports->previousPageUrl() }}" class="btn secondary">Sebelumnya</a>
        @endif
        <span class="hint">Halaman {{ $imports->currentPage() }} dari {{ $imports->lastPage() }} ({{ $imports->total() }} riwayat)</span>
        @if($imports->hasMorePages())
            <a href="{{ $imports->nextPageUrl() }}" class="btn secondary">Berikutnya</a>
        @else
            <span class="btn secondary disabled">Berikutnya</span>
        @endif
    </div>
@endif
@endsection
