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

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_arsip_menampilkan_data_terfilter_dan_enumerator_dibatasi_pasarnya(): void
    {
        $admin   = User::where('username', 'admin')->firstOrFail();
        $enumK1  = User::where('username', 'konsumen1')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $pasarK2 = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();
        $beras   = Commodity::where('nama', 'Beras Premium')->firstOrFail();

        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $telur->id, 'jenis' => 'konsumen', 'market_id' => $pasarK1->id, 'harga' => 28000, 'sumber' => 'manual']);
        Price::create(['tanggal' => '2025-06-02', 'commodity_id' => $beras->id, 'jenis' => 'konsumen', 'market_id' => $pasarK2->id, 'harga' => 15500, 'sumber' => 'impor']);

        $resp = $this->actingAs($admin)->withSession(['jenis' => 'konsumen'])
            ->get(route('arsip.index', ['cari' => 'Telur']));

        $resp->assertOk()
            ->assertSee('Rp28.000')
            ->assertDontSee('Rp15.500');
        $this->assertSame(1, $resp->viewData('prices')->total());

        $respEnum = $this->actingAs($enumK1)
            ->get(route('arsip.index', ['market_id' => $pasarK2->id]));

        $respEnum->assertOk()
            ->assertSee('Pasar Konsumen 1')
            ->assertDontSee('Pasar Konsumen 2');
        $this->assertSame(1, $respEnum->viewData('prices')->total());
    }

    public function test_arsip_ekspor_excel_berjalan_normal(): void
    {
        $pimpinan = User::where('username', 'pimpinan')->firstOrFail();
        $pasarK1  = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $telur    = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        Price::create([
            'tanggal' => '2025-06-01',
            'commodity_id' => $telur->id,
            'jenis' => 'konsumen',
            'market_id' => $pasarK1->id,
            'harga' => 28500,
            'sumber' => 'impor',
        ]);

        $resp = $this->actingAs($pimpinan)
            ->withSession(['jenis' => 'konsumen'])
            ->get(route('arsip.ekspor', ['dari' => '2025-06-01', 'sampai' => '2025-06-30']));

        $resp->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $resp->headers->get('Content-Type')
        );
    }

    public function test_arsip_ringkasan_bulanan_merangkum_per_bulan(): void
    {
        $admin   = User::where('username', 'admin')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        Price::create(['tanggal' => '2025-09-01', 'commodity_id' => $telur->id, 'jenis' => 'konsumen', 'market_id' => $pasarK1->id, 'harga' => 28000, 'sumber' => 'impor']);
        Price::create(['tanggal' => '2025-09-02', 'commodity_id' => $telur->id, 'jenis' => 'konsumen', 'market_id' => $pasarK1->id, 'harga' => 30000, 'sumber' => 'impor']);

        $resp = $this->actingAs($admin)
            ->withSession(['jenis' => 'konsumen'])
            ->get(route('arsip.index', ['tampilan' => 'bulanan']));

        $resp->assertOk()
            ->assertSee('Sep 2025')
            ->assertSee('Rp29.000')
            ->assertSee('Lihat Harian');
        $this->assertCount(1, $resp->viewData('rekapBulanan'));
    }
}
