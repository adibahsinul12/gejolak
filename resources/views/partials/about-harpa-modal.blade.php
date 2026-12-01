@php
    $bisaKelolaStruktur = auth()->check() && in_array(auth()->user()->role, ['admin', 'pimpinan'], true);
@endphp

<div id="harpa-about-modal" class="harpa-modal no-print" role="dialog" aria-modal="true" aria-labelledby="harpa-about-title" hidden>
    <div class="harpa-modal-backdrop" data-harpa-close></div>

    <div class="harpa-modal-dialog" id="harpa-modal-dialog" role="document">
        <div class="harpa-modal-topbar">
            <div class="harpa-modal-tabs" role="tablist" aria-label="Pilihan tampilan HARPA">
                <button type="button" class="harpa-tab-btn is-active" role="tab" aria-selected="true" data-harpa-tab="tentang">
                    Tentang HARPA
                </button>
                <button type="button" class="harpa-tab-btn" role="tab" aria-selected="false" data-harpa-tab="struktur">
                    Struktur
                </button>
            </div>

            <button type="button" class="harpa-modal-close" data-harpa-close aria-label="Tutup jendela Tentang HARPA">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        {{-- TAB 1: Tentang HARPA + Ikon 3D Three.js --}}
        <div class="harpa-tab-panel harpa-tab-tentang" id="harpa-panel-tentang" role="tabpanel">
            <div class="harpa-3d-stage" id="harpa-3d-stage-wrap">
                <div class="harpa-3d-aura" aria-hidden="true"></div>
                <div class="harpa-3d-canvas-wrap" id="harpa-3d-canvas" aria-label="Ikon 3D HARPA interaktif"></div>

                <div class="harpa-3d-fallback" id="harpa-3d-fallback" aria-hidden="true">
                    <div class="harpa-fallback-badge">
                        <svg width="54" height="54" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 17l6-6 4 4 8-8"/>
                            <path d="M17 7h4v4"/>
                        </svg>
                    </div>
                </div>

                <div class="harpa-3d-caption">
                    <span class="harpa-3d-pill">
                        <span class="pulse-dot" aria-hidden="true"></span>
                        <span>Geser untuk putar 3D &middot; Klik ikon</span>
                    </span>
                </div>
            </div>

            <div class="harpa-about-content">
                <div class="harpa-about-eyebrow">
                    <span class="pulse-dot" aria-hidden="true"></span>
                    <span>Tentang Aplikasi</span>
                </div>

                <h2 id="harpa-about-title" class="harpa-about-title">HARPA</h2>
                <p class="harpa-about-subtitle">Sistem Deteksi Gejolak Harga Pangan &middot; Kota Singkawang</p>

                <p class="harpa-about-desc">
                    <strong>HARPA (Harga Pangan)</strong> adalah sistem pemantauan dan deteksi dini lonjakan harga komoditas pangan strategis pada
                    <strong>Bidang Ketahanan Pangan</strong> — Dinas Pertanian, Ketahanan Pangan dan Perikanan Kota Singkawang, mencakup tingkat
                    <strong>Produsen</strong> maupun <strong>Konsumen</strong> (Pasar Beringin &amp; Pasar Alianyang).
                </p>

                <div class="harpa-feature-grid">
                    <div class="harpa-feature-card" style="--feat-i: 0;">
                        <span class="harpa-feature-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="12" y1="18" x2="12" y2="12"/>
                                <polyline points="9 15 12 12 15 15"/>
                            </svg>
                        </span>
                        <div>
                            <h3>Impor &amp; Arsip Pasar</h3>
                            <p>Membaca berkas Excel harian enumerator secara otomatis, input harga manual, arsip terfilter, serta catatan stok akhir bulan.</p>
                        </div>
                    </div>

                    <div class="harpa-feature-card" style="--feat-i: 1;">
                        <span class="harpa-feature-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 17l6-6 4 4 8-8"/>
                                <path d="M17 7h4v4"/>
                            </svg>
                        </span>
                        <div>
                            <h3>Grafik &amp; Banding Tren</h3>
                            <p>Visualisasi harga harian, mingguan, dan bulanan, selisih produsen–konsumen, serta garis acuan HET/HAP &amp; Perwali 36/2024 (+25%).</p>
                        </div>
                    </div>

                    <div class="harpa-feature-card" style="--feat-i: 2;">
                        <span class="harpa-feature-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                <line x1="12" y1="9" x2="12" y2="13"/>
                                <line x1="12" y1="17" x2="12.01" y2="17"/>
                            </svg>
                        </span>
                        <div>
                            <h3>Deteksi Gejolak Hibrida</h3>
                            <p>Memadukan ambang persen, <em>Rolling Z-Score</em> (7/14 hari), dan <em>Machine Learning Isolation Forest</em> untuk mendeteksi anomali harga.</p>
                        </div>
                    </div>

                    <div class="harpa-feature-card" style="--feat-i: 3;">
                        <span class="harpa-feature-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <line x1="7" y1="9" x2="17" y2="9"/>
                                <line x1="7" y1="13" x2="14" y2="13"/>
                                <line x1="7" y1="17" x2="11" y2="17"/>
                            </svg>
                        </span>
                        <div>
                            <h3>Laporan &amp; Audit Data</h3>
                            <p>Pencatatan alasan gejolak, ekspor Laporan Bulanan (Excel &amp; PDF), log aktivitas keamanan, serta <em>Trigger</em> &amp; <em>Stored Procedure</em> MySQL.</p>
                        </div>
                    </div>
                </div>

                <div class="harpa-about-foot">
                    <div class="harpa-tech-chips">
                        <span>Produsen &amp; Konsumen</span>
                        <span>Z-Score &amp; Isolation Forest</span>
                        <span>Audit MySQL</span>
                    </div>
                    <button type="button" class="btn harpa-btn-close" data-harpa-close>Tutup</button>
                </div>
            </div>
        </div>

        {{-- TAB 2: Struktur Organisasi (Logic Map — menggantikan tampilan 3D saat diklik) --}}
        <div class="harpa-tab-panel harpa-tab-struktur" id="harpa-panel-struktur" role="tabpanel" hidden>
            <div class="harpa-struktur-head">
                <div>
                    <div class="harpa-about-eyebrow">
                        <span class="pulse-dot" aria-hidden="true"></span>
                        <span>Bidang Ketahanan Pangan &middot; Kota Singkawang</span>
                    </div>
                    <h2 class="harpa-about-title" style="font-size: 1.35rem;">Struktur Organisasi</h2>
                    <p class="hint" style="margin: 2px 0 0;">Bagan alur peran, jabatan, dan tugas tim pemantauan harga pangan HARPA.</p>
                </div>

                <div class="aksi">
                    @if($bisaKelolaStruktur)
                        <a href="{{ route('struktur.index') }}" class="btn">Kelola Struktur &amp; Foto</a>
                    @endif
                    <button type="button" class="btn secondary" data-harpa-close>Tutup</button>
                </div>
            </div>

            @if(isset($orgTree) && $orgTree->isNotEmpty())
                <div class="org-tree-scroll">
                    <ul class="org-tree-root">
                        @foreach($orgTree as $rootNode)
                            @include('partials.org-tree-node', ['node' => $rootNode])
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="empty-state" style="padding: 36px 16px;">
                    <p>Bagan struktur organisasi belum diisi.</p>
                    @if($bisaKelolaStruktur)
                        <a href="{{ route('struktur.index') }}" class="btn" style="margin-top: 8px;">Isi Struktur Sekarang</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
<script type="module" src="{{ asset('js/harpa-about-3d.js') }}?v={{ filemtime(public_path('js/harpa-about-3d.js')) }}"></script>
