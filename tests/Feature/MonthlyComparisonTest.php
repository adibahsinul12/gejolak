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

class MonthlyComparisonTest extends TestCase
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

    public function test_bulan_tidak_berurutan_menampilkan_bulan_sebelumnya_tidak_punya_data(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        // Data Juni 2025 dan September 2025 (Agustus 2025 kosong)
        Price::create([
            'tanggal'      => '2025-06-10',
            'commodity_id' => $telur->id,
            'jenis'        => 'produsen',
            'market_id'    => $pasar->id,
            'harga'        => 26000,
            'sumber'       => 'impor',
        ]);
        Price::create([
            'tanggal'      => '2025-09-10',
            'commodity_id' => $telur->id,
            'jenis'        => 'produsen',
            'market_id'    => $pasar->id,
            'harga'        => 30000,
            'sumber'       => 'impor',
        ]);

        // Pilih September 2025 -> bulan sebelumnya WAJIB Agustus 2025 (kosong), bukan Juni 2025
        $resp = $this->actingAs($admin)
            ->withSession(['jenis' => 'produsen'])
            ->get(route('grafik.bulanan-banding', [
                'market_id' => $pasar->id,
                'bulan'     => '2025-09',
            ]));

        $resp->assertOk()
            ->assertSee('Agu 2025')
            ->assertSee('Bulan sebelumnya tidak punya data');

        $baris = $resp->viewData('baris');
        $this->assertCount(1, $baris);
        $this->assertNull($baris[0]['avg_lalu']);
        $this->assertNull($baris[0]['selisih_rp']);
        $this->assertNull($baris[0]['ubah']);
        $this->assertNull($baris[0]['tanda']);
    }

    public function test_dua_bulan_berurutan_menghitung_selisih_persen_dan_gejolak_akurat(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();
        $ayam  = Commodity::where('nama', 'Ayam Ras Pedaging (Hidup)')->firstOrFail();

        // Telur (ambang 5%): Agu rata 20000, Sep rata 22000 -> +2000 (+10.0%) => naik
        Price::create(['tanggal' => '2025-08-05', 'commodity_id' => $telur->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 20000, 'sumber' => 'impor']);
        Price::create(['tanggal' => '2025-09-05', 'commodity_id' => $telur->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 22000, 'sumber' => 'impor']);

        // Ayam (ambang 10%): Agu rata 25000, Sep rata 26000 -> +1000 (+4.0%) => normal
        Price::create(['tanggal' => '2025-08-05', 'commodity_id' => $ayam->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 25000, 'sumber' => 'impor']);
        Price::create(['tanggal' => '2025-09-05', 'commodity_id' => $ayam->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 26000, 'sumber' => 'impor']);

        $resp = $this->actingAs($admin)
            ->withSession(['jenis' => 'produsen'])
            ->get(route('grafik.bulanan-banding', [
                'market_id' => $pasar->id,
                'bulan'     => '2025-09',
            ]));

        $resp->assertOk();
        $baris = collect($resp->viewData('baris'))->keyBy(fn ($b) => $b['commodity']->nama);

        $this->assertEquals(2000.0, $baris['Telur Ayam Ras']['selisih_rp']);
        $this->assertEquals(10.0, $baris['Telur Ayam Ras']['ubah']);
        $this->assertSame('naik', $baris['Telur Ayam Ras']['tanda']);

        $this->assertEquals(1000.0, $baris['Ayam Ras Pedaging (Hidup)']['selisih_rp']);
        $this->assertEquals(4.0, $baris['Ayam Ras Pedaging (Hidup)']['ubah']);
        $this->assertNull($baris['Ayam Ras Pedaging (Hidup)']['tanda']);
        $this->assertSame(1, $resp->viewData('jumlahGejolak'));
    }

    public function test_enumerator_tidak_bisa_melihat_pasar_lain(): void
    {
        $enumK1  = User::where('email', 'konsumen1@harpa.test')->firstOrFail();
        $pasarK2 = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $beras   = Commodity::where('nama', 'Beras Premium')->firstOrFail();

        Price::create([
            'tanggal'      => '2025-09-10',
            'commodity_id' => $beras->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK2->id,
            'harga'        => 16000,
            'sumber'       => 'impor',
        ]);

        $resp = $this->actingAs($enumK1)->get(route('grafik.bulanan-banding', [
            'market_id' => $pasarK2->id,
            'bulan'     => '2025-09',
        ]));

        $resp->assertOk();
        $this->assertSame($enumK1->market_id, $resp->viewData('marketId'));
        $this->assertCount(0, $resp->viewData('baris'));
    }
}
