@extends('layouts.app')

@section('title', 'Stok Akhir Bulan')

@section('content')
<div class="page-head">
    <h2>Stok Akhir Bulan (Mode Produsen)</h2>
</div>

@if($jenis !== 'produsen')
    <div class="alert info">
        Pencatatan stok akhir bulan khusus untuk mode <strong>Produsen</strong>.
        Silakan ubah mode di kanan atas ke <strong>Produsen</strong> untuk melihat atau mencatat stok.
    </div>
@else
    <form method="GET" class="filter">
        <label style="margin: 0;">Bulan:</label>
        <input type="month" name="bulan" value="{{ $bulan }}" required>
        <button type="submit">Tampilkan</button>
    </form>

    <div class="card" style="margin-bottom: 18px;">
        <h3>Catatan Stok Bulan {{ $bulan }}</h3>

        @if($bolehInput)
            <form method="POST" action="{{ route('stok.store') }}">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan }}">
        @endif

        <table>
            <thead>
                <tr>
                    <th>Komoditas</th>
                    <th>Jumlah Stok</th>
                    <th>Satuan</th>
                    <th>Catatan</th>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>
            <tbody>
            @foreach($komoditasStok as $c)
                @php $rec = $records->get($c->id); @endphp
                <tr>
                    <td><strong>{{ $c->nama }}</strong></td>
                    <td style="max-width: 150px;">
                        @if($bolehInput)
                            <input type="number" step="0.01" min="0"
                                   name="stok[{{ $c->id }}][jumlah]"
                                   value="{{ $rec?->jumlah }}"
                                   placeholder="0" style="margin: 0;">
                        @else
                            {{ $rec ? number_format($rec->jumlah, 2, ',', '.') : '-' }}
                        @endif
                    </td>
                    <td style="max-width: 110px;">
                        @if($bolehInput)
                            <input type="text" name="stok[{{ $c->id }}][satuan]"
                                   value="{{ $rec?->satuan ?? $c->satuan }}" style="margin: 0;">
                        @else
                            {{ $rec?->satuan ?? $c->satuan }}
                        @endif
                    </td>
                    <td>
                        @if($bolehInput)
                            <input type="text" name="stok[{{ $c->id }}][catatan]"
                                   value="{{ $rec?->catatan }}" placeholder="Opsional" style="margin: 0;">
                        @else
                            {{ $rec?->catatan ?? '-' }}
                        @endif
                    </td>
                    <td>{{ $rec?->user?->name ?? '-' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        @if($bolehInput)
                <div class="aksi" style="margin-top: 14px;">
                    <button type="submit">Simpan Stok Akhir Bulan</button>
                </div>
            </form>
        @endif
    </div>

    <div class="card" style="margin-bottom: 18px;">
        <h3>Riwayat Stok Akhir Bulan</h3>
        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Komoditas</th>
                    <th>Jumlah</th>
                    <th>Satuan</th>
                    <th>Catatan</th>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>
            <tbody>
            @forelse($riwayatStok as $rs)
                <tr>
                    <td>{{ $rs->bulan }}</td>
                    <td>{{ $rs->commodity?->nama ?? '-' }}</td>
                    <td>{{ number_format($rs->jumlah, 2, ',', '.') }}</td>
                    <td>{{ $rs->satuan }}</td>
                    <td>{{ $rs->catatan ?? '-' }}</td>
                    <td>{{ $rs->user?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada riwayat stok akhir bulan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if(auth()->user()->isAdmin())
        <div class="card">
            <details>
                <summary class="btn secondary">Atur Daftar Komoditas Stok (Admin)</summary>
                <form method="POST" action="{{ route('stok.komoditas') }}" style="margin-top: 12px;">
                    @csrf
                    <p class="hint">Centang komoditas yang ingin dimunculkan pada formulir stok akhir bulan:</p>
                    <div class="stok-grid">
                        @foreach($semuaKomoditas as $k)
                            <label class="checkline" style="margin: 0;">
                                <input type="checkbox" name="commodity_ids[]" value="{{ $k->id }}" @checked($k->untuk_stok)>
                                <span>{{ $k->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="aksi" style="margin-top: 12px;">
                        <button type="submit">Simpan Daftar Komoditas Stok</button>
                    </div>
                </form>
            </details>
        </div>
    @endif
@endif
@endsection
