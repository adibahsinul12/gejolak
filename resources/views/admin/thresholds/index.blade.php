@extends('layouts.app')

@section('title', 'Pengaturan Ambang Gejolak')

@section('content')
<div class="page-head">
    <h2>Pengaturan Ambang Gejolak</h2>
</div>

<div class="card">
    <p class="hint">
        Atur persentase perubahan harga minimal (0,5% s.d. 100%) yang ditandai sebagai gejolak pada Grafik, Dashboard, Banding Bulanan, dan Deteksi Peringatan.
        Hanya komoditas berstatus <strong>Dipantau</strong> yang tampil di sini.
    </p>

    <form method="POST" action="{{ route('admin.ambang.update') }}">
        @csrf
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

        @if($commodities->count())
            <div class="aksi" style="margin-top: 14px;">
                <button type="submit">Simpan Pengaturan Ambang</button>
            </div>
        @endif
    </form>
</div>
@endsection
