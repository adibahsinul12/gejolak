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

class ManualPriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_admin_dan_enumerator_bisa_simpan_dan_upsert_harga_manual(): void
    {
        $enumProdusen = User::where('email', 'produsen@harpa.test')->firstOrFail();
        $pasar        = Market::where('nama', 'Produsen')->firstOrFail();
        $telur        = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        $this->actingAs($enumProdusen)->post(route('harga-manual.store'), [
            'jenis'     => 'produsen',
            'market_id' => $pasar->id,
            'tanggal'   => '2025-07-01',
            'harga'     => [$telur->id => 28500],
        ])->assertRedirect();

        $baris = Price::where('commodity_id', $telur->id)->firstOrFail();
        $this->assertSame('manual', $baris->sumber);
        $this->assertNull($baris->import_id);
        $this->assertEquals(28500.0, $baris->harga);

        // Input ulang tanggal sama -> upsert (tetap 1 baris)
        $this->actingAs($enumProdusen)->post(route('harga-manual.store'), [
            'jenis'     => 'produsen',
            'market_id' => $pasar->id,
            'tanggal'   => '2025-07-01',
            'harga'     => [$telur->id => 29000],
        ])->assertRedirect();

        $this->assertSame(1, Price::count());
        $this->assertEquals(29000.0, Price::first()->harga);
    }

    public function test_enumerator_pasar_lain_dan_pimpinan_mendapat_403(): void
    {
        $enumProdusen = User::where('email', 'produsen@harpa.test')->firstOrFail();
        $pimpinan     = User::where('email', 'pimpinan@harpa.test')->firstOrFail();
        $pasarK1      = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $telur        = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        $this->actingAs($enumProdusen)->post(route('harga-manual.store'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarK1->id,
            'tanggal'   => '2025-07-01',
            'harga'     => [$telur->id => 29000],
        ])->assertStatus(403);

        $this->actingAs($pimpinan)->get(route('harga-manual.create'))->assertStatus(403);
        $this->actingAs($pimpinan)->post(route('harga-manual.store'), [])->assertStatus(403);
    }
}
