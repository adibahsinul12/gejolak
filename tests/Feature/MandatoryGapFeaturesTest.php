<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\ThresholdSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MandatoryGapFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([
            MarketSeeder::class,
            UserSeeder::class,
            CommoditySeeder::class,
            ThresholdSeeder::class,
        ]);
    }

    public function test_peringatan_validasi_pasar_bila_enumerator_header_tidak_cocok(): void
    {
        $admin   = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();

        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Juni 2025');
        $sheet->fromArray([
            [null, 'Laporan Enumerator Panel Harga Pangan'],
            [null, 'Enumerator', ':', 'Enumerator Konsumen 2'], // tidak cocok dengan Pasar Konsumen 1!
            [null, 'Kab/Kota', ':', 'Kota Singkawang'],
            [null, 'Periode', ':', 'Juni 2025'],
            [],
            [],
            ['No', 'Tanggal', 'Telur Ayam Ras'],
            [1, '01 Jun 2025', 28000],
            [2, '02 Jun 2025', 28500],
            [3, '03 Jun 2025', 29000],
            [4, '04 Jun 2025', 29000],
            [5, '05 Jun 2025', 29500],
        ], null, 'A1');

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'harpa_val_pasar_'.uniqid().'.xlsx';
        (new Xlsx($ss))->save($tmpPath);
        $upload = new UploadedFile($tmpPath, 'salah_pasar.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $resp = $this->actingAs($admin)->post(route('import.preview'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarK1->id,
            'berkas'    => $upload,
        ]);

        $resp->assertOk()
            ->assertSee('Peringatan Validasi Pasar:')
            ->assertSee('Enumerator Konsumen 2');
    }

    public function test_admin_bisa_atur_jendela_zscore_dan_parameter_iforest(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.ambang.update'), [
            'ambang' => [
                $telur->id => ['persen' => 6, 'aktif' => 1],
            ],
            'zscore_jendela'        => 14,
            'iforest_contamination' => 0.08,
            'iforest_min_rows'      => 25,
        ])->assertRedirect(route('admin.ambang.index'));

        $this->assertSame('14', AppSetting::getValue('zscore_jendela'));
        $this->assertSame('0.08', AppSetting::getValue('iforest_contamination'));
        $this->assertSame('25', AppSetting::getValue('iforest_min_rows'));
    }

    public function test_dua_pasar_konsumen_dalam_satu_grafik_dan_selisih_antar_pasar(): void
    {
        $admin   = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $pasarK2 = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $telur->id, 'jenis' => 'konsumen', 'market_id' => $pasarK1->id, 'harga' => 30000, 'sumber' => 'impor']);
        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $telur->id, 'jenis' => 'konsumen', 'market_id' => $pasarK2->id, 'harga' => 28000, 'sumber' => 'impor']);

        $resp = $this->actingAs($admin)
            ->withSession(['jenis' => 'konsumen'])
            ->get(route('grafik.index', [
                'market_id'    => 'semua',
                'commodity_id' => $telur->id,
                'skala'        => 'harian',
            ]));

        $resp->assertOk()
            ->assertSee('Pasar Konsumen 1')
            ->assertSee('Pasar Konsumen 2')
            ->assertSee('+Rp2.000');

        $this->assertTrue($resp->viewData('bandingPasar'));
        // 2 pasar konsumen + 1 garis putus-putus Rata-Rata Kota (tampilan saja)
        $this->assertCount(3, $resp->viewData('datasetsBanding'));
        $this->assertEquals(2000.0, $resp->viewData('barisBanding')[0]['selisih_rp']);
        $this->assertEquals(29000.0, $resp->viewData('barisBanding')[0]['rata_kota']);
    }
}
