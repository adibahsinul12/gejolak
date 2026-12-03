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

class MultiMarketAndStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_enumerator_bisa_pegang_lebih_dari_satu_pasar_dan_simpan_nama_toko_ternormalisasi(): void
    {
        $admin    = User::where('username', 'admin')->firstOrFail();
        $enumK1   = User::where('username', 'konsumen1')->firstOrFail();
        $pasarK1  = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $pasarK2  = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $produsen = Market::where('nama', 'Produsen')->firstOrFail();
        $telur    = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        // Admin menugaskan 2 pasar sekaligus (Pasar Konsumen 1 & 2) kepada konsumen1
        $this->actingAs($admin)->put(route('admin.users.update', $enumK1), [
            'name'          => $enumK1->name,
            'username'      => $enumK1->username,
            'role'          => 'enumerator',
            'jenis_default' => 'konsumen',
            'market_ids'    => [$pasarK1->id, $pasarK2->id],
            'aktif'         => 1,
        ])->assertRedirect(route('admin.users.index'));

        $enumK1->refresh();
        $this->assertEqualsCanonicalizing([$pasarK1->id, $pasarK2->id], $enumK1->allowedMarketIds());

        // Enumerator bisa input harga manual di Pasar Konsumen 2 (pasar ke-2 miliknya) lengkap dengan nama_toko
        $this->actingAs($enumK1)->post(route('harga-manual.store'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarK2->id,
            'tanggal'   => '2025-10-05',
            'nama_toko' => '  toko   sumber JAYA ',
            'harga'     => [$telur->id => 31000],
        ])->assertRedirect();

        $price = Price::where('market_id', $pasarK2->id)->where('commodity_id', $telur->id)->firstOrFail();
        $this->assertSame('Toko Sumber Jaya', $price->nama_toko);

        // Enumerator tetap ditolak (403) untuk pasar di luar penugasannya (Produsen)
        $this->actingAs($enumK1)->post(route('harga-manual.store'), [
            'jenis'     => 'produsen',
            'market_id' => $produsen->id,
            'tanggal'   => '2025-10-05',
            'harga'     => [$telur->id => 25000],
        ])->assertForbidden();

        // Nama toko tampil & bisa dicari di Arsip Data Harga
        $this->actingAs($enumK1)->get(route('arsip.index', ['cari' => 'Sumber Jaya']))
            ->assertOk()
            ->assertSee('Toko Sumber Jaya')
            ->assertSee('Pasar Konsumen 2');
    }
}
