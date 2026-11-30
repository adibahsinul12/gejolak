<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\Threshold;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\ThresholdSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThresholdTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            MarketSeeder::class,
            UserSeeder::class,
            CommoditySeeder::class,
            ThresholdSeeder::class,
        ]);
    }

    public function test_seeder_mengisi_ambang_hanya_untuk_komoditas_dipantau(): void
    {
        $jumlahDipantau = Commodity::where('dipantau', true)->count();
        $this->assertSame($jumlahDipantau, Threshold::count());

        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();
        $cabai = Commodity::where('nama', 'Cabai Rawit Merah')->firstOrFail();
        $beras = Commodity::where('nama', 'Beras Premium')->firstOrFail();

        $this->assertEquals(5.0, $telur->threshold->persen);
        $this->assertEquals(15.0, $cabai->threshold->persen);
        $this->assertNull($beras->threshold);
    }

    public function test_admin_bisa_ubah_ambang_dan_langsung_berpengaruh_di_grafik(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $ayam  = Commodity::where('nama', 'Ayam Ras Pedaging (Hidup)')->firstOrFail();

        // Kenaikan +8% (20000 -> 21600): awalnya ambang 10% => tidak ditandai
        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $ayam->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 20000, 'sumber' => 'impor']);
        Price::create(['tanggal' => '2025-06-02', 'commodity_id' => $ayam->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 21600, 'sumber' => 'impor']);

        $this->actingAs($admin)->get(route('admin.ambang.index'))
            ->assertOk()
            ->assertSee('Ayam Ras Pedaging (Hidup)');

        // Sebelum diubah (ambang 10%): +8% bukan gejolak
        $sebelum = $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get(route('grafik.index', ['market_id' => $pasar->id, 'commodity_id' => $ayam->id, 'skala' => 'harian']));
        $this->assertNull($sebelum->viewData('baris')[1]['tanda']);

        // Admin turunkan ambang ayam menjadi 5%
        $this->actingAs($admin)->post(route('admin.ambang.update'), [
            'ambang' => [
                $ayam->id => ['persen' => 5, 'aktif' => 1],
            ],
        ])->assertRedirect(route('admin.ambang.index'));

        $this->assertEquals(5.0, $ayam->fresh()->threshold->persen);

        // Setelah diubah (ambang 5%): +8% langsung ditandai naik
        $sesudah = $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get(route('grafik.index', ['market_id' => $pasar->id, 'commodity_id' => $ayam->id, 'skala' => 'harian']));
        $this->assertSame('naik', $sesudah->viewData('baris')[1]['tanda']);

        // Nonaktifkan ambang -> tidak lagi ditandai di grafik
        $this->actingAs($admin)->post(route('admin.ambang.update'), [
            'ambang' => [
                $ayam->id => ['persen' => 5, 'aktif' => 0],
            ],
        ])->assertRedirect(route('admin.ambang.index'));

        $nonaktif = $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get(route('grafik.index', ['market_id' => $pasar->id, 'commodity_id' => $ayam->id, 'skala' => 'harian']));
        $this->assertNull($nonaktif->viewData('baris')[1]['tanda']);
    }

    public function test_enumerator_dan_pimpinan_mendapat_403_di_admin_ambang(): void
    {
        $enum     = User::where('email', 'produsen@harpa.test')->firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@harpa.test')->firstOrFail();

        $this->actingAs($enum)->get(route('admin.ambang.index'))->assertStatus(403);
        $this->actingAs($enum)->post(route('admin.ambang.update'), [])->assertStatus(403);

        $this->actingAs($pimpinan)->get(route('admin.ambang.index'))->assertStatus(403);
        $this->actingAs($pimpinan)->post(route('admin.ambang.update'), [])->assertStatus(403);
    }

    public function test_grafik_konsumen_menampilkan_garis_acuan_perwali(): void
    {
        $admin   = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $telur->id, 'jenis' => 'konsumen', 'market_id' => $pasarK1->id, 'harga' => 28000, 'sumber' => 'impor']);

        $resp = $this->actingAs($admin)
            ->withSession(['jenis' => 'konsumen'])
            ->get(route('grafik.index', ['market_id' => $pasarK1->id, 'commodity_id' => $telur->id]));

        $resp->assertOk()
            ->assertSee('Perwali Singkawang 36/2024');
        $this->assertEquals(35000.0, $resp->viewData('acuanPerwali'));
    }
}
