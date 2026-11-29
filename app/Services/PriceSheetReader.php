<?php

namespace App\Services;

use App\Models\Commodity;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PriceSheetReader
{
    // Singkatan bulan Indonesia dan Inggris
    private const BULAN = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5,
        'jun' => 6, 'jul' => 7, 'agu' => 8, 'agt' => 8, 'ags' => 8, 'aug' => 8,
        'sep' => 9, 'sept' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11,
        'des' => 12, 'dec' => 12,
    ];

    private array $index = []; // nama/alias (huruf kecil) => commodity_id

    /**
     * Baca satu file rekap. $jenis: 'produsen' atau 'konsumen'.
     */
    public function read(string $path, string $jenis): array
    {
        $this->buildIndex($jenis);

        $spreadsheet = IOFactory::load($path);

        $hasil = [
            'meta'          => [],
            'rows'          => [],   // data siap simpan
            'ringkasan'     => [],
            'tidak_dikenal' => [],   // kolom berisi angka tapi tidak cocok komoditas
            'peringatan'    => [],
        ];

        $dibaca = 0;

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $baris = $this->bacaSheet($sheet);
            $idx = $this->cariBarisJudul($baris);

            if ($idx === null) {
                $hasil['peringatan'][] = "Lembar \"{$sheet->getTitle()}\" dilewati: baris judul (No, Tanggal) tidak ditemukan.";
                continue;
            }

            $dibaca++;
            $hasil['meta'][$sheet->getTitle()] = $this->bacaMeta($baris, $idx);
            $this->bacaData($baris, $idx, $sheet->getTitle(), $hasil);
        }

        if ($dibaca === 0) {
            $hasil['peringatan'][] = 'Tidak ada lembar yang dapat dibaca.';
        }

        $hasil['ringkasan'] = $this->ringkas($hasil['rows']) + [
            'lembar_dibaca' => $dibaca,
        ];
        $hasil['tidak_dikenal'] = array_values(array_unique($hasil['tidak_dikenal']));

        return $hasil;
    }

    // ---- langkah-langkah ----

    private function buildIndex(string $jenis): void
    {
        $this->index = [];

        $komoditas = Commodity::aktif()->untukJenis($jenis)->with('aliases')->get();

        foreach ($komoditas as $k) {
            $this->index[$this->norm($k->nama)] = $k->id;
            foreach ($k->aliases as $a) {
                $this->index[$this->norm($a->alias)] = $k->id;
            }
        }
    }

    private function bacaSheet($sheet): array
    {
        // Batasi 60 kolom supaya tidak membengkak
        $maxKol = min(Coordinate::columnIndexFromString($sheet->getHighestColumn()), 60);
        $lastCol = Coordinate::stringFromColumnIndex($maxKol);
        $lastRow = $sheet->getHighestRow();

        // nilai mentah (angka tetap angka, teks tetap teks)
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

    private function bacaData(array $baris, int $idx, string $namaSheet, array &$hasil): void
    {
        $judul = $baris[$idx];

        // peta kolom: indeks kolom => commodity_id, dan daftar kolom tak dikenal
        $peta = [];
        $takDikenal = [];

        for ($c = 2; $c < count($judul); $c++) {
            $nama = trim((string) ($judul[$c] ?? ''));
            if ($nama === '') {
                continue;
            }
            $id = $this->index[$this->norm($nama)] ?? null;
            if ($id) {
                $peta[$c] = $id;
            } else {
                $takDikenal[$c] = $nama;
            }
        }

        $barisData = 0;
        $dilewati  = 0;
        $kosong    = 0;

        for ($i = $idx + 1; $i < count($baris); $i++) {
            $r = $baris[$i];

            // baris ringkasan (Rata-Rata, Maksimum, Minimum) atau baris kosong: No bukan angka
            if (! is_numeric($r[0] ?? null)) {
                if (trim((string) ($r[0] ?? '')) !== '' || trim((string) ($r[1] ?? '')) !== '') {
                    $dilewati++;
                }
                continue;
            }

            $tanggal = $this->parseTanggal($r[1] ?? null);
            if ($tanggal === null) {
                $hasil['peringatan'][] = "Lembar \"{$namaSheet}\" baris ".($i + 1).": tanggal tidak terbaca ({$r[1]}).";
                continue;
            }

            $barisData++;

            foreach ($peta as $c => $commodityId) {
                $harga = $this->parseHarga($r[$c] ?? null);
                if ($harga === null) {
                    $kosong++;
                    continue;
                }
                $hasil['rows'][] = [
                    'tanggal'      => $tanggal,
                    'commodity_id' => $commodityId,
                    'harga'        => $harga,
                    'lembar'       => $namaSheet,
                ];
            }

            // kolom tak dikenal yang berisi angka: laporkan
            foreach ($takDikenal as $c => $nama) {
                if ($this->parseHarga($r[$c] ?? null) !== null) {
                    $hasil['tidak_dikenal'][] = $nama;
                }
            }
        }

        $hasil['peringatan'][] = "Lembar \"{$namaSheet}\": {$barisData} hari data, {$dilewati} baris ringkasan dilewati, {$kosong} sel kosong atau nol.";
    }

    private function ringkas(array $rows): array
    {
        $tgl = array_column($rows, 'tanggal');

        return [
            'harga_terbaca'  => count($rows),
            'tanggal_awal'   => $tgl ? min($tgl) : null,
            'tanggal_akhir'  => $tgl ? max($tgl) : null,
            'per_komoditas'  => array_count_values(array_column($rows, 'commodity_id')),
        ];
    }

    // ---- pembantu ----

    private function norm($v): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $v)));
    }

    private function parseTanggal($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }

        // tanggal tersimpan sebagai angka serial Excel
        if (is_numeric($v) && (float) $v > 20000) {
            return ExcelDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }

        $t = trim((string) $v);

        // "01 Jun 2025" atau "1 Agu 2025"
        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\.?\s+(\d{4})$/', $t, $m)) {
            $bulan = self::BULAN[strtolower(substr($m[2], 0, 4))]
                ?? self::BULAN[strtolower(substr($m[2], 0, 3))]
                ?? null;
            if ($bulan && checkdate($bulan, (int) $m[1], (int) $m[3])) {
                return Carbon::create((int) $m[3], $bulan, (int) $m[1])->format('Y-m-d');
            }
            return null;
        }

        // "2025-06-01"
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) {
            return $t;
        }

        return null;
    }

    private function parseHarga($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            $angka = (float) $v;
        } else {
            $t = preg_replace('/[^\d.,]/', '', (string) $v); // buang "Rp", spasi, dll
            if ($t === '') {
                return null;
            }
            if (str_contains($t, '.') && str_contains($t, ',')) {
                $t = str_replace('.', '', $t);
                $t = str_replace(',', '.', $t);
            } elseif (str_contains($t, ',')) {
                $t = str_replace(',', '.', $t);
            } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $t)) {
                $t = str_replace('.', '', $t);
            }
            $angka = (float) $t;
        }

        return $angka > 0 ? $angka : null; // nol dianggap kosong
    }
}