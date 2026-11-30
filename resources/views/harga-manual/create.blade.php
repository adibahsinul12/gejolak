@extends('layouts.app')

@section('title', 'Input Harga Manual')

@section('content')
<div class="page-head">
    <h2>Input Harga Manual Harian ({{ ucfirst($jenis) }})</h2>
</div>

<div class="tabs">
    <a href="{{ route('import.create') }}" class="tab">Impor Excel</a>
    <a href="{{ route('harga-manual.create') }}" class="tab aktif">Input Harga Manual</a>
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <div class="card">
        <p class="hint">Cadangan bila berkas Excel bermasalah. Kosongkan atau isi 0 untuk komoditas yang tidak memiliki harga pada tanggal ini.</p>

        <form method="GET" class="filter">
            <select name="market_id">
                @foreach($markets as $m)
                    <option value="{{ $m->id }}" @selected($m->id == $marketId)>{{ $m->nama }}</option>
                @endforeach
            </select>
            <input type="date" name="tanggal" value="{{ $tanggal }}" required>
            <button type="submit" class="secondary">Muat Data Tanggal</button>
        </form>

        <form method="POST" action="{{ route('harga-manual.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="hidden" name="market_id" value="{{ $marketId }}">
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">

            <table>
                <thead>
                    <tr>
                        <th>Komoditas</th>
                        <th>Satuan</th>
                        <th>Harga (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($commodities as $c)
                    <tr>
                        <td>{{ $c->nama }}</td>
                        <td>{{ $c->satuan }}</td>
                        <td style="max-width: 200px;">
                            <input type="number" step="1" min="0"
                                   name="harga[{{ $c->id }}]"
                                   value="{{ old("harga.{$c->id}", $existing[$c->id] ?? '') }}"
                                   placeholder="Kosongkan jika tidak ada"
                                   style="margin: 0;">
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            <div class="aksi" style="margin-top: 14px;">
                <button type="submit">Simpan Harga Manual</button>
            </div>
        </form>
    </div>
@endif
@endsection
