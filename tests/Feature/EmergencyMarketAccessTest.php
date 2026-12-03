<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmergencyMarketAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_enumerator_bisa_aktifkan_mode_bantuan_pasar_lain_dengan_izin_dan_alasan_audit(): void
    {
        $enumK1  = User::where('username', 'konsumen1')->firstOrFail();
        $pasarK2 = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        // 1. Tanpa izin Mode Bantuan -> tetap ditolak 403
        $this->actingAs($enumK1)->post(route('harga-manual.store'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarK2->id,
            'tanggal'   => '2025-10-08',
            'harga'     => [$telur->id => 31500],
        ])->assertForbidden();

        // 2. Aktifkan Mode Bantuan Pasar Lain (ala UAC) dengan alasan wajib
        $this->actingAs($enumK1)->post(route('bantuan-pasar.activate'), [
            'market_id' => $pasarK2->id,
            'alasan'    => 'Enumerator Pasar Konsumen 2 sedang sakit',
        ])->assertRedirect()->assertSessionHas('bantuan_pasar');

        $this->assertTrue(
            ActivityLog::where('aksi', 'izin_bantuan_pasar')->where('user_id', $enumK1->id)->exists()
        );

        // 3. Setelah izin aktif -> boleh mengisi harga pasar K2
        $this->actingAs($enumK1)->post(route('harga-manual.store'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarK2->id,
            'tanggal'   => '2025-10-08',
            'harga'     => [$telur->id => 31500],
        ])->assertRedirect();

        $this->assertDatabaseHas('prices', [
            'market_id'    => $pasarK2->id,
            'commodity_id' => $telur->id,
            'harga'        => 31500,
        ]);

        // 4. Akhiri Mode Bantuan -> akses ke pasar K2 langsung kembali tertutup (403)
        $this->actingAs($enumK1)->post(route('bantuan-pasar.deactivate'))
            ->assertRedirect()
            ->assertSessionMissing('bantuan_pasar');

        $this->actingAs($enumK1)->post(route('harga-manual.store'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarK2->id,
            'tanggal'   => '2025-10-09',
            'harga'     => [$telur->id => 32000],
        ])->assertForbidden();
    }
}
