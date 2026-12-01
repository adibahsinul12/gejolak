<?php

namespace Tests\Feature;

use App\Models\OrgMember;
use App\Models\User;
use Database\Seeders\MarketSeeder;
use Database\Seeders\OrgMemberSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrgStructureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([MarketSeeder::class, UserSeeder::class, OrgMemberSeeder::class]);
    }

    public function test_admin_dan_pimpinan_bisa_kelola_struktur_dan_enumerator_403(): void
    {
        $admin    = User::where('username', 'admin')->firstOrFail();
        $pimpinan = User::where('username', 'pimpinan')->firstOrFail();
        $enum     = User::where('username', 'produsen')->firstOrFail();

        // Enumerator tidak boleh mengelola struktur
        $this->actingAs($enum)->get(route('struktur.index'))->assertForbidden();
        $this->actingAs($enum)->post(route('struktur.store'), ['jabatan' => 'Coba'])->assertForbidden();

        // Pimpinan bisa melihat & menambah posisi
        $this->actingAs($pimpinan)->get(route('struktur.index'))
            ->assertOk()
            ->assertSee('Kepala Bidang Ketahanan Pangan');

        $kabid = OrgMember::whereNull('parent_id')->firstOrFail();

        $this->actingAs($pimpinan)->post(route('struktur.store'), [
            'parent_id' => $kabid->id,
            'jabatan'   => 'Koordinator Distribusi',
            'nama'      => 'Petugas Uji',
            'tugas'     => 'Memantau jalur pasokan pangan.',
            'urutan'    => 2,
        ])->assertRedirect(route('struktur.index'));

        $baru = OrgMember::where('jabatan', 'Koordinator Distribusi')->firstOrFail();
        $this->assertSame('Petugas Uji', $baru->nama);

        // Admin bisa mengubah & mencegah siklus atasan ke diri sendiri
        $this->actingAs($admin)->put(route('struktur.update', $baru), [
            'parent_id' => $baru->id,
            'jabatan'   => 'Koordinator Distribusi',
        ])->assertSessionHasErrors('parent_id');

        $this->actingAs($admin)->put(route('struktur.update', $baru), [
            'parent_id' => $kabid->id,
            'jabatan'   => 'Koordinator Distribusi Pangan',
            'nama'      => 'Petugas Uji Baru',
            'tugas'     => 'Tugas diperbarui.',
            'urutan'    => 3,
        ])->assertRedirect(route('struktur.index'));

        $this->assertSame('Koordinator Distribusi Pangan', $baru->fresh()->jabatan);

        // Modal Tentang HARPA di Dashboard menampilkan tab Struktur dan node
        $this->actingAs($pimpinan)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Struktur')
            ->assertSee('Kelola Struktur')
            ->assertSee('Koordinator Distribusi Pangan');

        // Enumerator tetap bisa melihat bagan di modal tapi tanpa tombol Kelola Struktur
        $this->actingAs($enum)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Struktur Organisasi')
            ->assertDontSee('Kelola Struktur');

        // Admin bisa menghapus posisi
        $this->actingAs($admin)->delete(route('struktur.destroy', $baru))
            ->assertRedirect(route('struktur.index'));
        $this->assertDatabaseMissing('org_members', ['id' => $baru->id]);
    }
}
