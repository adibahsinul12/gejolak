@extends('layouts.app')

@section('title', 'Impor Data Harga')

@section('content')
<div class="card">
    <h2>Impor Data Harga ({{ ucfirst($jenis) }})</h2>
    <p>Unggah berkas rekap harga (.xls atau .xlsx). Setelah itu Anda dapat memeriksa pratinjau sebelum data disimpan.</p>

    <form method="POST" action="{{ route('import.preview') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="jenis" value="{{ $jenis }}">

        <label>Pasar</label>
        <select name="market_id" required>
            <option value="">- pilih pasar -</option>
            @foreach($markets as $m)
                <option value="{{ $m->id }}" @selected(old('market_id') == $m->id)>{{ $m->nama }}</option>
            @endforeach
        </select>

        <label>Berkas rekap (.xls / .xlsx)</label>
        <input type="file" name="berkas" accept=".xls,.xlsx" required>

        <button type="submit">Lihat Pratinjau</button>
    </form>
</div>
@endsection