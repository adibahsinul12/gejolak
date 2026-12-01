@extends('layouts.app')

@section('title', 'Harga Acuan HET/HAP')

@section('content')
<div class="page-head">
    <h2>Harga Acuan HET / HAP</h2>
</div>

<div class="card" style="margin-bottom: 18px;">
    <h3>Tambah Harga Acuan Baru</h3>
    <p class="hint">Nilai HET/HAP dikelola sepenuhnya oleh admin sesuai peraturan yang berlaku (tidak ditulis keras di kode).</p>

    <form method="POST" action="{{ route('admin.acuan.store') }}">
        @csrf
        <div class="filter" style="flex-wrap: wrap;">
            <select name="commodity_id" required>
                <option value="">- pilih komoditas -</option>
                @foreach($commodities as $c)
                    <option value="{{ $c->id }}" @selected(old('commodity_id') == $c->id)>{{ $c->nama }}</option>
                @endforeach
            </select>

            <select name="jenis" required>
                <option value="konsumen" @selected(old('jenis', 'konsumen') === 'konsumen')>Konsumen (HET)</option>
                <option value="produsen" @selected(old('jenis') === 'produsen')>Produsen (HAP)</option>
            </select>

            <input type="number" step="1" min="1" name="harga" value="{{ old('harga') }}" placeholder="Harga Acuan (Rp)" required>
            <input type="date" name="berlaku_mulai" value="{{ old('berlaku_mulai', now()->format('Y-m-d')) }}" required title="Berlaku mulai">
            <input type="date" name="berlaku_sampai" value="{{ old('berlaku_sampai') }}" title="Berlaku sampai (opsional)">
            <input type="text" name="keterangan" value="{{ old('keterangan') }}" placeholder="Dasar peraturan / keterangan" maxlength="255">
            <button type="submit">Simpan Acuan</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>Daftar Harga Acuan Tersimpan</h3>
    <table>
        <thead>
            <tr>
                <th>Komoditas</th>
                <th>Mode</th>
                <th>Harga Acuan (Rp)</th>
                <th>Berlaku Mulai</th>
                <th>Berlaku Sampai</th>
                <th>Keterangan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($acuan as $r)
            <tr>
                <td><strong>{{ $r->commodity?->nama ?? '-' }}</strong></td>
                <td><span class="badge info">{{ ucfirst($r->jenis) }}</span></td>
                <td>Rp{{ number_format($r->harga, 0, ',', '.') }}</td>
                <td>{{ $r->berlaku_mulai->format('d-m-Y') }}</td>
                <td>{{ $r->berlaku_sampai ? $r->berlaku_sampai->format('d-m-Y') : 'Masih berlaku' }}</td>
                <td>{{ $r->keterangan ?? '-' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.acuan.destroy', $r) }}"
                          data-confirm-title="Hapus Harga Acuan?"
                          data-confirm="Data harga acuan HET/HAP ini akan dihapus permanen dari daftar."
                          data-confirm-ok="Ya, Hapus">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="secondary">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7">Belum ada harga acuan HET/HAP yang dicatat.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
