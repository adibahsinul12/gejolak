<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class]);
    }

    public function test_pengguna_bisa_buka_halaman_profil_dan_ganti_password(): void
    {
        $user = User::where('username', 'produsen')->firstOrFail();

        $this->actingAs($user)
            ->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee($user->username);

        // Sandi lama salah ditolak
        $this->actingAs($user)
            ->post(route('profil.password'), [
                'password_lama'              => 'salah123',
                'password_baru'              => 'baru1234',
                'password_baru_confirmation' => 'baru1234',
            ])
            ->assertSessionHasErrors('password_lama');

        // Sandi lama benar berhasil memperbarui kata sandi & mencatat log
        $this->actingAs($user)
            ->post(route('profil.password'), [
                'password_lama'              => 'password',
                'password_baru'              => 'sandibaru2026',
                'password_baru_confirmation' => 'sandibaru2026',
            ])
            ->assertRedirect(route('profil.show'))
            ->assertSessionHas('ok');

        $user->refresh();
        $this->assertTrue(Hash::check('sandibaru2026', $user->password));
        $this->assertTrue(
            ActivityLog::where('aksi', 'ubah_password')->where('user_id', $user->id)->exists()
        );
    }
}
