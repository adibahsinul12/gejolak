<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\PriceAlert;
use App\Models\StockRecord;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_tamu_ditolak_dan_asisten_menjawab_sesuai_database_dan_peran(): void
    {
        $this->postJson(route('asisten.tanya'), ['pesan' => 'Halo'])->assertUnauthorized();

        $admin   = User::where('username', 'admin')->firstOrFail();
        $enumK1  = User::where('username', 'konsumen1')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $pasarK2 = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        Price::create([
            'tanggal'      => '2025-09-10',
            'commodity_id' => $telur->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK1->id,
            'harga'        => 29500,
            'sumber'       => 'impor',
        ]);

        Price::create([
            'tanggal'      => '2025-09-10',
            'commodity_id' => $telur->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK2->id,
            'harga'        => 32000,
            'sumber'       => 'impor',
        ]);

        PriceAlert::create([
            'tanggal'      => '2025-09-10',
            'commodity_id' => $telur->id,
            'jenis'        => 'konsumen',
            'market_id'    => $pasarK1->id,
            'metode'       => 'persen',
            'nilai'        => 8.5,
            'tingkat'      => 'tinggi',
        ]);

        // Enumerator hanya mendapat data pasarnya sendiri
        $respEnum = $this->actingAs($enumK1)
            ->postJson(route('asisten.tanya'), ['pesan' => 'Harga telur berapa?']);

        $respEnum->assertOk()
            ->assertJsonFragment(['reply' => $respEnum->json('reply')]);
        $this->assertStringContainsString('Rp29.500', $respEnum->json('reply'));
        $this->assertStringNotContainsString('Rp32.000', $respEnum->json('reply'));

        // Admin bisa bertanya gejolak terbaru & panduan impor
        $respGejolak = $this->actingAs($admin)
            ->withSession(['jenis' => 'konsumen'])
            ->postJson(route('asisten.tanya'), ['pesan' => 'Gejolak terbaru?']);

        $respGejolak->assertOk();
        $this->assertStringContainsString('Telur Ayam Ras', $respGejolak->json('reply'));
        $this->assertStringContainsString('Tinggi', $respGejolak->json('reply'));

        $respImpor = $this->actingAs($admin)
            ->postJson(route('asisten.tanya'), ['pesan' => 'Cara impor excel']);
        $respImpor->assertOk();
        $this->assertStringContainsString('Impor Data', $respImpor->json('reply'));

        // Pertanyaan stok tidak boleh error 500 dan membaca data stock_records dengan benar
        StockRecord::create([
            'bulan'        => '2025-09',
            'commodity_id' => $telur->id,
            'jumlah'       => 125.5,
            'satuan'       => 'kg',
            'user_id'      => $admin->id,
        ]);

        $respStok = $this->actingAs($admin)
            ->postJson(route('asisten.tanya'), ['pesan' => 'Cek stok akhir bulan']);
        $respStok->assertOk();
        $this->assertStringContainsString('2025-09', $respStok->json('reply'));
        $this->assertStringContainsString('125,5', $respStok->json('reply'));
    }
}
