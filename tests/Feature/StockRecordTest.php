<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\StockRecord;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockRecordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_admin_mengatur_komoditas_stok_dan_enumerator_produsen_menyimpan_stok(): void
    {
        $admin        = User::where('email', 'admin@harpa.test')->firstOrFail();
        $enumProdusen = User::where('email', 'produsen@harpa.test')->firstOrFail();
        $telur        = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();
        $beras        = Commodity::where('nama', 'Beras Premium')->firstOrFail();

        // Admin memilih 2 komoditas stok
        $this->actingAs($admin)->post(route('stok.komoditas'), [
            'commodity_ids' => [$telur->id, $beras->id],
        ])->assertRedirect(route('stok.index'));

        $this->assertTrue($telur->fresh()->untuk_stok);
        $this->assertTrue($beras->fresh()->untuk_stok);

        // Enumerator produsen mencatat stok akhir bulan
        $this->actingAs($enumProdusen)->post(route('stok.store'), [
            'bulan' => '2025-09',
            'stok'  => [
                $telur->id => ['jumlah' => 1250.5, 'satuan' => 'kg', 'catatan' => 'Gudang utama'],
            ],
        ])->assertRedirect(route('stok.index', ['bulan' => '2025-09']));

        $this->assertDatabaseHas('stock_records', [
            'bulan'        => '2025-09',
            'commodity_id' => $telur->id,
            'jumlah'       => 1250.5,
            'satuan'       => 'kg',
        ]);
    }

    public function test_enumerator_konsumen_dan_pimpinan_tidak_bisa_simpan_stok(): void
    {
        $enumK1   = User::where('email', 'konsumen1@harpa.test')->firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@harpa.test')->firstOrFail();

        $this->actingAs($enumK1)->post(route('stok.store'), ['bulan' => '2025-09', 'stok' => []])->assertStatus(403);
        $this->actingAs($pimpinan)->post(route('stok.store'), ['bulan' => '2025-09', 'stok' => []])->assertStatus(403);
        $this->actingAs($pimpinan)->withSession(['jenis' => 'produsen'])->get(route('stok.index'))->assertOk();
        $this->assertSame(0, StockRecord::count());
    }
}
