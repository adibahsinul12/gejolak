@extends('layouts.app')

@section('title', 'Kelola Struktur Organisasi')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Bidang Ketahanan Pangan</span>
        <h2>Struktur Organisasi</h2>
        <p class="hint">Hanya Admin dan Pimpinan yang dapat mengubah bagan, foto, nama pejabat, serta uraian tugas. Perubahan langsung tampil pada jendela Tentang HARPA (tab Struktur).</p>
    </div>
</div>

<div class="card" style="margin-bottom: 18px;">
    <h3>Pratinjau Bagan Struktur (Logic Map)</h3>
    @if($orgTree->isEmpty())
        <p class="hint">Belum ada posisi pada struktur organisasi. Tambahkan posisi pertama di bawah.</p>
    @else
        <div class="org-tree-scroll">
            <ul class="org-tree-root">
                @foreach($orgTree as $rootNode)
                    @include('partials.org-tree-node', ['node' => $rootNode])
                @endforeach
            </ul>
        </div>
    @endif
</div>

<div class="card" style="margin-bottom: 18px;">
    <h3>Tambah Posisi / Anggota Baru</h3>
    <form method="POST" action="{{ route('struktur.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="org-form-grid">
            <div>
                <label for="add_jabatan">Jabatan / Posisi *</label>
                <input id="add_jabatan" type="text" name="jabatan" value="{{ old('jabatan') }}" placeholder="contoh: Kepala Bidang Ketahanan Pangan" required>
            </div>
            <div>
                <label for="add_nama">Nama Pejabat / Petugas</label>
                <input id="add_nama" type="text" name="nama" value="{{ old('nama') }}" placeholder="Boleh dikosongkan dulu">
            </div>
            <div>
                <label for="add_parent">Atasan Langsung (Induk Bagan)</label>
                <select id="add_parent" name="parent_id">
                    <option value="">-- Puncak Tertinggi (mis. Kepala Dinas) --</option>
                    @foreach($members as $opt)
                        <option value="{{ $opt->id }}" @selected(old('parent_id') == $opt->id)>{{ $opt->jabatan }}{{ $opt->nama ? ' ('.$opt->nama.')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="add_urutan">Urutan Tampil</label>
                <input id="add_urutan" type="number" name="urutan" value="{{ old('urutan', 1) }}" min="0" max="999">
            </div>
        </div>

        <label for="add_tugas">Uraian Tugas / Peran Kerja</label>
        <textarea id="add_tugas" name="tugas" rows="2" placeholder="Jelaskan tugas utama posisi ini...">{{ old('tugas') }}</textarea>

        <label for="add_foto">Foto Profil (JPG / PNG / WEBP, maks. 2 MB)</label>
        <input id="add_foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp,image/*">

        <button type="submit">Tambah ke Struktur</button>
    </form>
</div>

<div class="card">
    <h3>Daftar Posisi &amp; Pengubahan Cepat</h3>
    @if($members->isEmpty())
        <p class="hint">Belum ada data struktur.</p>
    @else
        <div class="org-manage-list">
            @foreach($members as $m)
                <details class="org-manage-item">
                    <summary>
                        <div class="org-manage-summary">
                            <span class="org-mini-avatar">
                                @if($m->foto_path)
                                    <img src="{{ route('struktur.foto', $m) }}?v={{ $m->updated_at?->timestamp }}" alt="">
                                @else
                                    {{ strtoupper(mb_substr($m->nama ?: $m->jabatan, 0, 1)) }}
                                @endif
                            </span>
                            <div>
                                <strong>{{ $m->jabatan }}</strong>
                                <span class="hint" style="display: block;">
                                    {{ $m->nama ?: 'Nama belum diisi' }}
                                    &middot; Atasan: {{ $m->parent?->jabatan ?? 'Puncak (Root)' }}
                                    &middot; Urutan: {{ $m->urutan }}
                                </span>
                            </div>
                        </div>
                        <span class="badge info">Ubah / Foto</span>
                    </summary>

                    <div class="org-manage-body">
                        <form method="POST" action="{{ route('struktur.update', $m) }}" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="org-form-grid">
                                <div>
                                    <label>Jabatan / Posisi *</label>
                                    <input type="text" name="jabatan" value="{{ $m->jabatan }}" required>
                                </div>
                                <div>
                                    <label>Nama Pejabat / Petugas</label>
                                    <input type="text" name="nama" value="{{ $m->nama }}" placeholder="Nama pejabat / petugas">
                                </div>
                                <div>
                                    <label>Atasan Langsung</label>
                                    <select name="parent_id">
                                        <option value="">-- Puncak Tertinggi (mis. Kepala Dinas) --</option>
                                        @foreach($members as $opt)
                                            @if($opt->id !== $m->id)
                                                <option value="{{ $opt->id }}" @selected($m->parent_id === $opt->id)>{{ $opt->jabatan }}{{ $opt->nama ? ' ('.$opt->nama.')' : '' }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label>Urutan</label>
                                    <input type="number" name="urutan" value="{{ $m->urutan }}" min="0" max="999">
                                </div>
                            </div>

                            <label>Uraian Tugas / Peran Kerja</label>
                            <textarea name="tugas" rows="2">{{ $m->tugas }}</textarea>

                            <label>Ganti Foto (JPG / PNG / WEBP, maks. 2 MB)</label>
                            <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp,image/*">

                            @if($m->foto_path)
                                <label class="checkline">
                                    <input type="checkbox" name="hapus_foto" value="1">
                                    <span>Hapus foto saat ini</span>
                                </label>
                            @endif

                            <div class="aksi" style="margin-top: 8px;">
                                <button type="submit">Simpan Perubahan</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('struktur.destroy', $m) }}" style="margin-top: 10px;"
                              data-confirm-title="Hapus Posisi Struktur?"
                              data-confirm="Posisi {{ $m->jabatan }} akan dihapus dari bagan. Bawahan langsungnya akan naik menjadi tingkat puncak."
                              data-confirm-ok="Ya, Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="secondary">Hapus Posisi Ini</button>
                        </form>
                    </div>
                </details>
            @endforeach
        </div>
    @endif
</div>
@endsection
