<?php

namespace Tests\Feature;

use App\Models\Import;
use App\Models\Market;
use App\Models\Price;
use App\Models\User;
use Database\Seeders\CommoditySeeder;
use Database\Seeders\MarketSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed([
            MarketSeeder::class,
            UserSeeder::class,
            CommoditySeeder::class,
        ]);
    }

    private function buatUploadExcelProdusen(string $namaFile = 'uji_produsen.xlsx', array $hargaBaris = [28000, 28500, 29000, 29200, 29500]): UploadedFile
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->setTitle('Juni 2025');

        $data = [
            ['Laporan Rata-Rata Harian Panel Harga Pangan'],
            [],
            ['No', 'Tanggal', 'Telur Ayam Ras'],
        ];
        foreach ($hargaBaris as $idx => $harga) {
            $hari = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
            $data[] = [$idx + 1, "{$hari} Jun 2025", $harga];
        }
        $sheet->fromArray($data, null, 'A1');

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'harpa_up_'.uniqid().'.xlsx';
        (new Xlsx($ss))->save($tmpPath);

        return new UploadedFile($tmpPath, $namaFile, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_enumerator_tidak_bisa_preview_atau_store_pasar_lain(): void
    {
        $enumProdusen = User::where('email', 'produsen@harpa.test')->firstOrFail();
        $pasarKonsumen1 = Market::where('nama', 'Pasar Konsumen 1')->firstOrFail();

        $response = $this->actingAs($enumProdusen)->post(route('import.preview'), [
            'jenis'     => 'konsumen',
            'market_id' => $pasarKonsumen1->id,
            'berkas'    => $this->buatUploadExcelProdusen(),
        ]);

        $response->assertStatus(403);
    }

    public function test_enumerator_tidak_bisa_mengganti_mode_jenis(): void
    {
        $enumProdusen = User::where('email', 'produsen@harpa.test')->firstOrFail();

        $response = $this->actingAs($enumProdusen)
            ->withSession(['jenis' => 'produsen'])
            ->post(route('jenis.set'), ['jenis' => 'konsumen']);

        $response->assertStatus(403);
        $this->assertSame('produsen', session('jenis'));
    }

    public function test_enumerator_tanpa_pasar_melihat_peringatan_pada_impor_grafik_dan_dashboard(): void
    {
        $enumTanpaPasar = User::create([
            'name'      => 'Enumerator Tanpa Pasar',
            'email'     => 'tanpapasar@harpa.test',
            'password'  => 'password',
            'role'      => 'enumerator',
            'market_id' => null,
            'aktif'     => true,
        ]);

        $this->actingAs($enumTanpaPasar)->get(route('import.create'))
            ->assertOk()
            ->assertSee('Akun belum memiliki pasar. Hubungi admin.');

        $this->actingAs($enumTanpaPasar)->get(route('grafik.index'))
            ->assertOk()
            ->assertSee('Akun belum memiliki pasar. Hubungi admin.');

        $this->actingAs($enumTanpaPasar)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Akun belum memiliki pasar. Hubungi admin.');
    }

    public function test_pimpinan_mendapat_403_di_rute_impor_tetapi_bisa_lihat_riwayat(): void
    {
        $pimpinan = User::where('email', 'pimpinan@harpa.test')->firstOrFail();

        $this->actingAs($pimpinan)->get(route('import.create'))->assertStatus(403);
        $this->actingAs($pimpinan)->post(route('import.preview'))->assertStatus(403);
        $this->actingAs($pimpinan)->post(route('import.store'))->assertStatus(403);
        $this->actingAs($pimpinan)->get(route('import.index'))->assertOk();
    }

    public function test_akun_nonaktif_ditolak_saat_login_dan_otomatis_logout_saat_sesi_aktif(): void
    {
        $user = User::create([
            'name'     => 'Pengguna Nonaktif',
            'email'    => 'nonaktif@harpa.test',
            'password' => 'password',
            'role'     => 'pimpinan',
            'aktif'    => false,
        ]);

        // Ditolak saat login
        $this->post('/login', [
            'email'    => 'nonaktif@harpa.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Jika aktif lalu dinonaktifkan di tengah sesi -> otomatis logout
        $user->update(['aktif' => true]);
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->update(['aktif' => false]);
        $this->actingAs($user->fresh())->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_impor_ulang_tidak_menggandakan_harga_dan_undo_menghapus_harga_milik_impor_saja(): void
    {
        $admin = User::where('email', 'admin@harpa.test')->firstOrFail();
        $pasarProdusen = Market::where('nama', 'Produsen')->firstOrFail();

        // Impor pertama: 5 harga baru
        $this->actingAs($admin)->post(route('import.preview'), [
            'jenis'     => 'produsen',
            'market_id' => $pasarProdusen->id,
            'berkas'    => $this->buatUploadExcelProdusen('juni_v1.xlsx', [28000, 28500, 29000, 29200, 29500]),
        ])->assertOk();

        $this->actingAs($admin)->post(route('import.store'), [
            'lembar' => ['Juni 2025'],
        ])->assertRedirect(route('import.index'));

        $this->assertSame(5, Price::count());
        $impor1 = Import::firstOrFail();
        $this->assertSame(5, Price::where('import_id', $impor1->id)->count());

        // Impor kedua pada periode sama: harus upsert (tetap 5 baris, kepemilikan berpindah ke impor 2)
        $this->actingAs($admin)->post(route('import.preview'), [
            'jenis'     => 'produsen',
            'market_id' => $pasarProdusen->id,
            'berkas'    => $this->buatUploadExcelProdusen('juni_v2.xlsx', [28100, 28600, 29100, 29300, 29600]),
        ])->assertOk();

        $this->actingAs($admin)->post(route('import.store'), [
            'lembar' => ['Juni 2025'],
        ])->assertRedirect(route('import.index'));

        $this->assertSame(5, Price::count());
        $impor2 = Import::latest('id')->firstOrFail();
        $this->assertSame(0, Price::where('import_id', $impor1->id)->count());
        $this->assertSame(5, Price::where('import_id', $impor2->id)->count());

        // Undo impor 1 (0 harga dimiliki): pesan informatif, harga impor 2 tetap utuh
        $this->actingAs($admin)->post(route('import.undo', $impor1))
            ->assertRedirect()
            ->assertSessionHas('ok', 'Impor dibatalkan. Impor ini tidak memiliki harga (sudah diperbarui oleh impor lain).');

        $this->assertSame('dibatalkan', $impor1->fresh()->status);
        $this->assertSame(5, Price::count());

        // Undo impor 2: 5 harga milik impor 2 terhapus
        $this->actingAs($admin)->post(route('import.undo', $impor2))
            ->assertRedirect()
            ->assertSessionHas('ok', 'Impor dibatalkan. 5 harga dihapus.');

        $this->assertSame('dibatalkan', $impor2->fresh()->status);
        $this->assertSame(0, Price::count());
    }
}
