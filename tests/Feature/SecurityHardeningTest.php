<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use App\Models\PriceAlert;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login:admin|127.0.0.1');
        $this->seed([MarketSeeder::class, UserSeeder::class, CommoditySeeder::class]);
    }

    public function test_http_security_headers_aktif_pada_respons(): void
    {
        $resp = $this->get('/login');

        $resp->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $this->assertStringContainsString("default-src 'self'", (string) $resp->headers->get('Content-Security-Policy'));
    }

    public function test_tahan_sql_injection_di_login_arsip_dan_grafik(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        Price::create([
            'tanggal'      => '2025-06-01',
            'commodity_id' => $telur->id,
            'jenis'        => 'produsen',
            'market_id'    => $pasar->id,
            'harga'        => 28000,
            'sumber'       => 'impor',
        ]);

        // 1. SQL Injection pada login harus ditolak
        $this->post('/login', [
            'username' => "' OR '1'='1",
            'password' => 'sembarang',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // 2. SQL Injection pada pencarian arsip tidak membocorkan data & tidak error 500
        $arsip = $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get(route('arsip.index', ['cari' => "' OR 1=1 --"]));
        $arsip->assertOk();
        $this->assertSame(0, $arsip->viewData('prices')->total());

        // 3. SQL Injection pada parameter URL grafik jatuh aman ke fallback valid
        $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get('/grafik?market_id=1+OR+1=1&commodity_id=1+UNION+SELECT+1')
            ->assertOk();
    }

    public function test_rate_limiting_login_dan_pencatatan_login_gagal(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'username' => 'admin',
                'password' => 'salah-'.$i,
            ])->assertSessionHasErrors('username');
        }

        $this->assertSame(5, ActivityLog::where('aksi', 'login_gagal')->count());

        // Percobaan ke-6 dalam 1 menit harus diblokir oleh rate limiter
        $resp = $this->post('/login', [
            'username' => 'admin',
            'password' => 'password', // bahkan password benar pun tertahan sampai jendela habis
        ]);
        $resp->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertSame(1, ActivityLog::where('aksi', 'login_diblokir')->count());
    }

    public function test_proteksi_xss_pada_catatan_alasan_peringatan(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $pasar = Market::where('nama', 'Produsen')->firstOrFail();
        $telur = Commodity::where('nama', 'Telur Ayam Ras')->firstOrFail();

        $alert = PriceAlert::create([
            'tanggal'      => '2025-06-05',
            'commodity_id' => $telur->id,
            'market_id'    => $pasar->id,
            'jenis'        => 'produsen',
            'metode'       => 'persen',
            'nilai'        => 12.0,
            'tingkat'      => 'sedang',
        ]);

        $payloadXss = '<script>alert("xss")</script>';
        $this->actingAs($admin)->post(route('peringatan.alasan.store', $alert), [
            'catatan' => $payloadXss,
        ])->assertRedirect();

        $resp = $this->actingAs($admin)->withSession(['jenis' => 'produsen'])
            ->get(route('peringatan.index'));

        $resp->assertOk()
            ->assertDontSee($payloadXss, false) // HTML mentah TIDAK boleh dieksekusi
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }
}
