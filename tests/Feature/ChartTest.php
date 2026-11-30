<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            MarketSeeder::class,
            UserSeeder::class,
            CommoditySeeder::class,
        ]);
    }

    public function test_skala_harian_menandai_kenaikan_dan_menghormati_jeda_maks_3_hari(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $ayam  = Commodity::where('nama', 'Ayam Ras Pedaging (Hidup)')->firstOrFail();

        // 01 Jun: 20000 -> 02 Jun: 22000 (+10%, selisih 1 hari => TANDA NAIK)
        // 02 Jun: 22000 -> 07 Jun: 26400 (+20%, selisih 5 hari > 3 => TIDAK DITANDAI)
        foreach ([
            ['2025-06-01', 20000],
            ['2025-06-02', 22000],
            ['2025-06-07', 26400],
        ] as [$tgl, $harga]) {
            Price::create([
                'tanggal'      => $tgl,
                'commodity_id' => $ayam->id,
                'jenis'        => 'produsen',
                'market_id'    => $pasar->id,
                'harga'        => $harga,
                'sumber'       => 'impor',
            ]);
        }

        $response = $this->actingAs($admin)
            ->withSession(['jenis' => 'produsen'])
            ->get(route('grafik.index', [
                'market_id'    => $pasar->id,
                'commodity_id' => $ayam->id,
                'skala'        => 'harian',
            ]));

        $response->assertOk();
        $baris = $response->viewData('baris');

        $this->assertCount(3, $baris);
        $this->assertNull($baris[0]['tanda']);
        $this->assertSame(1, $baris[1]['selisih_hari']);
        $this->assertSame('naik', $baris[1]['tanda']);

        // Jeda 5 hari (> 3 hari): perubahan +20% tetap tampil, tetapi tanda harus null
        $this->assertSame(5, $baris[2]['selisih_hari']);
        $this->assertSame(20.0, $baris[2]['ubah']);
        $this->assertNull($baris[2]['tanda']);
    }

    public function test_skala_mingguan_mengelompokkan_mgg1_sampai_mgg5_dan_ambang_telur_5_persen(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        // Tanggal tersebar di Mgg 1 (1-7), Mgg 2 (8-14), Mgg 3 (15-21), Mgg 4 (22-28), Mgg 5 (29-31)
        foreach ([
            ['2025-06-02', 20000], // Mgg 1: rata 20000
            ['2025-06-10', 21200], // Mgg 2: +6.0% (>= 5% => naik)
            ['2025-06-18', 21000], // Mgg 3: -0.9% (normal)
            ['2025-06-25', 19500], // Mgg 4: -7.1% (<= -5% => turun)
            ['2025-06-30', 19500], // Mgg 5: 0.0% (normal)
        ] as [$tgl, $harga]) {
            Price::create([
                'tanggal'      => $tgl,
                'commodity_id' => $telur->id,
                'jenis'        => 'produsen',
                'market_id'    => $pasar->id,
                'harga'        => $harga,
                'sumber'       => 'impor',
            ]);
        }

        $response = $this->actingAs($admin)
            ->withSession(['jenis' => 'produsen'])
            ->get(route('grafik.index', [
                'market_id'    => $pasar->id,
                'commodity_id' => $telur->id,
                'skala'        => 'mingguan',
            ]));

        $response->assertOk();
        $baris = $response->viewData('baris');

        $this->assertSame(5.0, $response->viewData('ambang'));
        $this->assertSame(
            ['Mgg 1 Jun 2025', 'Mgg 2 Jun 2025', 'Mgg 3 Jun 2025', 'Mgg 4 Jun 2025', 'Mgg 5 Jun 2025'],
            array_column($baris, 'label')
        );
        $this->assertSame('naik', $baris[1]['tanda']);
        $this->assertNull($baris[2]['tanda']);
        $this->assertSame('turun', $baris[3]['tanda']);
    }

    public function test_skala_bulanan_menghasilkan_satu_titik_per_bulan(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        foreach ([
            ['2025-06-01', 28000],
            ['2025-06-15', 29000],
            ['2025-07-05', 30000],
            ['2025-07-20', 31000],
        ] as [$tgl, $harga]) {
            Price::create([
                'tanggal'      => $tgl,
                'commodity_id' => $telur->id,
                'jenis'        => 'produsen',
                'market_id'    => $pasar->id,
                'harga'        => $harga,
                'sumber'       => 'impor',
            ]);
        }

        $response = $this->actingAs($admin)
            ->withSession(['jenis' => 'produsen'])
            ->get(route('grafik.index', [
                'market_id'    => $pasar->id,
                'commodity_id' => $telur->id,
                'skala'        => 'bulanan',
            ]));

        $response->assertOk();
        $baris = $response->viewData('baris');

        $this->assertCount(2, $baris);
        $this->assertSame(['Jun 2025', 'Jul 2025'], array_column($baris, 'label'));
        $this->assertEquals(28500.0, $baris[0]['rata']);
        $this->assertEquals(30500.0, $baris[1]['rata']);
    }

    public function test_mode_konsumen_kosong_menampilkan_pesan_belum_ada_data(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['jenis' => 'konsumen'])
            ->get(route('grafik.index'))
            ->assertOk()
            ->assertSee('Belum ada data harga untuk pilihan ini.');
    }

    public function test_pimpinan_bisa_buka_grafik_dan_enumerator_dibatasi_ke_pasarnya(): void
    {
        $pimpinan   = User::where('email', 'pimpinan@harpa.test')->firstOrFail();
        $enumK1     = User::where('email', 'konsumen1@harpa.test')->firstOrFail();
        $pasarK2    = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $beras      = Commodity::where('nama', 'Beras Premium')->firstOrFail();

        // Masukkan data hanya di Pasar Konsumen 2
        Price::create([
            'tanggal'      => '2025-06-01',
            'commodity_id' => $beras->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK2->id,
            'harga'        => 16000,
            'sumber'       => 'impor',
        ]);

        // Pimpinan dapat membuka /grafik
        $this->actingAs($pimpinan)
            ->withSession(['jenis' => 'konsumen'])
            ->get(route('grafik.index'))
            ->assertOk();

        // Enumerator Konsumen 1 mencoba memaksa market_id = Pasar Konsumen 2 -> tetap fallback ke Pasar Konsumen 1
        $resp = $this->actingAs($enumK1)
            ->get(route('grafik.index', [
                'market_id'    => $pasarK2->id,
                'commodity_id' => $beras->id,
            ]));

        $resp->assertOk();
        $this->assertSame($enumK1->market_id, $resp->viewData('marketId'));
        $this->assertCount(0, $resp->viewData('baris'));
    }
}
