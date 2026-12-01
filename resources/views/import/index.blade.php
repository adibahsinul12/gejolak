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

<table>
    <thead>
        <tr>
            <th>Waktu</th>
            <th>Berkas</th>
            <th>Jenis</th>
            <th>Pasar</th>
            <th>Periode</th>
            <th>Harga Diimpor</th>
            <th>Harga Dimiliki</th>
            <th>Oleh</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    @forelse($imports as $i)
        <tr>
            <td>{{ $i->created_at->format('d-m-Y H:i') }}</td>
            <td>{{ $i->nama_file }}</td>
            <td>{{ ucfirst($i->jenis) }}</td>
            <td>{{ $i->market->nama }}</td>
            <td>{{ $i->periode_mulai?->format('d-m-Y') }} s.d. {{ $i->periode_akhir?->format('d-m-Y') }}</td>
            <td>{{ $i->jumlah_baris }}</td>
            <td>{{ $i->prices_count }}</td>
            <td>{{ $i->user->name }}</td>
            <td>
                @if($i->status === 'selesai')
                    <span class="badge aktif">Selesai</span>
                @else
                    <span class="badge nonaktif">Dibatalkan</span>
                @endif
            </td>
            <td class="aksi">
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
