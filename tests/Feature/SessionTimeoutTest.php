<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionTimeoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class]);
    }

    public function test_konfigurasi_session_expire_on_close_dan_idle_300_detik(): void
    {
        $this->assertTrue((bool) config('session.expire_on_close'));
        $this->assertSame(300, (int) config('session.idle_timeout'));
    }

    public function test_sesi_diam_lebih_dari_300_detik_otomatis_logout_dan_catat_log(): void
    {
        $user = User::where('username', 'admin')->firstOrFail();

        // Aktivitas masih dalam batas (< 300 detik) -> tetap masuk
        $this->actingAs($user)
            ->withSession(['last_activity_at' => time() - 100])
            ->get(route('dashboard'))
            ->assertOk();
        $this->assertAuthenticatedAs($user);

        // Diam lebih dari 300 detik -> otomatis logout & diarahkan ke login
        $this->actingAs($user)
            ->withSession(['last_activity_at' => time() - 305])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertTrue(
            ActivityLog::where('aksi', 'logout_idle')->where('user_id', $user->id)->exists()
        );
    }
}
