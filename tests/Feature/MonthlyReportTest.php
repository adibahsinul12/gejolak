<?php

namespace Tests\Feature;

use App\Models\AlertReason;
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

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_laporan_bulanan_dan_ekspor_excel_berjalan_normal(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $telur->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 28000, 'sumber' => 'impor']);
        Price::create(['tanggal' => '2025-06-02', 'commodity_id' => $telur->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 30000, 'sumber' => 'impor']);

        $alert = PriceAlert::create([
            'tanggal'      => '2025-06-02',
            'commodity_id' => $telur->id,
            'market_id'    => $pasar->id,
            'jenis'        => 'produsen',
            'metode'       => 'persen',
            'nilai'        => 7.1,
            'tingkat'      => 'sedang',
        ]);
        AlertReason::create([
            'price_alert_id' => $alert->id,
            'catatan'        => 'Permintaan naik akhir pekan',
            'user_id'        => $admin->id,
        ]);

        $resp = $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get(route('laporan.bulanan', ['market_id' => $pasar->id, 'bulan' => '2025-06']));

        $resp->assertOk()
            ->assertSee('Telur Ayam Ras')
            ->assertSee('Rp29.000')
            ->assertSee('Permintaan naik akhir pekan');

        $ekspor = $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get(route('laporan.bulanan.ekspor', ['market_id' => $pasar->id, 'bulan' => '2025-06']));

        $ekspor->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $ekspor->headers->get('content-type'));
    }
}
