<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresentationTabToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_tab_presentasi_tampil_secara_bawaan_dan_bisa_dinonaktifkan_admin(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin_uji',
            'role' => 'admin',
            'aktif' => true,
        ]);

        // Bawaan: tab Presentasi tampil di halaman login maupun dashboard
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-harpa-tab="presentasi"', false)
            ->assertSee('id="harpa-panel-presentasi"', false);

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('data-harpa-tab="presentasi"', false);

        // Admin menonaktifkan tab Presentasi
        $this->actingAs($admin)
            ->post(route('admin.ambang.update'), [
                'tampilkan_landing_presentasi' => '0',
            ])
            ->assertRedirect(route('admin.ambang.index'));

        $this->assertSame('0', AppSetting::getValue('tampilkan_landing_presentasi'));

        // Setelah dinonaktifkan: tab & panel Presentasi tidak lagi dirender
        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertDontSee('data-harpa-tab="presentasi"', false)
            ->assertDontSee('id="harpa-panel-presentasi"', false);

        auth()->logout();
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('data-harpa-tab="presentasi"', false)
            ->assertDontSee('id="harpa-panel-presentasi"', false);

        // Admin mengaktifkan kembali
        $this->actingAs($admin)
            ->post(route('admin.ambang.update'), [
                'tampilkan_landing_presentasi' => '1',
            ])
            ->assertRedirect(route('admin.ambang.index'));

        $this->assertSame('1', AppSetting::getValue('tampilkan_landing_presentasi'));

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('data-harpa-tab="presentasi"', false)
            ->assertSee('id="harpa-panel-presentasi"', false);
    }

    public function test_enumerator_tidak_dapat_mengubah_pengaturan_tab_presentasi(): void
    {
        $enum = User::factory()->create([
            'username' => 'enum_uji',
            'role' => 'enumerator',
            'aktif' => true,
        ]);

        $this->actingAs($enum)
            ->post(route('admin.ambang.update'), [
                'tampilkan_landing_presentasi' => '0',
            ])
            ->assertForbidden();
    }
}
