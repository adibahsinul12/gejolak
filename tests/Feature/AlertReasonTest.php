<?php

namespace Tests\Feature;

use App\Models\AlertReason;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\PriceAlert;
use App\Models\ReasonTemplate;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\ReasonTemplateSeeder;
use Database\Seeders\ThresholdSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertReasonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            MarketSeeder::class,
            UserSeeder::class,
            CommoditySeeder::class,
            ReasonTemplateSeeder::class,
            ThresholdSeeder::class,
        ]);
    }

    public function test_admin_dan_enumerator_berhasil_tambah_alasan_template_catatan_atau_keduanya(): void
    {
        $admin    = User::where('email', 'admin@harpa.test')->firstOrFail();
        $enumK1   = User::where('email', 'konsumen1@harpa.test')->firstOrFail();
        $pasarK1  = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $telur    = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();
        $template = ReasonTemplate::firstOrFail();

        $alert = PriceAlert::create([
            'tanggal'      => '2025-06-10',
            'commodity_id' => $telur->id,
            'market_id'    => $pasarK1->id,
            'jenis'        => 'konsumen',
            'metode'       => 'persen',
            'nilai'        => 12.5,
            'tingkat'      => 'sedang',
        ]);

        // 1) Template saja (admin)
        $this->actingAs($admin)->post(route('peringatan.alasan.store', $alert), [
            'reason_template_id' => $template->id,
        ])->assertRedirect()->assertSessionHas('ok');

        // 2) Catatan manual saja (enumerator pasar sendiri)
        $this->actingAs($enumK1)->post(route('peringatan.alasan.store', $alert), [
            'catatan' => 'Pasokan dari peternak terlambat 2 hari.',
        ])->assertRedirect()->assertSessionHas('ok');

        // 3) Keduanya sekaligus
        $this->actingAs($enumK1)->post(route('peringatan.alasan.store', $alert), [
            'reason_template_id' => $template->id,
            'catatan'            => 'Permintaan meningkat menjelang akhir pekan.',
        ])->assertRedirect()->assertSessionHas('ok');

        $this->assertSame(3, AlertReason::where('price_alert_id', $alert->id)->count());

        // Pastikan tampil di halaman /peringatan
        $this->actingAs($admin)->withSession(['jenis' => 'konsumen'])
            ->get(route('peringatan.index'))
            ->assertOk()
            ->assertSee($template->teks)
            ->assertSee('Pasokan dari peternak terlambat 2 hari.');
    }

    public function test_form_kosong_ditolak_validasi(): void
    {
        $admin   = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasarK1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();
        $telur   = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        $alert = PriceAlert::create([
            'tanggal'      => '2025-06-10',
            'commodity_id' => $telur->id,
            'market_id'    => $pasarK1->id,
            'jenis'        => 'konsumen',
            'metode'       => 'persen',
            'nilai'        => 12.5,
            'tingkat'      => 'sedang',
        ]);

        $this->actingAs($admin)->post(route('peringatan.alasan.store', $alert), [
            'reason_template_id' => '',
            'catatan'            => '   ',
        ])->assertSessionHasErrors('alasan');

        $this->assertSame(0, AlertReason::count());
    }

    public function test_enumerator_pasar_lain_dan_pimpinan_mendapat_403(): void
    {
        $enumK1   = User::where('email', 'konsumen1@harpa.test')->firstOrFail();
        $pimpinan = User::where('email', 'pimpinan@harpa.test')->firstOrFail();
        $pasarK2  = Market::where('nama', 'Pasar Konsumen 2')->firstOrFail();
        $telur    = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        $alertK2 = PriceAlert::create([
            'tanggal'      => '2025-06-10',
            'commodity_id' => $telur->id,
            'market_id'    => $pasarK2->id,
            'jenis'        => 'konsumen',
            'metode'       => 'persen',
            'nilai'        => 12.5,
            'tingkat'      => 'sedang',
        ]);

        // Enumerator Konsumen 1 mencoba mengisi alasan untuk Pasar Konsumen 2 -> 403
        $this->actingAs($enumK1)->post(route('peringatan.alasan.store', $alertK2), [
            'catatan' => 'Tidak sah',
        ])->assertStatus(403);

        // Pimpinan mencoba POST alasan -> 403 dan di tampilan tidak melihat tombol Isi Alasan
        $this->actingAs($pimpinan)->post(route('peringatan.alasan.store', $alertK2), [
            'catatan' => 'Tidak sah',
        ])->assertStatus(403);

        $this->actingAs($pimpinan)->withSession(['jenis' => 'konsumen'])
            ->get(route('peringatan.index'))
            ->assertOk()
            ->assertDontSee('Isi Alasan');
    }

    public function test_menjalankan_ulang_harpa_deteksi_tidak_menghapus_alert_reasons(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $ayam  = Commodity::where('nama', 'Ayam Ras Pedaging (Hidup)')->firstOrFail();

        Price::create(['tanggal' => '2025-06-01', 'commodity_id' => $ayam->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 20000, 'sumber' => 'impor']);
        Price::create(['tanggal' => '2025-06-02', 'commodity_id' => $ayam->id, 'jenis' => 'produsen', 'market_id' => $pasar->id, 'harga' => 24000, 'sumber' => 'impor']);

        $this->artisan('harpa:deteksi')->assertSuccessful();
        $alert = PriceAlert::where('metode', 'persen')->firstOrFail();

        AlertReason::create([
            'price_alert_id' => $alert->id,
            'catatan'        => 'Alasan penting yang harus tetap tersimpan',
            'user_id'        => $admin->id,
        ]);

        // Jalankan deteksi ulang
        $this->artisan('harpa:deteksi')->assertSuccessful();

        $this->assertSame(1, AlertReason::where('price_alert_id', $alert->id)->count());
        $this->assertDatabaseHas('alert_reasons', [
            'price_alert_id' => $alert->id,
            'catatan'        => 'Alasan penting yang harus tetap tersimpan',
        ]);
    }
}
