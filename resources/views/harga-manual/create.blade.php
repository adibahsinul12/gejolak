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
        <p class="hint">Kosongkan atau isi 0 untuk komoditas yang tidak memiliki harga pada tanggal ini. Format Rupiah &amp; peringatan salah ketik nol muncul otomatis saat mengetik.</p>

        <form method="GET" class="filter">
            <select name="market_id">
                @foreach($markets as $m)
                    <option value="{{ $m->id }}" @selected($m->id == $marketId)>{{ $m->nama }}</option>
                @endforeach
            </select>
            <input type="date" name="tanggal" value="{{ $tanggal }}" required>
            <button type="submit" class="secondary">Muat Data Tanggal</button>
            @if(auth()->user()->role === 'enumerator')
                <button type="button" class="secondary" data-open-uac>Bantu Isi Pasar Lain (Darurat)</button>
            @endif
        </form>

        <form method="POST" action="{{ route('harga-manual.store') }}" id="form-harga-manual">
            @csrf
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="hidden" name="market_id" value="{{ $marketId }}">
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">

            <div style="max-width: 420px; margin-bottom: 12px;">
                <label for="input_nama_toko">Nama Toko / Pedagang Sumber Harga (Opsional)</label>
                <input id="input_nama_toko" type="text" name="nama_toko" list="daftar-toko-pasar"
                       value="{{ old('nama_toko', $existingToko ?? '') }}"
                       maxlength="120"
                       placeholder="Ketik atau pilih toko (mis. Toko Sumber Jaya)"
                       style="margin: 2px 0 4px;">
                <datalist id="daftar-toko-pasar">
                    @foreach(($daftarToko ?? collect()) as $tk)
                        <option value="{{ $tk }}">
                    @endforeach
                </datalist>
                <span class="hint">Huruf besar/kecil dan spasi dirapikan otomatis oleh sistem.</span>
            </div>

            @if(!empty($terakhir))
                <div class="aksi" style="margin-bottom: 12px;">
                    <button type="button" class="secondary" id="btn-salin-terakhir">
                        Isi Otomatis dari Harga Terakhir
                    </button>
                    <span class="hint">Mengisi kolom yang masih kosong dengan harga catatan terakhir, lalu Anda tinggal ubah komoditas yang berubah.</span>
                </div>
            @endif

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
                    @php
                        $ref = $terakhir[$c->id] ?? null;
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $c->nama }}</strong>
                            @if($ref)
                                <span class="hint" style="display: block;">
                                    Terakhir: Rp{{ number_format($ref['harga'], 0, ',', '.') }} ({{ $ref['tanggal'] }})
                                </span>
                            @endif
                        </td>
                        <td>{{ $c->satuan }}</td>
                        <td style="min-width: 190px; max-width: 240px;">
                            <input type="number" step="1" min="0"
                                   class="input-harga-manual"
                                   name="harga[{{ $c->id }}]"
                                   value="{{ old("harga.{$c->id}", $existing[$c->id] ?? '') }}"
                                   data-last-price="{{ $ref ? (int) round($ref['harga']) : '' }}"
                                   placeholder="Kosongkan jika tidak ada"
                                   style="margin: 0;">
                            <div class="harga-preview hint" style="margin-top: 3px;"></div>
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

    <script>
    (function () {
        var fmt = new Intl.NumberFormat('id-ID');
        var inputs = document.querySelectorAll('.input-harga-manual');

        function perbaruiPratinjau(inp) {
            var box = inp.parentElement ? inp.parentElement.querySelector('.harga-preview') : null;
            if (!box) return;
            var val = parseFloat(inp.value);
            if (!val || val <= 0) {
                box.textContent = '';
                box.style.color = '';
                return;
            }

            var teks = 'Rp' + fmt.format(Math.round(val));
            var last = parseFloat(inp.dataset.lastPrice || '0');
            if (last > 0 && Math.abs(val - last) / last >= 0.5) {
                box.textContent = teks + ' — Periksa angka (jauh dari terakhir Rp' + fmt.format(Math.round(last)) + ')';
                box.style.color = 'var(--warna-bahaya-teks)';
            } else {
                box.textContent = teks;
                box.style.color = 'var(--warna-utama)';
            }
        }

        inputs.forEach(function (inp) {
            perbaruiPratinjau(inp);
            inp.addEventListener('input', function () { perbaruiPratinjau(inp); });
        });

        var btnSalin = document.getElementById('btn-salin-terakhir');
        if (btnSalin) {
            btnSalin.addEventListener('click', function () {
                var terisi = 0;
                inputs.forEach(function (inp) {
                    var last = inp.dataset.lastPrice;
                    if (last && (!inp.value || Number(inp.value) <= 0)) {
                        inp.value = last;
                        perbaruiPratinjau(inp);
                        terisi++;
                    }
                });
                if (terisi === 0 && window.harpaAlert) {
                    window.harpaAlert({
                        title: 'Sudah Terisi',
                        message: 'Semua kolom komoditas yang memiliki harga terakhir sudah terisi.',
                        tone: 'info'
                    });
                }
            });
        }
    })();
    </script>
@endif
@endsection
