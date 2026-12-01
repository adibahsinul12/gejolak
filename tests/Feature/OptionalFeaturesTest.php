<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\StockRecord;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OptionalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_selisih_harga_telur_produsen_vs_konsumen_per_pasar(): void
    {
        $admin    = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@harpa.test')->firstOrFail();
        $enum     = User::where('email', 'produsen@harpa.test')->firstOrFail();
        $pasarP   = Market::where('nama', 'Produsen')->firstOrFail();
        $pasarK1  = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $telur    = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $telur->id, 'jenis' => 'produsen', 'market_id' => $pasarP->id, 'harga' => 25000, 'sumber' => 'impor']);
        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $telur->id, 'jenis' => 'konsumen', 'market_id' => $pasarK1->id, 'harga' => 30000, 'sumber' => 'impor']);

        $resp = $this->actingAs($admin)->get(route('grafik.selisih-telur', ['market_id' => $pasarK1->id]));
        $resp->assertOk()
            ->assertSee('+Rp5.000')
            ->assertSee('+20,0%');

        $this->assertEquals(5000.0, $resp->viewData('baris')[0]['selisih_rp']);
        $this->actingAs($pimpinan)->get(route('grafik.selisih-telur'))->assertOk();
        $this->actingAs($enum)->get(route('grafik.selisih-telur'))->assertStatus(403);
    }

    public function test_riwayat_stok_tampil_di_halaman_stok(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        StockRecord::create([
            'bulan'        => '2025-08',
            'commodity_id' => $telur->id,
            'jumlah'       => 800,
            'satuan'       => 'kg',
            'catatan'      => 'Stok Agustus',
            'user_id'      => $admin->id,
        ]);

        $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get(route('stok.index', ['bulan' => '2025-09']))
            ->assertOk()
            ->assertSee('Riwayat Stok Akhir Bulan')
            ->assertSee('2025-08')
            ->assertSee('Stok Agustus');
    }

    public function test_log_aktivitas_tercatat_dan_hanya_bisa_dibuka_admin(): void
    {
        $admin    = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@harpa.test')->firstOrFail();

        $this->post('/login', [
            'email'    => 'admin@harpa.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertGreaterThanOrEqual(1, ActivityLog::where('aksi', 'login')->count());

        $this->actingAs($admin)->get(route('admin.log.index'))
            ->assertOk()
            ->assertSee('Log Aktivitas Sistem')
            ->assertSee('login');

        $this->actingAs($pimpinan)->get(route('admin.log.index'))->assertStatus(403);
    }
}
