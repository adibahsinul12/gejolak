<?php

namespace App\Services;

use App\Models\Commodity;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PriceSheetReader
{
    // Peta nama & singkatan bulan Indonesia dan Inggris
    private const BULAN = [
        'jan' => 1, 'januari' => 1, 'january' => 1,
        'feb' => 2, 'februari' => 2, 'peb' => 2, 'pebruari' => 2, 'february' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'agt' => 8, 'ags' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
        'nov' => 11, 'nop' => 11, 'november' => 11,
        'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
    ];

    private const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    // Peta nama/alias ternormalisasi => ['id', 'nama', 'sumber']
    private array $index = [];

    /**
     * Baca satu file rekap Excel.
     *
     * @param  string       $path           Path absolut file Excel
     * @param  string       $jenis          'produsen' atau 'konsumen'
     * @param  array|null   $lembarDipilih  Daftar nama lembar yang dipilih (null = pakai pilihan default)
     */
    public function read(string $path, string $jenis, ?array $lembarDipilih = null): array
    {
        $this->buildIndex($jenis);
        $spreadsheet = $this->muatSpreadsheet($path);

        $daftarLembar = [];
        $meta = [];
        $kunciTerlihat = []; // pasangan "tanggal|commodity_id" dari lembar valid sebelumnya
        $sudahAdaDefault = false;

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $namaAsli = $sheet->getTitle();
            $namaTrim = trim($namaAsli);
            $baris = $this->bacaSheet($sheet);
            $idx = $this->cariBarisJudul($baris);

            if ($idx === null) {
                $daftarLembar[] = [
                    'nama_lembar'       => $namaAsli,
                    'nama_lembar_trim'  => $namaTrim,
                    'valid'             => false,
                    'baris_judul'       => null,
                    'jumlah_hari'       => 0,
                    'tanggal_mulai'     => null,
                    'tanggal_akhir'     => null,
                    'jumlah_harga'      => 0,
                    'daftar_peringatan' => ['Baris judul (No, Tanggal) tidak ditemukan.'],
                    'terpilih_default'  => false,
                    'kolom_cocok'       => [],
                    'kolom_tak_dikenal' => [],
                    'baris_harga'       => [],
                ];
                continue;
            }

            $meta[$namaAsli] = $this->bacaMeta($baris, $idx);
            $parsed = $this->bacaDataLembar($baris, $idx, $namaAsli);

            $peringatan = $parsed['peringatan'];

            // Peringatan 1: cek kecocokan nama bulan pada judul lembar vs bulan mayoritas tanggal
            $bulanNama = $this->deteksiBulanDariTeks($namaTrim);
            $bulanMayoritas = $this->bulanMayoritas($parsed['tanggal_list']);
            if ($bulanNama !== null && $bulanMayoritas !== null && $bulanNama !== $bulanMayoritas) {
                $peringatan[] = 'Nama lembar memuat bulan '.self::NAMA_BULAN[$bulanNama]
                    .', tetapi mayoritas data berada pada bulan '.self::NAMA_BULAN[$bulanMayoritas].'.';
            }

            // Peringatan 2: lembar hampir kosong (< 5 hari data)
            if ($parsed['jumlah_hari'] < 5) {
                $peringatan[] = 'Lembar hampir kosong (< 5 hari data).';
            }

            // Peringatan 3: deteksi duplikat penuh/sebagian terhadap lembar valid sebelumnya
            $kunciLembar = [];
            $jumlahTumpangTindih = 0;
            foreach ($parsed['baris_harga'] as $r) {
                $k = $r['tanggal'].'|'.$r['commodity_id'];
                $kunciLembar[$k] = true;
                if (isset($kunciTerlihat[$k])) {
                    $jumlahTumpangTindih++;
                }
            }

            $adalahDuplikat = $jumlahTumpangTindih > 0;
            if ($adalahDuplikat) {
                $peringatan[] = "Lembar terdeteksi duplikat terhadap lembar sebelumnya ({$jumlahTumpangTindih} pasangan tanggal+komoditas sama).";
            }

            // Default hanya mencentang lembar valid pertama agar pengguna sadar saat memilih lembar tambahan
            $terpilihDefault = false;
            if (! $sudahAdaDefault && ! $adalahDuplikat) {
                $terpilihDefault = true;
                $sudahAdaDefault = true;
            }

            foreach (array_keys($kunciLembar) as $k) {
                $kunciTerlihat[$k] = true;
            }

            $daftarLembar[] = [
                'nama_lembar'       => $namaAsli,
                'nama_lembar_trim'  => $namaTrim,
                'valid'             => true,
                'baris_judul'       => $idx + 1,
                'jumlah_hari'       => $parsed['jumlah_hari'],
                'tanggal_mulai'     => $parsed['tanggal_mulai'],
                'tanggal_akhir'     => $parsed['tanggal_akhir'],
                'jumlah_harga'      => count($parsed['baris_harga']),
                'daftar_peringatan' => $peringatan,
                'terpilih_default'  => $terpilihDefault,
                'kolom_cocok'       => $parsed['kolom_cocok'],
                'kolom_tak_dikenal' => $parsed['kolom_tak_dikenal'],
                'baris_harga'       => $parsed['baris_harga'],
            ];
        }

        // Gabungkan dan deduplikasi lembar yang dipilih (atau lembar default saat pratinjau)
        $gabungan = $this->gabungLembar($daftarLembar, $lembarDipilih);

        $peringatanGlobal = [];
        $jumlahValid = count(array_filter($daftarLembar, fn ($l) => $l['valid']));
        if ($jumlahValid === 0) {
            $peringatanGlobal[] = 'Tidak ada lembar yang dapat dibaca (baris judul No + Tanggal tidak ditemukan).';
        }
        foreach ($gabungan['peringatan'] as $p) {
            $peringatanGlobal[] = $p;
        }

        return [
            'lembar'           => $daftarLembar,
            'meta'             => $meta,
            'rows'             => $gabungan['rows'],
            'ringkasan'        => $this->ringkas($gabungan['rows']) + [
                'lembar_dibaca'   => $jumlahValid,
                'lembar_terpilih' => $gabungan['lembar_terpilih'],
            ],
            'tidak_dikenal'    => $gabungan['tidak_dikenal'],
            'peringatan'       => $peringatanGlobal,
            'duplikat_sama'    => $gabungan['duplikat_sama'],
            'duplikat_konflik' => $gabungan['duplikat_konflik'],
        ];
    }

    /**
     * Gabungkan baris harga dari lembar-lembar yang dipilih dengan dedup berdasarkan (tanggal, commodity_id).
     * Kemunculan pertama selalu dipertahankan.
     */
    public function gabungLembar(array $daftarLembar, ?array $lembarDipilih = null): array
    {
        $rows = [];
        $terlihat = []; // "tanggal|commodity_id" => harga pertama
        $duplikatSama = 0;
        $duplikatKonflik = 0;
        $takDikenal = [];
        $peringatan = [];
        $terpilihNama = [];

        foreach ($daftarLembar as $lembar) {
            if (! $lembar['valid']) {
                continue;
            }

            $pakai = $lembarDipilih === null
                ? $lembar['terpilih_default']
                : in_array($lembar['nama_lembar'], $lembarDipilih, true);

            if (! $pakai) {
                continue;
            }

            $terpilihNama[] = $lembar['nama_lembar'];
            foreach ($lembar['kolom_tak_dikenal'] as $k) {
                $takDikenal[] = $k;
            }
            foreach ($lembar['daftar_peringatan'] as $p) {
                $peringatan[] = "Lembar \"{$lembar['nama_lembar_trim']}\": {$p}";
            }

            foreach ($lembar['baris_harga'] as $r) {
                $kunci = $r['tanggal'].'|'.$r['commodity_id'];
                if (isset($terlihat[$kunci])) {
                    if (abs($terlihat[$kunci] - $r['harga']) < 0.005) {
                        $duplikatSama++;
                    } else {
                        $duplikatKonflik++;
                    }
                    continue;
                }

                $terlihat[$kunci] = $r['harga'];
                $rows[] = $r;
            }
        }

        if ($duplikatSama > 0) {
            $peringatan[] = "Dedup lintas lembar: {$duplikatSama} data duplikat bernilai sama dilewati (data pertama dipertahankan).";
        }
        if ($duplikatKonflik > 0) {
            $peringatan[] = "Dedup lintas lembar: {$duplikatKonflik} data konflik (harga berbeda untuk tanggal+komoditas sama) dilewati (data pertama dipertahankan).";
        }

        return [
            'rows'             => $rows,
            'lembar_terpilih'  => $terpilihNama,
            'tidak_dikenal'    => array_values(array_unique($takDikenal)),
            'peringatan'       => $peringatan,
            'duplikat_sama'    => $duplikatSama,
            'duplikat_konflik' => $duplikatKonflik,
        ];
    }

    // ---- langkah pembacaan internal ----

    private function muatSpreadsheet(string $path)
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new \RuntimeException('Berkas Excel tidak ditemukan atau tidak dapat dibaca.');
        }

        try {
            // Hanya izinkan format Xls/Xlsx agar file teks/korup tidak jatuh ke reader CSV
            // setReadDataOnly(true) melewati grafik/gaya tertanam agar file besar cepat dibuka
            $reader = IOFactory::createReaderForFile($path, [IOFactory::READER_XLSX, IOFactory::READER_XLS]);
            $reader->setReadDataOnly(true);

            return $reader->load($path);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Berkas Excel rusak, terkunci kata sandi, atau formatnya tidak valid.', 0, $e);
        }
    }

    private function buildIndex(string $jenis): void
    {
        $this->index = [];

        $komoditas = Commodity::aktif()->untukJenis($jenis)->with('aliases')->get();

        foreach ($komoditas as $k) {
            $this->index[$this->norm($k->nama)] = [
                'id'     => $k->id,
                'nama'   => $k->nama,
                'sumber' => 'nama',
            ];
            foreach ($k->aliases as $a) {
                $this->index[$this->norm($a->alias)] = [
                    'id'     => $k->id,
                    'nama'   => $k->nama,
                    'sumber' => 'alias',
                ];
            }
        }
    }

    private function bacaSheet($sheet): array
    {
        // Batasi 60 kolom supaya tidak membengkak
        $maxKol = min(Coordinate::columnIndexFromString($sheet->getHighestColumn()), 60);
        $lastCol = Coordinate::stringFromColumnIndex($maxKol);
        $lastRow = $sheet->getHighestRow();

        // Nilai mentah (angka tetap angka, teks tetap teks)
        return $sheet->rangeToArray("A1:{$lastCol}{$lastRow}", null, true, false, false);
    }

    private function cariBarisJudul(array $baris): ?int
    {
        foreach (array_slice($baris, 0, 40, true) as $i => $r) {
            if ($this->norm($r[0] ?? '') === 'no' && $this->norm($r[1] ?? '') === 'tanggal') {
                return $i;
            }
        }

        return null;
    }

    private function bacaMeta(array $baris, int $idx): array
    {
        $meta = ['judul' => null, 'nama' => null, 'enumerator' => null, 'kota' => null, 'periode' => null];

        for ($i = 0; $i < $idx; $i++) {
            $r = $baris[$i];
            $label = $this->norm($r[1] ?? '');
            $nilai = isset($r[3]) ? trim((string) $r[3]) : null;

            if ($i === 0 && ! empty($r[1])) {
                $meta['judul'] = trim((string) $r[1]);
            }
            match ($label) {
                'nama'       => $meta['nama'] = $nilai,
                'enumerator' => $meta['enumerator'] = $nilai,
                'kab/kota'   => $meta['kota'] = $nilai,
                'periode'    => $meta['periode'] = $nilai,
                default      => null,
            };
        }

        return $meta;
    }

    private function bacaDataLembar(array $baris, int $idx, string $namaSheet): array
    {
        $judul = $baris[$idx];

        $peta = [];
        $kolomCocok = [];
        $takDikenal = [];

        for ($c = 2; $c < count($judul); $c++) {
            $namaBersih = $this->rapikanTeks((string) ($judul[$c] ?? ''));
            if ($namaBersih === '') {
                continue;
            }

            $normNama = $this->norm($namaBersih);
            if ($this->isKolomDiabaikan($normNama)) {
                continue;
            }

            $cocok = $this->index[$normNama] ?? null;
            if ($cocok) {
                $peta[$c] = $cocok['id'];
                $kolomCocok[] = [
                    'kolom'          => $namaBersih,
                    'commodity_id'   => $cocok['id'],
                    'nama_komoditas' => $cocok['nama'],
                    'sumber'         => $cocok['sumber'],
                ];
            } else {
                $takDikenal[] = $namaBersih;
            }
        }

        $barisHarga = [];
        $tanggalList = [];
        $peringatan = [];
        $dilewati = 0;
        $kosong = 0;

        for ($i = $idx + 1; $i < count($baris); $i++) {
            $r = $baris[$i];

            // Baris ringkasan (Rata-Rata, Maksimum, Minimum) atau baris kosong: kolom No bukan angka
            if (! is_numeric($r[0] ?? null)) {
                if (trim((string) ($r[0] ?? '')) !== '' || trim((string) ($r[1] ?? '')) !== '') {
                    $dilewati++;
                }
                continue;
            }

            $tanggal = $this->parseTanggal($r[1] ?? null);
            if ($tanggal === null) {
                $nilaiTgl = trim((string) ($r[1] ?? ''));
                if ($nilaiTgl !== '') {
                    $peringatan[] = 'Baris '.($i + 1).": tanggal tidak terbaca ({$nilaiTgl}).";
                }
                continue;
            }

            $tanggalList[] = $tanggal;

            foreach ($peta as $c => $commodityId) {
                $harga = $this->parseHarga($r[$c] ?? null);
                if ($harga === null) {
                    $kosong++;
                    continue;
                }
                $barisHarga[] = [
                    'tanggal'      => $tanggal,
                    'commodity_id' => $commodityId,
                    'harga'        => $harga,
                    'lembar'       => $namaSheet,
                ];
            }
        }

        $tanggalUnik = array_values(array_unique($tanggalList));
        $peringatan[] = count($tanggalUnik)." hari data, {$dilewati} baris ringkasan dilewati, {$kosong} sel kosong atau nol.";

        return [
            'baris_harga'       => $barisHarga,
            'tanggal_list'      => $tanggalList,
            'jumlah_hari'       => count($tanggalUnik),
            'tanggal_mulai'     => $tanggalUnik ? min($tanggalUnik) : null,
            'tanggal_akhir'     => $tanggalUnik ? max($tanggalUnik) : null,
            'kolom_cocok'       => $kolomCocok,
            'kolom_tak_dikenal' => array_values(array_unique($takDikenal)),
            'peringatan'        => $peringatan,
        ];
    }

    private function ringkas(array $rows): array
    {
        $tgl = array_column($rows, 'tanggal');

        return [
            'harga_terbaca' => count($rows),
            'tanggal_awal'  => $tgl ? min($tgl) : null,
            'tanggal_akhir' => $tgl ? max($tgl) : null,
            'per_komoditas' => array_count_values(array_column($rows, 'commodity_id')),
        ];
    }

    /**
     * Pecah baris harga menjadi ringkasan standar per bulan (YYYY-MM) lengkap dengan cek kelengkapan hari kalender.
     */
    public function ringkasBulanan(array $rows): array
    {
        $grup = [];
        foreach ($rows as $r) {
            $ym = substr((string) $r['tanggal'], 0, 7);
            if (! preg_match('/^\d{4}-\d{2}$/', $ym)) {
                continue;
            }
            $grup[$ym][] = $r;
        }

        ksort($grup);

        $hasil = [];
        foreach ($grup as $ym => $daftar) {
            $tglList = array_values(array_unique(array_column($daftar, 'tanggal')));
            sort($tglList);

            $dt = Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
            $hariKalender = (int) $dt->daysInMonth;
            $hariTerisi = count($tglList);

            $hasil[] = [
                'ym'             => $ym,
                'label'          => self::NAMA_BULAN[$dt->month].' '.$dt->year,
                'hari_terisi'    => $hariTerisi,
                'hari_kalender'  => $hariKalender,
                'hari_kurang'    => max(0, $hariKalender - $hariTerisi),
                'lengkap'        => $hariTerisi >= $hariKalender,
                'jumlah_harga'   => count($daftar),
                'tanggal_awal'   => $tglList[0] ?? null,
                'tanggal_akhir'  => $tglList ? end($tglList) : null,
            ];
        }

        return $hasil;
    }

    // ---- pembantu normalisasi & parsing ----

    private function rapikanTeks(string $v): string
    {
        // Ubah karakter NBSP (\xC2\xA0), newline, dan tab menjadi spasi tunggal
        $v = str_replace(["\u{00A0}", "\r", "\n", "\t"], ' ', $v);

        return trim(preg_replace('/\s+/', ' ', $v));
    }

    private function norm($v): string
    {
        return mb_strtolower($this->rapikanTeks((string) $v));
    }

    private function isKolomDiabaikan(string $norm): bool
    {
        // Abaikan kolom stok atau kolom bantu non-komoditas
        $awalanAbaikan = ['stok', 'harga het', 'harga hap', 'het', 'hap', 'selisih', 'keterangan'];
        foreach ($awalanAbaikan as $awalan) {
            if ($norm === $awalan || str_starts_with($norm, $awalan.' ')) {
                return true;
            }
        }

        return in_array($norm, ['ket', 'ket.', 'catatan', 'status', 'persen', '%', 'no', 'tanggal', 'tgl'], true);
    }

    private function deteksiBulanDariTeks(string $teks): ?int
    {
        $norm = $this->norm($teks);
        foreach (self::BULAN as $kata => $nomor) {
            if (preg_match('/\b'.preg_quote($kata, '/').'\b/u', $norm)) {
                return $nomor;
            }
        }

        return null;
    }

    private function bulanMayoritas(array $tanggalList): ?int
    {
        if (empty($tanggalList)) {
            return null;
        }

        $hitung = [];
        foreach ($tanggalList as $tgl) {
            $bulan = (int) substr($tgl, 5, 2);
            $hitung[$bulan] = ($hitung[$bulan] ?? 0) + 1;
        }
        arsort($hitung);

        return (int) array_key_first($hitung);
    }

    public function parseTanggal($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }

        // Angka serial Excel (rentang wajar ~1995 s.d. ~2077 saat setReadDataOnly aktif)
        if (is_numeric($v)) {
            $num = (float) $v;
            if ($num >= 35000 && $num <= 65000) {
                try {
                    return ExcelDate::excelToDateTimeObject($num)->format('Y-m-d');
                } catch (\Throwable) {
                    return null;
                }
            }

            return null;
        }

        $t = $this->rapikanTeks((string) $v);
        if ($t === '') {
            return null;
        }

        // Format "Y-m-d" (mis. 2025-06-01)
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $t, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
            }

            return null;
        }

        // Format "d/m/Y" atau "d-m-Y" (mis. 01/06/2025 atau 1-6-2025)
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $t, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            }

            return null;
        }

        // Format "01 Jun 2025", "1 Agu 2025", "01 Agt 2025", "01 Agustus 2025"
        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\.?\s+(\d{4})$/', $t, $m)) {
            $kata = strtolower($m[2]);
            $bulan = self::BULAN[$kata]
                ?? self::BULAN[substr($kata, 0, 4)]
                ?? self::BULAN[substr($kata, 0, 3)]
                ?? null;

            if ($bulan && checkdate($bulan, (int) $m[1], (int) $m[3])) {
                return Carbon::create((int) $m[3], $bulan, (int) $m[1])->format('Y-m-d');
            }

            return null;
        }

        return null;
    }

    public function parseHarga($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }

        if (is_numeric($v)) {
            $angka = (float) $v;

            return $angka > 0 ? $angka : null;
        }

        $t = $this->rapikanTeks((string) $v);
        if ($t === '' || $t === '-' || $t === '–' || $t === '—') {
            return null;
        }

        // Buang awalan "Rp." / "Rp" dan spasi
        $t = preg_replace('/^rp\.?\s*/i', '', $t);
        $t = str_replace(' ', '', $t);

        // Nilai negatif dianggap tidak valid
        if (str_starts_with($t, '-')) {
            return null;
        }

        $t = preg_replace('/[^\d.,]/', '', $t);
        if ($t === '') {
            return null;
        }

        if (str_contains($t, '.') && str_contains($t, ',')) {
            // Tentukan pemisah desimal berdasarkan posisi terakhir
            if (strrpos($t, ',') > strrpos($t, '.')) {
                // Format Indonesia: 17.781,50
                $t = str_replace('.', '', $t);
                $t = str_replace(',', '.', $t);
            } else {
                // Format Inggris: 17,781.50
                $t = str_replace(',', '', $t);
            }
        } elseif (str_contains($t, ',')) {
            if (preg_match('/^\d{1,3}(,\d{3})+$/', $t)) {
                $t = str_replace(',', '', $t);
            } else {
                $t = str_replace(',', '.', $t);
            }
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $t)) {
            $t = str_replace('.', '', $t);
        }

        $angka = (float) $t;

        return $angka > 0 ? $angka : null; // nol dianggap tidak ada data
    }
}
