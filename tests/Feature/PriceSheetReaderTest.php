<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Services\PriceSheetReader;
use Database\Seeders\CommoditySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PriceSheetReaderTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CommoditySeeder::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->tmpFiles as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        parent::tearDown();
    }

    private function simpanSpreadsheet(Spreadsheet $spreadsheet): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'harpa_test_'.uniqid().'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $this->tmpFiles[] = $path;

        return $path;
    }

    public function test_membaca_format_a_tanggal_indonesia_serial_harga_nol_dan_ringkasan(): void
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Juni 2025');

        // Format A: baris 1-5 blok identitas, baris 6 kosong, baris 7 header
        $sheet->fromArray([
            [null, 'Laporan Enumerator Panel Harga Pangan'],
            [null, 'Nama', ':', 'Enumerator Produsen'],
            [null, 'Kab/Kota', ':', 'Kota Singkawang'],
            [null, 'Periode', ':', 'Juni 2025'],
            [null, 'Keterangan', ':', 'Uji'],
            [],
            ['No', 'Tanggal', 'Ayam Ras Pedaging (Hidup)', 'Telur Ayam Ras', 'Stok Pakan', 'Harga HET', 'Komoditas Baru Uji'],
            [1, '01 Jun 2025', 22000, 'Rp.28.500', 100, 30000, 15000],
            [2, '1 Agu 2025', 0, "Rp\u{00A0}29.000,00", 120, 30000, 15500],
            [3, '03 Agt 2025', '-', 29500, 110, 30000, 16000],
            [4, '02 Agustus 2025', 23500, 0, 90, 30000, 16500],
            [5, ExcelDate::PHPToExcel(new \DateTime('2025-06-05')), 24000, 28000, 80, 30000, 17000],
            // Tiga baris ringkasan harus dilewati
            ['Rata-Rata', '', 'Rp.17.781', 'Rp.28.750', '', '', ''],
            ['Maksimum', '', 'Rp.24.000', 'Rp.29.500', '', '', ''],
            ['Minimum', '', 'Rp.22.000', 'Rp.28.000', '', '', ''],
        ], null, 'A1');

        $path = $this->simpanSpreadsheet($ss);
        $reader = new PriceSheetReader();
        $hasil = $reader->read($path, 'produsen');

        $ayamId = Commodity::where('nama', 'Ayam Ras Pedaging (Hidup)')->value('id');
        $telurId = Commodity::where('nama', 'Telur Ayam Ras')->value('id');

        // Baris 1: 2 harga, baris 2: 1 harga (0 diabaikan), baris 3: 1 harga ('-' diabaikan), baris 4: 1 harga, baris 5: 2 harga = 7 harga
        $this->assertCount(7, $hasil['rows']);
        $this->assertSame(5, $hasil['lembar'][0]['jumlah_hari']);
        $this->assertTrue($hasil['lembar'][0]['terpilih_default']);

        // Pastikan baris ringkasan tidak masuk dan tanggal serial/teks benar
        $tanggalTerbaca = array_unique(array_column($hasil['rows'], 'tanggal'));
        $this->assertContains('2025-06-01', $tanggalTerbaca);
        $this->assertContains('2025-08-01', $tanggalTerbaca);
        $this->assertContains('2025-08-02', $tanggalTerbaca);
        $this->assertContains('2025-06-05', $tanggalTerbaca);

        // Pastikan kolom stok/HET diabaikan dan kolom tak dikenal tercatat tanpa gagal
        $this->assertSame(['Komoditas Baru Uji'], $hasil['tidak_dikenal']);

        // Cek harga Rp.28.500 dan Rp 29.000,00 ter-parse tepat
        $telurBaris = array_values(array_filter($hasil['rows'], fn ($r) => $r['commodity_id'] === $telurId));
        $this->assertEquals(28500.0, $telurBaris[0]['harga']);
        $this->assertEquals(29000.0, $telurBaris[1]['harga']);
        $this->assertNotEmpty(array_filter($hasil['rows'], fn ($r) => $r['commodity_id'] === $ayamId));
    }

    public function test_membaca_format_b_normalisasi_header_dan_alias_komoditas(): void
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Rata Harian');

        // Format B: baris 1 judul, baris 2 kosong, baris 3 header dengan newline & spasi ganda
        $sheet->fromArray([
            ['Laporan Rata-Rata Harian Panel Harga Pangan'],
            [],
            ['No', 'Tanggal', "Garam\nHalus   Beryodium", "Beras   Premium\n(Kg)"],
            [1, '01/06/2025', 12000, 15000],
            [2, '02-06-2025', 12500, 15200],
            [3, '2025-06-03', 13000, 15400],
            [4, '04 Jun 2025', 13000, 15500],
            [5, '05 Jun 2025', 13200, 15600],
        ], null, 'A1');

        $path = $this->simpanSpreadsheet($ss);
        $hasil = (new PriceSheetReader())->read($path, 'konsumen');

        $garamId = Commodity::where('nama', 'Garam Konsumsi')->value('id');

        // Alias "Garam Halus Beryodium" (dengan newline & spasi ganda) harus cocok ke "Garam Konsumsi"
        $garamRows = array_filter($hasil['rows'], fn ($r) => $r['commodity_id'] === $garamId);
        $this->assertCount(5, $garamRows);
        $this->assertContains('Beras Premium (Kg)', $hasil['tidak_dikenal']);
    }

    public function test_deteksi_lembar_duplikat_beda_bulan_hampir_kosong_dan_dedup_lintas_lembar(): void
    {
        $ss = new Spreadsheet();

        // Lembar 1: valid utama (5 hari Jun 2025)
        $s1 = $ss->getActiveSheet();
        $s1->setTitle('Laporan');
        $s1->fromArray([
            ['Laporan'],
            [],
            ['No', 'Tanggal', 'Telur Ayam Ras'],
            [1, '01 Jun 2025', 28000],
            [2, '02 Jun 2025', 28500],
            [3, '03 Jun 2025', 29000],
            [4, '04 Jun 2025', 29000],
            [5, '05 Jun 2025', 29500],
        ], null, 'A1');

        // Lembar 2: "Laporan (2)" duplikat sebagian (1 sama, 1 konflik harga)
        $s2 = $ss->createSheet();
        $s2->setTitle('Laporan (2)');
        $s2->fromArray([
            ['Laporan Duplikat'],
            [],
            ['No', 'Tanggal', 'Telur Ayam Ras'],
            [1, '01 Jun 2025', 28000], // duplikat sama
            [2, '02 Jun 2025', 31000], // konflik harga berbeda
            [3, '06 Jun 2025', 30000], // tanggal baru
        ], null, 'A1');

        // Lembar 3: nama "Maret" tapi isi Feb 2025 dan hanya 2 hari (< 5 hari)
        $s3 = $ss->createSheet();
        $s3->setTitle('Maret');
        $s3->fromArray([
            ['Judul'],
            [],
            ['No', 'Tanggal', 'Telur Ayam Ras'],
            [1, '01 Feb 2025', 27000],
            [2, '02 Feb 2025', 27500],
        ], null, 'A1');

        $path = $this->simpanSpreadsheet($ss);
        $reader = new PriceSheetReader();

        // Pratinjau default: hanya lembar 1 tercentang
        $pratinjau = $reader->read($path, 'produsen');
        $this->assertTrue($pratinjau['lembar'][0]['terpilih_default']);
        $this->assertFalse($pratinjau['lembar'][1]['terpilih_default']);
        $this->assertFalse($pratinjau['lembar'][2]['terpilih_default']);
        $this->assertCount(5, $pratinjau['rows']);

        // Peringatan duplikat pada Laporan (2)
        $peringatanS2 = implode(' ', $pratinjau['lembar'][1]['daftar_peringatan']);
        $this->assertStringContainsString('duplikat', strtolower($peringatanS2));

        // Peringatan beda bulan & < 5 hari pada lembar "Maret"
        $peringatanS3 = implode(' ', $pratinjau['lembar'][2]['daftar_peringatan']);
        $this->assertStringContainsString('Maret', $peringatanS3);
        $this->assertStringContainsString('Februari', $peringatanS3);
        $this->assertStringContainsString('< 5 hari', $peringatanS3);

        // Jika pengguna memilih lembar 1 dan 2 sekaligus: dedup mempertahankan data pertama
        $gabung = $reader->read($path, 'produsen', ['Laporan', 'Laporan (2)']);
        $this->assertSame(1, $gabung['duplikat_sama']);
        $this->assertSame(1, $gabung['duplikat_konflik']);
        $this->assertCount(6, $gabung['rows']); // 5 dari lembar 1 + 1 tanggal baru dari lembar 2

        // Pastikan 02 Jun 2025 tetap harga lembar pertama (28500), bukan 31000
        $tgl2 = array_values(array_filter($gabung['rows'], fn ($r) => $r['tanggal'] === '2025-06-02'));
        $this->assertEquals(28500.0, $tgl2[0]['harga']);
    }

    public function test_berkas_rusak_melempar_exception_terkendali(): void
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'harpa_corrupt_'.uniqid().'.xlsx';
        file_put_contents($path, 'bukan file excel yang sah');
        $this->tmpFiles[] = $path;

        $this->expectException(\RuntimeException::class);
        (new PriceSheetReader())->read($path, 'produsen');
    }

    public function test_ringkas_bulanan_memecah_dua_bulan_dalam_satu_lembar(): void
    {
        $reader = new PriceSheetReader();
        $rows = [
            ['tanggal' => '2025-09-01', 'commodity_id' => 1, 'harga' => 28000],
            ['tanggal' => '2025-09-02', 'commodity_id' => 1, 'harga' => 28500],
            ['tanggal' => '2025-10-01', 'commodity_id' => 1, 'harga' => 29000],
            ['tanggal' => '2025-10-02', 'commodity_id' => 1, 'harga' => 29500],
            ['tanggal' => '2025-10-03', 'commodity_id' => 1, 'harga' => 30000],
        ];

        $ringkas = $reader->ringkasBulanan($rows);

        $this->assertCount(2, $ringkas);
        $this->assertSame('2025-09', $ringkas[0]['ym']);
        $this->assertSame('September 2025', $ringkas[0]['label']);
        $this->assertSame(2, $ringkas[0]['hari_terisi']);
        $this->assertSame(30, $ringkas[0]['hari_kalender']);
        $this->assertSame(28, $ringkas[0]['hari_kurang']);

        $this->assertSame('2025-10', $ringkas[1]['ym']);
        $this->assertSame('Oktober 2025', $ringkas[1]['label']);
        $this->assertSame(3, $ringkas[1]['hari_terisi']);
        $this->assertSame(31, $ringkas[1]['hari_kalender']);
    }
}
