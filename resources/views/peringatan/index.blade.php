@extends('layouts.app')

@section('title', 'Peringatan Gejolak')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow"><span class="pulse-dot" aria-hidden="true"></span> Anomali &amp; Gejolak</span>
        <h2>Peringatan Gejolak Harga ({{ ucfirst($jenis) }})</h2>
    </div>
</div>

@if(!empty($tanpaPasar))
    <div class="alert err">Akun belum memiliki pasar. Hubungi admin.</div>
@else
    <div class="tabs">
        <a href="{{ route('peringatan.index', array_merge(request()->except('page'), ['tampilan' => 'bulanan'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'bulanan' ? 'aktif' : '' }}">Ringkasan Bulanan</a>
        <a href="{{ route('peringatan.index', array_merge(request()->except('page'), ['tampilan' => 'harian'])) }}" class="tab {{ ($tampilan ?? 'harian') === 'harian' ? 'aktif' : '' }}">Rincian Harian</a>
    </div>

    <form method="GET" class="filter">
        <input type="hidden" name="tampilan" value="{{ $tampilan ?? 'harian' }}">
        <select name="market_id">
            @if($markets->count() > 1 || auth()->user()->role !== 'enumerator')
                <option value="">Semua Pasar</option>
            @endif
            @foreach($markets as $m)
                <option value="{{ $m->id }}" @selected($m->id == $marketId)>{{ $m->nama }}</option>
            @endforeach
        </select>

        <select name="commodity_id">
            <option value="">Semua Komoditas</option>
            @foreach($commodities as $c)
                <option value="{{ $c->id }}" @selected($c->id == $commodityId)>{{ $c->nama }}</option>
            @endforeach
        </select>

        <select name="metode">
            <option value="semua" @selected($metode === 'semua')>Semua Metode</option>
            <option value="persen" @selected($metode === 'persen')>Persen Perubahan</option>
            <option value="zscore" @selected($metode === 'zscore')>Z-Score Bergulir</option>
            <option value="isolation_forest" @selected($metode === 'isolation_forest')>Isolation Forest</option>
        </select>

        <select name="tingkat">
            <option value="semua" @selected($tingkat === 'semua')>Semua Tingkat</option>
            <option value="sedang" @selected($tingkat === 'sedang')>Sedang</option>
            <option value="tinggi" @selected($tingkat === 'tinggi')>Tinggi</option>
        </select>

        <select name="status_alasan">
            <option value="semua" @selected(($statusAlasan ?? 'semua') === 'semua')>Semua Alasan</option>
            <option value="belum" @selected(($statusAlasan ?? 'semua') === 'belum')>Belum Beralasan</option>
            <option value="sudah" @selected(($statusAlasan ?? 'semua') === 'sudah')>Sudah Beralasan</option>
        </select>

        <input type="date" name="dari" value="{{ $dari }}">
        <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit">Filter</button>
    </form>

    @if(($tampilan ?? 'harian') === 'bulanan')
        <p class="hint" style="margin-bottom: 10px;">
            Menampilkan rangkuman <strong>1 baris per bulan &times; komoditas &times; pasar</strong>. Klik <strong>Lihat Rincian</strong> untuk membuka daftar per tanggal dan mengisi alasan gejolak.
        </p>
        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Komoditas</th>
                    <th>Pasar</th>
                    <th>Jumlah Peringatan</th>
                    <th>Metode</th>
                    <th>Alasan Terisi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($rekapBulanan as $rb)
                <tr>
                    <td><strong>{{ $rb['bulan_label'] }}</strong></td>
                    <td>{{ $rb['commodity_nama'] }}</td>
                    <td>{{ $rb['market_nama'] }}</td>
                    <td>
                        <strong>{{ $rb['total'] }}</strong>
                        @if($rb['tinggi'] > 0)
                            <span class="badge tinggi">{{ $rb['tinggi'] }} Tinggi</span>
                        @endif
                        @if($rb['sedang'] > 0)
                            <span class="badge sedang">{{ $rb['sedang'] }} Sedang</span>
                        @endif
                    </td>
                    <td>
                        @foreach($rb['metode_list'] as $m)
                            <span class="badge metode">{{ $m === 'persen' ? 'Persen' : ($m === 'zscore' ? 'Z-Score' : 'iForest') }}</span>
                        @endforeach
                    </td>
                    <td>{{ $rb['beralasan'] }} / {{ $rb['total'] }}</td>
                    <td class="aksi">
                        <a href="{{ route('peringatan.index', [
                            'tampilan'     => 'harian',
                            'market_id'    => $rb['market_id'],
                            'commodity_id' => $rb['commodity_id'],
                            'dari'         => $rb['awal'],
                            'sampai'       => $rb['akhir'],
                        ]) }}" class="btn">Lihat Rincian</a>
                        <a href="{{ route('grafik.index', [
                            'market_id'    => $rb['market_id'],
                            'commodity_id' => $rb['commodity_id'],
                            'skala'        => 'harian',
                            'dari'         => $rb['awal'],
                            'sampai'       => $rb['akhir'],
                        ]) }}" class="btn secondary">Grafik</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada peringatan gejolak untuk filter ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    @else
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Komoditas</th>
                <th>Pasar</th>
                <th>Metode</th>
                <th>Nilai</th>
                <th>Tingkat</th>
                <th>Alasan Perubahan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        @forelse($alerts as $a)
            @php
                $bolehIsi = auth()->user()->role === 'admin'
                    || (auth()->user()->role === 'enumerator' && auth()->user()->hasMarketAccess((int) $a->market_id));
            @endphp
            <tr>
                <td>{{ $a->tanggal->format('d-m-Y') }}</td>
                <td>{{ $a->commodity?->nama ?? '-' }}</td>
                <td>{{ $a->market?->nama ?? '-' }}</td>
                <td>
                    <span class="badge metode">
                        {{ $a->metode === 'persen' ? 'Persen' : ($a->metode === 'zscore' ? 'Z-Score' : 'Isolation Forest') }}
                    </span>
                </td>
                <td>
                    @if($a->metode === 'persen')
                        {{ ($a->nilai > 0 ? '+' : '').number_format($a->nilai, 1, ',', '.') }}%
                    @elseif($a->metode === 'zscore')
                        Z = {{ ($a->nilai > 0 ? '+' : '').number_format($a->nilai, 2, ',', '.') }}
                    @else
                        {{ number_format($a->nilai, 4, ',', '.') }}
                    @endif
                </td>
                <td>
                    <span class="badge {{ $a->tingkat === 'tinggi' ? 'tinggi' : 'sedang' }}">
                        {{ ucfirst($a->tingkat) }}
                    </span>
                </td>
                <td>
                    @forelse($a->reasons as $r)
                        <div class="alasan-item">
                            <div class="alasan-item-head">
                                <div>
                                    @if($r->reasonTemplate)
                                        <strong>{{ $r->reasonTemplate->teks }}</strong>
                                    @endif
                                    @if($r->catatan)
                                        <div>{{ $r->catatan }}</div>
                                    @endif
                                </div>
                                @can('delete', $r)
                                    <form method="POST" action="{{ route('peringatan.alasan.destroy', $r) }}" style="margin: 0;"
                                          data-confirm-title="Hapus Alasan?"
                                          data-confirm="Alasan perubahan harga ini akan dihapus dari daftar peringatan."
                                          data-confirm-ok="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-alasan-hapus" title="Hapus alasan ini">Hapus</button>
                                    </form>
                                @endcan
                            </div>
                            <div class="hint" style="margin: 3px 0 0;">
                                {{ $r->user?->name ?? '-' }} &middot; {{ $r->created_at->timezone('Asia/Pontianak')->format('d-m-Y H:i') }} WIB
                            </div>
                        </div>
                    @empty
                        <span class="hint">Belum ada alasan</span>
                    @endforelse

                    @if($bolehIsi)
                        <details class="alasan-details">
                            <summary class="btn secondary">Isi Alasan</summary>
                            <form method="POST" action="{{ route('peringatan.alasan.store', $a) }}" class="alasan-form">
                                @csrf
                                <select name="reason_template_id">
                                    <option value="">- pilih template alasan (opsional) -</option>
                                    @foreach($reasonTemplates as $t)
                                        <option value="{{ $t->id }}">{{ $t->teks }}</option>
                                    @endforeach
                                </select>
                                <textarea name="catatan" rows="2" maxlength="1000" placeholder="Catatan manual (opsional jika memilih template)"></textarea>
                                <button type="submit">Simpan</button>
                            </form>
                        </details>
                    @endif
                </td>
                <td>
                    <a href="{{ route('grafik.index', [
                        'market_id'    => $a->market_id,
                        'commodity_id' => $a->commodity_id,
                        'skala'        => 'harian',
                        'dari'         => $a->tanggal->copy()->subDays(7)->format('Y-m-d'),
                        'sampai'       => $a->tanggal->copy()->addDays(7)->format('Y-m-d'),
                    ]) }}" class="btn">Lihat Grafik</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada peringatan gejolak untuk filter ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($alerts && $alerts->hasPages())
        <div class="pager">
            @if($alerts->onFirstPage())
                <span class="btn secondary disabled">Sebelumnya</span>
            @else
                <a href="{{ $alerts->previousPageUrl() }}" class="btn secondary">Sebelumnya</a>
            @endif
            <span class="hint">Halaman {{ $alerts->currentPage() }} dari {{ $alerts->lastPage() }} ({{ $alerts->total() }} peringatan)</span>
            @if($alerts->hasMorePages())
                <a href="{{ $alerts->nextPageUrl() }}" class="btn secondary">Berikutnya</a>
            @else
                <span class="btn secondary disabled">Berikutnya</span>
            @endif
        </div>
    @endif
    @endif
@endif
@endsection
