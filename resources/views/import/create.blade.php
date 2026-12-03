@extends('layouts.app')

@section('title', 'Impor Data Harga')

@section('content')
<div class="card">
    <h2>Impor Data Harga ({{ ucfirst($jenis) }})</h2>

    <div class="tabs">
        <a href="{{ route('import.create') }}" class="tab aktif">Impor Excel</a>
        <a href="{{ route('harga-manual.create') }}" class="tab">Input Harga Manual</a>
    </div>

    @if(!empty($tanpaPasar))
        <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
    @else
        <p>Unggah berkas rekap harga (.xls atau .xlsx, maks 10 MB). Setelah itu Anda dapat memilih lembar dan memeriksa pratinjau sebelum data disimpan.</p>

        <form method="POST" action="{{ route('import.preview') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="jenis" value="{{ $jenis }}">

            <label>Pasar</label>
            <select name="market_id" required>
                @if(count($markets) > 1)
                    <option value="">- pilih pasar -</option>
                @endif
                @foreach($markets as $m)
                    <option value="{{ $m->id }}" @selected(old('market_id') == $m->id || count($markets) === 1)>{{ $m->nama }}</option>
                @endforeach
            </select>

            <label>Berkas rekap (.xls / .xlsx)</label>
            <input type="file" name="berkas" accept=".xls,.xlsx" required>

            <div class="aksi">
                <button type="submit">Lihat Pratinjau</button>
                @if(auth()->user()->role === 'enumerator')
                    <button type="button" class="secondary" data-open-uac>Bantu Impor Pasar Lain (Darurat)</button>
                @endif
            </div>
        </form>
    @endif
</div>
@endsection
