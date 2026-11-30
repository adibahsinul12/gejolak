<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\PriceAlert;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IsolationForestPipelineTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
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

    public function test_ekspor_fitur_membentuk_csv_dengan_header_benar_dan_melewati_baris_awal(): void
    {
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        // Buat 10 hari harga -> 7 baris awal dilewati (butuh 7 titik sebelumnya), tersisa 3 baris fitur
        for ($i = 1; $i <= 10; $i++) {
            Price::create([
                'tanggal'      => sprintf('2025-06-%02d', $i),
                'commodity_id' => $telur->id,
                'jenis'        => 'produsen',
                'market_id'    => $pasar->id,
                'harga'        => 28000 + ($i * 100),
                'sumber'       => 'impor',
            ]);
        }

        $outPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'harpa_fitur_'.uniqid().'.csv';
        $this->tmpFiles[] = $outPath;

        $this->artisan('harpa:ekspor-fitur', ['--keluaran' => $outPath])->assertSuccessful();
        $this->assertFileExists($outPath);

        $baris = array_map('str_getcsv', file($outPath));
        $this->assertSame(
            ['tanggal', 'commodity_id', 'market_id', 'jenis', 'harga', 'pct_1h', 'pct_7h', 'selisih_rata7', 'std7', 'rasio_rata30'],
            $baris[0]
        );
        // 1 header + 3 baris fitur (hari ke-8, 9, 10)
        $this->assertCount(4, $baris);
        $this->assertSame('2025-06-08', $baris[1][0]);
    }

    public function test_impor_iforest_hanya_menyimpan_label_minus_satu_idempoten_dan_tingkat_benar(): void
    {
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        $csvPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'harpa_if_hasil_'.uniqid().'.csv';
        $this->tmpFiles[] = $csvPath;

        $konten = implode("\n", [
            'tanggal,commodity_id,market_id,jenis,skor,label',
            "2025-06-01,{$telur->id},{$pasar->id},produsen,0.1200,1",    // normal -> tidak masuk
            "2025-06-02,{$telur->id},{$pasar->id},produsen,-0.2500,-1",  // skor paling negatif -> tinggi
            "2025-06-03,{$telur->id},{$pasar->id},produsen,-0.0500,-1",  // anomali -> sedang
            "2025-06-04,{$telur->id},{$pasar->id},produsen,-0.0200,-1",  // anomali -> sedang
        ]);
        file_put_contents($csvPath, $konten);

        $this->artisan('harpa:impor-iforest', ['berkas' => $csvPath])->assertSuccessful();

        $this->assertSame(3, PriceAlert::where('metode', 'isolation_forest')->count());

        $terburuk = PriceAlert::where('metode', 'isolation_forest')->whereDate('tanggal', '2025-06-02')->firstOrFail();
        $sedang   = PriceAlert::where('metode', 'isolation_forest')->whereDate('tanggal', '2025-06-03')->firstOrFail();

        $this->assertSame('tinggi', $terburuk->tingkat);
        $this->assertSame('sedang', $sedang->tingkat);

        // Idempoten: impor kedua tidak menggandakan dan mempertahankan ID
        $ids1 = PriceAlert::where('metode', 'isolation_forest')->orderBy('id')->pluck('id')->all();
        $this->artisan('harpa:impor-iforest', ['berkas' => $csvPath])->assertSuccessful();
        $this->assertSame($ids1, PriceAlert::where('metode', 'isolation_forest')->orderBy('id')->pluck('id')->all());
    }

    public function test_halaman_perbandingan_metode_menghitung_irisan_dan_kesesuaian_antar_pasar_konsumen(): void
    {
        $admin   = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $pasarK2 = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        // Pasar Konsumen 1 pada 2025-06-10: ditandai KETIGA metode (persen, zscore, isolation_forest)
        foreach ([
            ['persen', 12.0, 'sedang'],
            ['zscore', 3.2, 'tinggi'],
            ['isolation_forest', -0.15, 'tinggi'],
        ] as [$m, $val, $t]) {
            PriceAlert::create([
                'tanggal'      => '2025-06-10',
                'commodity_id' => $telur->id,
                'market_id'    => $pasarK1->id,
                'jenis'        => 'konsumen',
                'metode'       => $m,
                'nilai'        => $val,
                'tingkat'      => $t,
            ]);
        }

        // Pasar Konsumen 2 pada tanggal SAMA (2025-06-10): ditandai persen -> kesesuaian kedua pasar = 1
        PriceAlert::create([
            'tanggal'      => '2025-06-10',
            'commodity_id' => $telur->id,
            'market_id'    => $pasarK2->id,
            'jenis'        => 'konsumen',
            'metode'       => 'persen',
            'nilai'        => 9.0,
            'tingkat'      => 'sedang',
        ]);

        $resp = $this->actingAs($admin)
            ->withSession(['jenis' => 'konsumen'])
            ->get(route('perbandingan.index'));

        $resp->assertOk()
            ->assertSee('Kesesuaian Antar Pasar Konsumen');

        $ringkasan = collect($resp->viewData('ringkasan'))->keyBy('market_nama');
        $this->assertSame(1, $ringkasan['Pasar Konsumen 1']['ketiganya']);
        $this->assertSame(1, $ringkasan['Pasar Konsumen 1']['p_z']);
        $this->assertSame(1, $ringkasan['Pasar Konsumen 1']['p_if']);
        $this->assertSame(1, $ringkasan['Pasar Konsumen 1']['z_if']);

        $kesesuaian = $resp->viewData('kesesuaianPasar');
        $this->assertCount(1, $kesesuaian);
        $this->assertSame(1, $kesesuaian[0]['tanggal_kedua_pasar']);
    }
}
