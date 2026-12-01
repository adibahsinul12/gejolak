<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\Import;
use App\Models\Market;
use App\Models\Price;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_dashboard_tidak_error_saat_prices_dan_imports_kosong(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['jenis' => 'produsen'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada data')
            ->assertSee('Belum ada gejolak harga terdeteksi pada mode ini.');
    }

    public function test_kartu_ringkasan_dan_gejolak_terbaru_cocok_dengan_mode_aktif(): void
    {
        $admin         = User::where('username', 'admin')->firstOrFail();
        $pasarProdusen = Market::where('nama', 'Produsen')->firstOrFail();
        $pasarK1       = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $ayam          = Commodity::where('nama', 'Ayam Ras Pedaging (Hidup)')->firstOrFail();
        $beras         = Commodity::where('nama', 'Beras Premium')->firstOrFail();

        // 3 harga produsen (dengan 1 gejolak +15% pada 02 Jun 2025)
        foreach ([
            ['2025-06-01', 20000],
            ['2025-06-02', 23000], // +15% >= 10% => gejolak naik
            ['2025-06-03', 23100],
        ] as [$tgl, $harga]) {
            Price::create([
                'tanggal'      => $tgl,
                'commodity_id' => $ayam->id,
                'jenis'        => 'produsen',
                'market_id'    => $pasarProdusen->id,
                'harga'        => $harga,
                'sumber'       => 'impor',
            ]);
        }

        // 1 harga konsumen (tidak boleh tercampur saat mode produsen)
        Price::create([
            'tanggal'      => '2025-06-01',
            'commodity_id' => $beras->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK1->id,
            'harga'        => 15000,
            'sumber'       => 'impor',
        ]);

        Import::create([
            'nama_file'     => 'produsen_juni.xlsx',
            'jenis'         => 'produsen',
            'market_id'     => $pasarProdusen->id,
            'user_id'       => $admin->id,
            'periode_mulai' => '2025-06-01',
            'periode_akhir' => '2025-06-03',
            'jumlah_baris'  => 3,
            'status'        => 'selesai',
        ]);

        // Impor dibatalkan tidak boleh ikut terhitung
        Import::create([
            'nama_file'     => 'produsen_batal.xlsx',
            'jenis'         => 'produsen',
            'market_id'     => $pasarProdusen->id,
            'user_id'       => $admin->id,
            'periode_mulai' => '2025-06-01',
            'periode_akhir' => '2025-06-03',
            'jumlah_baris'  => 3,
            'status'        => 'dibatalkan',
        ]);

        // Jalankan deteksi gejolak agar price_alerts terisi
        $this->artisan('harpa:deteksi')->assertSuccessful();

        $resp = $this->actingAs($admin)
            ->withSession(['jenis' => 'produsen'])
            ->get(route('dashboard'));

        $resp->assertOk()
            ->assertSee('01 Jun 2025 s.d. 03 Jun 2025')
            ->assertSee('Ayam Ras Pedaging (Hidup)')
            ->assertSee('Lihat Grafik');

        $this->assertSame(3, $resp->viewData('jumlahHarga'));
        $this->assertSame(1, $resp->viewData('jumlahKomoditas'));
        $this->assertSame(1, $resp->viewData('jumlahImpor'));
        $this->assertCount(1, $resp->viewData('gejolakTerbaru'));
    }

    public function test_enumerator_hanya_melihat_data_pasarnya_sendiri(): void
    {
        $enumK1  = User::where('username', 'konsumen1')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $pasarK2 = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        // Data di Pasar Konsumen 1 (1 baris)
        Price::create([
            'tanggal'      => '2025-06-01',
            'commodity_id' => $telur->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK1->id,
            'harga'        => 28000,
            'sumber'       => 'impor',
        ]);

        // Data di Pasar Konsumen 2 (2 baris + gejolak) — tidak boleh terlihat oleh enumerator K1
        Price::create([
            'tanggal'      => '2025-06-01',
            'commodity_id' => $telur->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK2->id,
            'harga'        => 28000,
            'sumber'       => 'impor',
        ]);
        Price::create([
            'tanggal'      => '2025-06-02',
            'commodity_id' => $telur->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK2->id,
            'harga'        => 32000,
            'sumber'       => 'impor',
        ]);

        $resp = $this->actingAs($enumK1)->get(route('dashboard'));
        $resp->assertOk();

        $this->assertSame(1, $resp->viewData('jumlahHarga'));
        $this->assertCount(0, $resp->viewData('gejolakTerbaru'));
    }

    public function test_pimpinan_bisa_buka_dashboard_tanpa_tombol_impor(): void
    {
        $pimpinan = User::where('username', 'pimpinan')->firstOrFail();

        $this->actingAs($pimpinan)
            ->withSession(['jenis' => 'produsen'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Impor Data Excel')
            ->assertSee('Status Setoran Data Pasar')
            ->assertSee('Grafik Harga');
    }
}
