<?php

return [
    // Ambang gejolak awal (persen perubahan antarperiode).
    // Dipindah ke tabel pengaturan pada Tahap 5 supaya bisa diubah admin.
    'ambang_default' => 10,
    'ambang' => [
        'Telur Ayam Ras'            => 5,
        'Ayam Ras Pedaging (Hidup)' => 10,
    ],

    // Jeda hari maksimal untuk penandaan gejolak harian (mencegah perbandingan lintas hari kosong panjang)
    'jeda_maks_hari' => 3,
];
