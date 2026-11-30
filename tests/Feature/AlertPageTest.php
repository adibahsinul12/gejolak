<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\PriceAlert;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertPageTest extends TestCase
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

    public function test_halaman_peringatan_bisa_dibuka_semua_peran_dan_enumerator_dibatasi_pasarnya(): void
    {
        $admin    = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@harpa.test')->firstOrFail();
        $enumK1   = User::where('email', 'konsumen1@harpa.test')->firstOrFail();
        $pasarK1  = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $pasarK2  = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $telur    = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        PriceAlert::create([
            'tanggal'      => '2025-06-10',
            'commodity_id' => $telur->id,
            'market_id'    => $pasarK1->id,
            'jenis'        => 'konsumen',
            'metode'       => 'persen',
            'nilai'        => 8.5,
            'tingkat'      => 'sedang',
        ]);

        PriceAlert::create([
            'tanggal'      => '2025-06-11',
            'commodity_id' => $telur->id,
            'market_id'    => $pasarK2->id,
            'jenis'        => 'konsumen',
            'metode'       => 'zscore',
            'nilai'        => 3.45,
            'tingkat'      => 'tinggi',
        ]);

        // Admin & pimpinan melihat kedua pasar
        $this->actingAs($admin)->withSession(['jenis' => 'konsumen'])
            ->get(route('peringatan.index'))
            ->assertOk()
            ->assertSee('Pasar Konsumen 1')
            ->assertSee('Pasar Konsumen 2');

        $this->actingAs($pimpinan)->withSession(['jenis' => 'konsumen'])
            ->get(route('peringatan.index'))
            ->assertOk()
            ->assertSee('Z = +3,45');

        // Enumerator Konsumen 1 hanya melihat pasarnya sendiri, meski memaksa market_id = pasar K2
        $resp = $this->actingAs($enumK1)
            ->get(route('peringatan.index', ['market_id' => $pasarK2->id]));

        $resp->assertOk()
            ->assertSee('Pasar Konsumen 1')
            ->assertDontSee('Pasar Konsumen 2');
    }
}
