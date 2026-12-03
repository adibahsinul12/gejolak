<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ActivityLogArchive;
use App\Models\User;
use App\Services\ActivityLogRetentionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogRetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_lebih_dari_30_hari_diarsipkan_dan_arsip_kedaluwarsa_dihapus_permanen(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin_retensi',
            'name'     => 'Admin Retensi',
            'role'     => 'admin',
            'aktif'    => true,
        ]);

        // Log baru (5 hari lalu) -> harus tetap di activity_logs
        $logBaru = ActivityLog::create([
            'user_id'    => $admin->id,
            'aksi'       => 'login',
            'keterangan' => 'Masuk ke HARPA (baru)',
            'ip_address' => '127.0.0.1',
        ]);
        $logBaru->forceFill(['created_at' => now()->subDays(5), 'updated_at' => now()->subDays(5)])->saveQuietly();

        // Log lama (35 hari lalu) -> harus pindah ke activity_log_archives
        $logLama = ActivityLog::create([
            'user_id'    => $admin->id,
            'aksi'       => 'import_excel',
            'keterangan' => 'Impor data lama 35 hari lalu',
            'ip_address' => '127.0.0.1',
        ]);
        $logLama->forceFill(['created_at' => now()->subDays(35), 'updated_at' => now()->subDays(35)])->saveQuietly();

        // Arsip yang sudah lewat masa simpan 30 hari -> harus dihapus permanen
        ActivityLogArchive::create([
            'original_id' => 999,
            'user_id'     => $admin->id,
            'user_name'   => $admin->name,
            'aksi'        => 'logout',
            'keterangan'  => 'Arsip kedaluwarsa harus terhapus',
            'ip_address'  => '127.0.0.1',
            'logged_at'   => now()->subDays(70),
            'archived_at' => now()->subDays(35),
            'expires_at'  => now()->subDays(5),
        ]);

        $service = app(ActivityLogRetentionService::class);
        $hasil = $service->maintain(true);

        $this->assertSame(1, $hasil['archived']);
        $this->assertSame(1, $hasil['deleted']);

        // Log baru tetap aktif
        $this->assertDatabaseHas('activity_logs', ['id' => $logBaru->id]);
        // Log lama hilang dari tabel utama dan masuk ke tabel arsip
        $this->assertDatabaseMissing('activity_logs', ['id' => $logLama->id]);
        $this->assertDatabaseHas('activity_log_archives', [
            'original_id' => $logLama->id,
            'aksi'        => 'import_excel',
            'user_name'   => 'Admin Retensi',
        ]);
        // Arsip kedaluwarsa sudah terhapus permanen
        $this->assertDatabaseMissing('activity_log_archives', ['original_id' => 999]);

        // Admin dapat melihat tab Arsip Log dan mengosongkannya
        $this->actingAs($admin)
            ->get(route('admin.log.index', ['tampilan' => 'arsip']))
            ->assertOk()
            ->assertSee('Impor data lama 35 hari lalu');

        $this->actingAs($admin)
            ->delete(route('admin.log.arsip.kosongkan'))
            ->assertRedirect(route('admin.log.index', ['tampilan' => 'arsip']));

        $this->assertSame(0, ActivityLogArchive::count());
    }

    public function test_perintah_artisan_rapikan_log_berjalan_sukses(): void
    {
        $this->artisan('harpa:rapikan-log')
            ->assertExitCode(0);
    }

    public function test_enumerator_tidak_dapat_mengakses_rapikan_atau_hapus_arsip_log(): void
    {
        $enum = User::factory()->create([
            'username' => 'enum_retensi',
            'role'     => 'enumerator',
            'aktif'    => true,
        ]);

        $this->actingAs($enum)
            ->post(route('admin.log.rapikan'))
            ->assertForbidden();

        $this->actingAs($enum)
            ->delete(route('admin.log.arsip.kosongkan'))
            ->assertForbidden();
    }
}
