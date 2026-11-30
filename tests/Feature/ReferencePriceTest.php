<?php

namespace Tests\Feature;

use App\Models\Commodity;
use App\Models\ReferencePrice;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferencePriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_admin_bisa_tambah_dan_hapus_harga_acuan_het_hap(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.acuan.store'), [
            'commodity_id'  => $telur->id,
            'jenis'         => 'konsumen',
            'harga'         => 30000,
            'berlaku_mulai' => '2025-06-01',
            'keterangan'    => 'Peraturan Bapanas',
        ])->assertRedirect(route('admin.acuan.index'));

        $acuan = ReferencePrice::firstOrFail();
        $this->assertEquals(30000.0, $acuan->harga);

        $this->actingAs($admin)->get(route('admin.acuan.index'))
            ->assertOk()
            ->assertSee('Peraturan Bapanas');

        $this->actingAs($admin)->delete(route('admin.acuan.destroy', $acuan))
            ->assertRedirect(route('admin.acuan.index'));

        $this->assertSame(0, ReferencePrice::count());
    }

    public function test_enumerator_dan_pimpinan_mendapat_403_di_admin_acuan(): void
    {
        $enum     = User::where('email', 'produsen@harpa.test')->firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@harpa.test')->firstOrFail();

        $this->actingAs($enum)->get(route('admin.acuan.index'))->assertStatus(403);
        $this->actingAs($pimpinan)->get(route('admin.acuan.index'))->assertStatus(403);
    }
}
