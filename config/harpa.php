<?php

return [
    // Ambang gejolak fallback (persen perubahan antarperiode) bila tabel thresholds belum terisi.
    'ambang_default' => 10,
    'ambang' => [
        'Telur Ayam Ras'            => 5,
        'Ayam Ras Pedaging (Hidup)' => 10,
    ],

    // Jeda hari maksimal untuk penandaan gejolak harian
    'jeda_maks_hari' => 3,

    // Parameter Z-Score bergulir (jendela N titik sebelum tanggal hari ini)
    'zscore_jendela'   => 7,
    'zscore_min_titik' => 5,

    // Lokasi executable Python opsional untuk Isolation Forest (set HARPA_PYTHON_BIN di .env)
    'python_bin' => env('HARPA_PYTHON_BIN'),
];
