@extends('layouts.app')

@section('title', 'Pengaturan Ambang & Parameter Deteksi')

@section('content')
<div class="page-head">
    <h2>Pengaturan Ambang Gejolak &amp; Parameter Deteksi</h2>
</div>

<div class="card">
    <p class="hint">
        Atur persentase perubahan harga minimal (0,5% s.d. 100%) per komoditas dipantau, jendela Z-Score bergulir (7 atau 14 hari),
        serta parameter model Isolation Forest.
    </p>

    <form method="POST" action="{{ route('admin.ambang.update') }}">
        @csrf

        <h3>1. Ambang Persentase Perubahan per Komoditas</h3>
        <table>
            <thead>
                <tr>
                    <th>Komoditas</th>
                    <th>Mode</th>
                    <th>Ambang Perubahan (%)</th>
                    <th>Status Aktif</th>
                </tr>
            </thead>
            <tbody>
            @forelse($commodities as $c)
                @php
                    $persen = old("ambang.{$c->id}.persen", $c->threshold?->persen ?? config('harpa.ambang.'.$c->nama, config('harpa.ambang_default', 10)));
                    $aktif  = $c->threshold ? $c->threshold->aktif : true;
                @endphp
                <tr>
                    <td><strong>{{ $c->nama }}</strong></td>
                    <td>
                        @if($c->untuk_produsen)
                            <span class="badge info">Produsen</span>
                        @endif
                        @if($c->untuk_konsumen)
                            <span class="badge info">Konsumen</span>
                        @endif
                    </td>
                    <td style="max-width: 160px;">
                        <input type="number" step="0.5" min="0.5" max="100"
                               name="ambang[{{ $c->id }}][persen]"
                               value="{{ $persen }}" required style="margin: 0;">
                    </td>
                    <td>
                        <label class="checkline" style="margin: 0;">
                            <input type="hidden" name="ambang[{{ $c->id }}][aktif]" value="0">
                            <input type="checkbox" name="ambang[{{ $c->id }}][aktif]" value="1" @checked($aktif)>
                            <span>Aktif</span>
                        </label>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada komoditas yang dipantau.</td></tr>
            @endforelse
            </tbody>
        </table>

        <h3 style="margin-top: 22px;">2. Parameter Z-Score Bergulir &amp; Isolation Forest</h3>
        <table>
            <tr>
                <th style="width: 320px;">Jendela Z-Score Bergulir</th>
                <td>
                    <select name="zscore_jendela" style="max-width: 220px; margin: 0;">
                        <option value="7" @selected(old('zscore_jendela', $zscoreJendela) == 7)>7 hari terakhir (bawaan)</option>
                        <option value="14" @selected(old('zscore_jendela', $zscoreJendela) == 14)>14 hari terakhir</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th>Contamination Isolation Forest (0,01 – 0,20)</th>
                <td>
                    <input type="number" step="0.01" min="0.01" max="0.20"
                           name="iforest_contamination"
                           value="{{ old('iforest_contamination', $iforestContamination) }}"
                           style="max-width: 220px; margin: 0;">
                    <span class="hint">Proporsi perkiraan anomali (bawaan 0,05 = 5%).</span>
                </td>
            </tr>
            <tr>
                <th>Minimal Baris Latih Isolation Forest (10 – 100)</th>
                <td>
                    <input type="number" step="1" min="10" max="100"
                           name="iforest_min_rows"
                           value="{{ old('iforest_min_rows', $iforestMinRows) }}"
                           style="max-width: 220px; margin: 0;">
                    <span class="hint">Kelompok dengan baris fitur kurang dari nilai ini dilewati (bawaan 15 agar seri 1 bulan tetap terproses).</span>
                </td>
            </tr>
        </table>

        <h3 style="margin-top: 22px;">3. Pengaturan Tampilan Presentasi</h3>
        <table>
            <tr>
                <th style="width: 320px;">Tab Presentasi (Landing Page)</th>
                <td>
                    <label class="checkline" style="margin: 0;">
                        <input type="hidden" name="tampilkan_landing_presentasi" value="0">
                        <input type="checkbox" name="tampilkan_landing_presentasi" value="1"
                               @checked(old('tampilkan_landing_presentasi', $tampilkanLandingPresentasi))>
                        <span>Aktifkan tab <strong>Presentasi</strong> pada jendela Tentang HARPA</span>
                    </label>
                    <p class="hint" style="margin: 6px 0 0;">
                        Berguna saat demo atau paparan untuk menjelaskan tujuan, alur kerja, dan peran pengguna HARPA.
                        Dapat dinonaktifkan sewaktu-waktu jika sudah tidak diperlukan dalam operasional harian.
                    </p>
                </td>
            </tr>
        </table>

        <div class="aksi" style="margin-top: 16px;">
            <button type="submit">Simpan Pengaturan</button>
        </div>
    </form>
</div>
@endsection
