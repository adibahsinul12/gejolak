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
                @if(!empty($tampilkanLandingPresentasi))
                    <button type="button" class="harpa-tab-btn" role="tab" aria-selected="false" data-harpa-tab="presentasi">
                        Presentasi
                    </button>
                @endif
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

        @if(!empty($tampilkanLandingPresentasi))
            {{-- TAB 3: Presentasi / Landing Page Ringkas (dapat diaktifkan/dinonaktifkan Admin) --}}
            <div class="harpa-tab-panel harpa-tab-presentasi" id="harpa-panel-presentasi" role="tabpanel" hidden>
                {{-- Seksi 1: Hero Editorial --}}
                <section class="harpa-lp-hero lp-reveal is-visible">
                    <div class="harpa-lp-eyebrow">
                        <span class="pulse-dot" aria-hidden="true"></span>
                        <span>Bidang Ketahanan Pangan &middot; Kota Singkawang</span>
                    </div>

                    <h2 class="harpa-lp-title">
                        Deteksi Dini Gejolak Harga Pangan Sebelum Meluas.
                    </h2>

                    <p class="harpa-lp-lead">
                        <strong>HARPA (Harga Pangan)</strong> menyatukan pencatatan harga harian dari pasar
                        <strong>Produsen</strong> dan <strong>Konsumen</strong> (Pasar Beringin &amp; Pasar Alianyang),
                        mendeteksi anomali harga secara otomatis, dan menyusunnya menjadi laporan siap ambil keputusan bagi pimpinan.
                    </p>

                    <div class="harpa-lp-actions">
                        <button type="button" class="btn harpa-lp-btn-primary" data-harpa-scroll-to="#harpa-lp-alur">
                            Lihat Alur Kerja &darr;
                        </button>
                        <button type="button" class="btn secondary harpa-lp-btn-ghost" data-harpa-goto-tab="struktur">
                            Buka Struktur Tim &rarr;
                        </button>
                    </div>

                    <div class="harpa-lp-metrics" aria-label="Ringkasan kapabilitas HARPA">
                        <div class="harpa-lp-metric">
                            <span class="harpa-lp-metric-label">Cakupan Pasar</span>
                            <strong class="harpa-lp-metric-val">Produsen &amp; Konsumen</strong>
                            <span class="harpa-lp-metric-sub">Multi-pasar, nama toko, &amp; stok akhir bulan</span>
                        </div>
                        <div class="harpa-lp-metric">
                            <span class="harpa-lp-metric-label">Mesin Deteksi</span>
                            <strong class="harpa-lp-metric-val">3 Metode Hibrida</strong>
                            <span class="harpa-lp-metric-sub">Perwali 36/2024, Rolling Z-Score, Isolation Forest</span>
                        </div>
                        <div class="harpa-lp-metric">
                            <span class="harpa-lp-metric-label">Keluaran &amp; Audit</span>
                            <strong class="harpa-lp-metric-val">Laporan Excel &amp; PDF</strong>
                            <span class="harpa-lp-metric-sub">Alasan gejolak, grafik tren, &amp; audit MySQL</span>
                        </div>
                    </div>
                </section>

                {{-- Seksi 2: Mengapa HARPA Dibuat (Komparasi 2 Kolom Hairline) --}}
                <section class="harpa-lp-section lp-reveal">
                    <div class="harpa-lp-sec-head">
                        <span class="harpa-lp-kicker">Latar Belakang</span>
                        <h3>Mengapa HARPA Dibuat?</h3>
                    </div>

                    <div class="harpa-lp-compare">
                        <div class="harpa-lp-compare-col is-before">
                            <div class="harpa-lp-col-tag">Tantangan Sebelumnya</div>
                            <ul class="harpa-lp-list">
                                <li>Rekap harga harian tersebar di banyak berkas Excel terpisah antar pasar.</li>
                                <li>Pengecekan lonjakan harga masih dilakukan manual sehingga rawan terlewat.</li>
                                <li>Alasan penyebab kenaikan harga dari lapangan sering tidak terdokumentasi rapi.</li>
                                <li>Penyusunan laporan bulanan dan perbandingan antar bulan memakan waktu.</li>
                            </ul>
                        </div>

                        <div class="harpa-lp-compare-col is-after">
                            <div class="harpa-lp-col-tag is-emerald">Pendekatan HARPA</div>
                            <ul class="harpa-lp-list">
                                <li>Impor Excel otomatis &amp; input harian cepat terpusat dalam satu basis data.</li>
                                <li>Deteksi gejolak berjalan otomatis dengan 3 lapis metode statistik &amp; ML.</li>
                                <li>Setiap peringatan dapat langsung dilengkapi alasan lapangan oleh enumerator.</li>
                                <li>Grafik tren, selisih produsen–konsumen, dan Laporan Bulanan siap 1 klik.</li>
                            </ul>
                        </div>
                    </div>
                </section>

                {{-- Seksi 3: Cara Kerja 3 Langkah --}}
                <section class="harpa-lp-section lp-reveal" id="harpa-lp-alur">
                    <div class="harpa-lp-sec-head">
                        <span class="harpa-lp-kicker">Alur Kerja Sistem</span>
                        <h3>Tiga Langkah dari Pasar ke Keputusan</h3>
                    </div>

                    <div class="harpa-lp-steps">
                        <article class="harpa-lp-step" style="--lp-i: 0;">
                            <span class="harpa-lp-step-num">01</span>
                            <h4>Kumpulkan Data Lapangan</h4>
                            <p>
                                Enumerator mengimpor berkas Excel harian (mendukung file gabungan 2 bulan) atau mengisi
                                <strong>Input Harga Manual</strong> cepat dengan fitur salin harga kemarin, peringatan salah ketik nol,
                                nama toko, hingga mode bantuan pasar darurat.
                            </p>
                        </article>

                        <article class="harpa-lp-step" style="--lp-i: 1;">
                            <span class="harpa-lp-step-num">02</span>
                            <h4>Analisis &amp; Deteksi Hibrida</h4>
                            <p>
                                Sistem mengevaluasi setiap perubahan harga terhadap ambang komoditas, acuan
                                <strong>HET/HAP &amp; Perwali 36/2024 (+25%)</strong>, <em>Rolling Z-Score</em> (7/14 hari),
                                serta <em>Machine Learning Isolation Forest</em>.
                            </p>
                        </article>

                        <article class="harpa-lp-step" style="--lp-i: 2;">
                            <span class="harpa-lp-step-num">03</span>
                            <h4>Tindak Lanjut &amp; Laporan</h4>
                            <p>
                                Peringatan gejolak dilengkapi alasan dari lapangan, dipantau bersama cuaca
                                <strong>BMKG Singkawang</strong>, grafik tren &amp; selisih harga, Asisten Data HARPA,
                                lalu diekspor ke <strong>Laporan Bulanan Excel &amp; PDF</strong>.
                            </p>
                        </article>
                    </div>
                </section>

                {{-- Seksi 4: Peran Pengguna --}}
                <section class="harpa-lp-section lp-reveal">
                    <div class="harpa-lp-sec-head">
                        <span class="harpa-lp-kicker">Hak Akses Terstruktur</span>
                        <h3>Tiga Peran Utama di Dalam HARPA</h3>
                    </div>

                    <div class="harpa-lp-roles">
                        <article class="harpa-lp-role" style="--lp-i: 0;">
                            <div class="harpa-lp-role-head">
                                <h4>Enumerator Lapangan</h4>
                                <span class="harpa-lp-role-badge">Input &amp; Alasan</span>
                            </div>
                            <p>
                                Input harga harian cepat, impor Excel pasar tugasnya, catat nama toko &amp; stok akhir bulan,
                                serta melengkapi alasan penyebab gejolak harga.
                            </p>
                        </article>

                        <article class="harpa-lp-role" style="--lp-i: 1;">
                            <div class="harpa-lp-role-head">
                                <h4>Admin Pengelola</h4>
                                <span class="harpa-lp-role-badge">Kendali &amp; Audit</span>
                            </div>
                            <p>
                                Mengelola master pasar, komoditas, ambang &amp; acuan HET/HAP, penugasan multi-pasar,
                                reset sandi petugas, serta memantau log aktivitas keamanan.
                            </p>
                        </article>

                        <article class="harpa-lp-role" style="--lp-i: 2;">
                            <div class="harpa-lp-role-head">
                                <h4>Pimpinan / Kepala Bidang</h4>
                                <span class="harpa-lp-role-badge">Pantau &amp; Keputusan</span>
                            </div>
                            <p>
                                Memantau status setoran pasar, informasi cuaca BMKG, grafik tren &amp; selisih produsen–konsumen,
                                struktur tim, hingga mengunduh laporan bulanan.
                            </p>
                        </article>
                    </div>
                </section>

                {{-- Seksi 5: Footer Presentasi --}}
                <footer class="harpa-lp-foot lp-reveal">
                    <div class="harpa-lp-arch">
                        <span class="harpa-lp-arch-label">Fondasi Teknis</span>
                        <p>Laravel 12 &middot; MySQL Trigger &amp; Stored Procedure &middot; Python Scikit-Learn &middot; Data Cuaca BMKG</p>
                    </div>
                    <div class="harpa-lp-foot-aksi">
                        <button type="button" class="btn secondary" data-harpa-goto-tab="struktur">
                            Lanjut ke Struktur Organisasi &rarr;
                        </button>
                        <button type="button" class="btn harpa-btn-close" data-harpa-close>Tutup</button>
                    </div>
                </footer>
            </div>
        @endif
    </div>
</div>
<script type="module" src="{{ asset('js/harpa-about-3d.js') }}?v={{ filemtime(public_path('js/harpa-about-3d.js')) }}"></script>
