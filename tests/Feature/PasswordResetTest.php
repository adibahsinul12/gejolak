<?php

namespace Tests\Feature;

use App\Models\PasswordResetRequest;
use App\Models\User;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class]);
    }

    public function test_pengguna_bisa_ajukan_lupa_password_dan_admin_bisa_reset(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $enum  = User::where('username', 'produsen')->firstOrFail();

        // Halaman lupa password dapat diakses tamu
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa Kata Sandi');

        // Pengajuan untuk username tidak dikenal tetap beri pesan netral (anti-enumerasi)
        $this->post(route('password.email'), ['username' => 'tidak_ada'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('ok');
        $this->assertSame(0, PasswordResetRequest::count());

        // Pengajuan untuk enumerator aktif tercatat
        $this->post(route('password.email'), [
            'username' => 'produsen',
            'catatan'  => 'Lupa sandi enumerator produsen',
        ])->assertRedirect(route('login'))->assertSessionHas('ok');

        $this->assertDatabaseHas('password_reset_requests', [
            'user_id' => $enum->id,
            'status'  => 'menunggu',
        ]);

        // Enumerator tidak boleh akses rute admin reset password
        $this->actingAs($enum)
            ->post(route('admin.users.reset-password', $enum), ['password_baru' => 'baru123'])
            ->assertForbidden();

        // Admin langsung melihat banner notifikasi di Dashboard sebelum membuka menu Pengguna
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('permintaan reset kata sandi')
            ->assertSee('Tinjau');

        // Admin melihat permintaan masuk dan melakukan reset password
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Permintaan Reset Kata Sandi')
            ->assertSee('Lupa sandi enumerator produsen');

        $this->actingAs($admin)
            ->post(route('admin.users.reset-password', $enum), ['password_baru' => 'sandireset2026'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('ok');

        // Setelah direset, banner notifikasi hilang dari Dashboard
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('permintaan reset kata sandi');

        $enum->refresh();
        $this->assertTrue(Hash::check('sandireset2026', $enum->password));
        $this->assertDatabaseHas('password_reset_requests', [
            'user_id'        => $enum->id,
            'status'         => 'selesai',
            'ditangani_oleh' => $admin->id,
        ]);
    }
}
