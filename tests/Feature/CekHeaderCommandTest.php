<?php

namespace Tests\Feature;

use App\Models\Market;
use App\Models\Price;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CekHeaderCommandTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([
            MarketSeeder::class,
            UserSeeder::class,
            CommoditySeeder::class,
        ]);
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

    private function buatBerkasKonsumenSintetis(float $offsetHarga = 0): string
    {
        $ss = new Spreadsheet();

        // 26 kolom komoditas konsumen (termasuk alias Garam Halus Beryodium + 1 kolom tak dikenal)
        $headers = [
            'No', 'Tanggal',
            'Beras Premium', 'Beras Medium', 'Beras Medium Non SPHP', 'Beras Khusus (Lokal)', 'Beras SPHP',
            'Jagung Tk Peternak', 'Kedelai Biji Kering (Impor)',
            'Bawang Merah', 'Bawang Putih Bonggol',
            'Cabai Merah Keriting', 'Cabai Merah Besar', 'Cabai Rawit Merah',
            'Daging Sapi Murni', 'Daging Ayam Ras', 'Daging Kerbau Beku (Impor)', 'Daging Kerbau Segar (Lokal)',
            'Telur Ayam Ras', 'Gula Konsumsi', 'Minyak Goreng Kemasan', 'Minyak Goreng Curah', 'Minyakita',
            'Tepung Terigu (Curah)', 'Tepung Terigu Kemasan',
            'Ikan Kembung', 'Ikan Tongkol', 'Ikan Bandeng',
            'Garam Halus Beryodium', // alias -> Garam Konsumsi
            'Beras Khusus Uji Baru', // kolom tak dikenal
        ];

        $baris = [
            ['Laporan Rata-Rata Harian Panel Harga Pangan Konsumen'],
            [],
            $headers,
        ];

        for ($hari = 1; $hari <= 5; $hari++) {
            $r = [$hari, sprintf('%02d Jun 2025', $hari)];
            for ($k = 2; $k < count($headers); $k++) {
                $r[] = 15000 + ($k * 200) + ($hari * 100) + $offsetHarga;
            }
            $baris[] = $r;
        }

        $s1 = $ss->getActiveSheet();
        $s1->setTitle('Juni 2025');
        $s1->fromArray($baris, null, 'A1');

        // Lembar duplikat "Laporan (2)"
        $s2 = $ss->createSheet();
        $s2->setTitle('Laporan (2)');
        $s2->fromArray($baris, null, 'A1');

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'harpa_konsumen_'.uniqid().'.xlsx';
        (new Xlsx($ss))->save($path);
        $this->tmpFiles[] = $path;

        return $path;
    }

    public function test_command_cek_header_menampilkan_cocok_alias_tak_dikenal_dan_peringatan_duplikat(): void
    {
        $path = $this->buatBerkasKonsumenSintetis();

        $this->artisan('harpa:cek-header', [
            'berkas' => $path,
            'jenis'  => 'konsumen',
        ])
            ->expectsOutputToContain('Juni 2025')
            ->expectsOutputToContain('Garam Halus Beryodium -> Garam Konsumsi [lewat alias]')
            ->expectsOutputToContain('Beras Khusus Uji Baru')
            ->expectsOutputToContain('Laporan (2)')
            ->expectsOutputToContain('duplikat')
            ->assertSuccessful();
    }

    public function test_impor_dua_pasar_konsumen_tersimpan_terpisah_tanpa_saling_menimpa(): void
    {
        $admin   = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $pasarK2 = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();

        $pathK1 = $this->buatBerkasKonsumenSintetis(0);
        $pathK2 = $this->buatBerkasKonsumenSintetis(1000);

        // Impor Pasar Konsumen 1
        $up1 = new UploadedFile($pathK1, 'konsumen1.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($admin)->post(route('import.preview'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarK1->id,
            'berkas'    => $up1,
        ])->assertOk();

        $this->actingAs($admin)->post(route('import.store'), [
            'lembar' => ['Juni 2025'],
        ])->assertRedirect(route('import.index'));

        // Impor Pasar Konsumen 2
        $up2 = new UploadedFile($pathK2, 'konsumen2.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($admin)->post(route('import.preview'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarK2->id,
            'berkas'    => $up2,
        ])->assertOk();

        $this->actingAs($admin)->post(route('import.store'), [
            'lembar' => ['Juni 2025'],
        ])->assertRedirect(route('import.index'));

        // 27 komoditas konsumen cocok x 5 hari = 135 baris per pasar, total 270 baris terpisah
        $countK1 = Price::where('jenis', 'konsumen')->where('market_id', $pasarK1->id)->count();
        $countK2 = Price::where('jenis', 'konsumen')->where('market_id', $pasarK2->id)->count();

        $this->assertSame(135, $countK1);
        $this->assertSame(135, $countK2);
        $this->assertSame(270, Price::where('jenis', 'konsumen')->count());
    }
}
