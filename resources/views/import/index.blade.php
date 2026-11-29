@extends('layouts.app')

@section('title', 'Riwayat Impor')

@section('content')
<div class="page-head">
    <h2>Riwayat Impor</h2>
    @if(in_array(auth()->user()->role, ['admin','enumerator']))
        <a href="{{ route('import.create') }}" class="btn">+ Impor Baru</a>
    @endif
</div>

<table>
    <thead>
        <tr>
            <th>Waktu</th>
            <th>Berkas</th>
            <th>Jenis</th>
            <th>Pasar</th>
            <th>Periode</th>
            <th>Harga</th>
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
                          onsubmit="return confirm('Batalkan impor ini? Harga yang dibuat oleh impor ini akan dihapus.')">
                        @csrf
                        <button type="submit">Batalkan</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="9">Belum ada riwayat impor.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
