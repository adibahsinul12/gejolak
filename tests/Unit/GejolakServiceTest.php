<?php

namespace Tests\Unit;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\PriceAlert;
use App\Services\GejolakService;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\ThresholdSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GejolakServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            MarketSeeder::class,
            CommoditySeeder::class,
            ThresholdSeeder::class,
        ]);
    }

    public function test_tujuh_hari_stabil_plus_lonjakan_tajam_ditandai_zscore_tinggi(): void
    {
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        // 7 hari stabil (sedikit variasi agar std > 0) + hari ke-8 melonjak tajam
        $seri = [
            ['2025-06-01', 28000],
            ['2025-06-02', 28100],
            ['2025-06-03', 27900],
            ['2025-06-04', 28000],
            ['2025-06-05', 28050],
            ['2025-06-06', 27950],
            ['2025-06-07', 28000],
            ['2025-06-08', 33000], // lonjakan ekstrem -> |Z| >> 3.0
        ];

        foreach ($seri as [$tgl, $harga]) {
            Price::create([
                'tanggal'      => $tgl,
                'commodity_id' => $telur->id,
                'jenis'        => 'produsen',
                'market_id'    => $pasar->id,
                'harga'        => $harga,
                'sumber'       => 'impor',
            ]);
        }

        $ringkasan = app(GejolakService::class)->deteksi('zscore');

        $this->assertSame(1, $ringkasan['zscore']);
        $alert = PriceAlert::where('metode', 'zscore')->firstOrFail();
        $this->assertSame('2025-06-08', $alert->tanggal->format('Y-m-d'));
        $this->assertSame('tinggi', $alert->tingkat);
        $this->assertGreaterThanOrEqual(3.0, abs($alert->nilai));
    }

    public function test_deret_konstan_tidak_error_dan_menghasilkan_nol_peringatan(): void
    {
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        for ($i = 1; $i <= 8; $i++) {
            Price::create([
                'tanggal'      => sprintf('2025-06-%02d', $i),
                'commodity_id' => $telur->id,
                'jenis'        => 'produsen',
                'market_id'    => $pasar->id,
                'harga'        => 28000,
                'sumber'       => 'impor',
            ]);
        }

        $ringkasan = app(GejolakService::class)->deteksi('semua');

        $this->assertSame(0, $ringkasan['persen']);
        $this->assertSame(0, $ringkasan['zscore']);
        $this->assertSame(0, PriceAlert::count());
    }

    public function test_data_kurang_dari_lima_titik_dilewati_tanpa_error(): void
    {
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        foreach ([
            ['2025-06-01', 28000],
            ['2025-06-02', 28100],
            ['2025-06-03', 28200],
            ['2025-06-04', 35000],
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

        $ringkasan = app(GejolakService::class)->deteksi('zscore');
        $this->assertSame(0, $ringkasan['zscore']);
    }

    public function test_command_harpa_deteksi_idempoten_dan_mempertahankan_id(): void
    {
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $ayam  = Commodity::where('nama', 'Ayam Ras Pedaging (Hidup)')->firstOrFail();

        foreach ([
            ['2025-06-01', 20000],
            ['2025-06-02', 20200],
            ['2025-06-03', 19900],
            ['2025-06-04', 20100],
            ['2025-06-05', 20000],
            ['2025-06-06', 25000], // memicu persen & zscore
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

        $this->artisan('harpa:deteksi')->assertSuccessful();
        $jumlah1 = PriceAlert::count();
        $ids1    = PriceAlert::orderBy('id')->pluck('id')->all();

        $this->assertGreaterThanOrEqual(2, $jumlah1);

        // Jalankan kedua kali: jumlah baris dan ID harus identik (idempoten)
        $this->artisan('harpa:deteksi')->assertSuccessful();
        $this->assertSame($jumlah1, PriceAlert::count());
        $this->assertSame($ids1, PriceAlert::orderBy('id')->pluck('id')->all());
    }
}
