<?php

namespace Database\Seeders;

use App\Models\OrgMember;
use Illuminate\Database\Seeder;

class OrgMemberSeeder extends Seeder
{
    public function run(): void
    {
        if (OrgMember::count() > 0) {
            return;
        }

        $kadis = OrgMember::create([
            'parent_id' => null,
            'jabatan'   => 'Kepala Dinas Pertanian, Ketahanan Pangan, dan Perikanan',
            'nama'      => null,
            'tugas'     => 'Memimpin pelaksanaan urusan pemerintahan bidang pertanian, ketahanan pangan, dan perikanan di Kota Singkawang.',
            'urutan'    => 1,
        ]);

        $kabid = OrgMember::create([
            'parent_id' => $kadis->id,
            'jabatan'   => 'Kepala Bidang Ketahanan Pangan',
            'nama'      => null,
            'tugas'     => 'Memimpin perumusan kebijakan, pemantauan stabilitas pasokan, dan pengendalian gejolak harga pangan Kota Singkawang.',
            'urutan'    => 1,
        ]);

        $analis = OrgMember::create([
            'parent_id' => $kabid->id,
            'jabatan'   => 'Pengelola & Analis Data Pangan',
            'nama'      => null,
            'tugas'     => 'Memvalidasi data harga pasar, menjalankan analisis gejolak (Z-Score & Isolation Forest), serta menyusun laporan bulanan.',
            'urutan'    => 1,
        ]);

        OrgMember::create([
            'parent_id' => $analis->id,
            'jabatan'   => 'Enumerator Pasar Produsen',
            'nama'      => null,
            'tugas'     => 'Mencatat dan mengimpor harga harian tingkat produsen serta melaporkan stok akhir bulan.',
            'urutan'    => 1,
        ]);

        OrgMember::create([
            'parent_id' => $analis->id,
            'jabatan'   => 'Enumerator Pasar Beringin',
            'nama'      => null,
            'tugas'     => 'Melakukan survei harga pangan harian tingkat konsumen dan pencatatan alasan gejolak di Pasar Beringin.',
            'urutan'    => 2,
        ]);

        OrgMember::create([
            'parent_id' => $analis->id,
            'jabatan'   => 'Enumerator Pasar Alianyang',
            'nama'      => null,
            'tugas'     => 'Melakukan survei harga pangan harian tingkat konsumen dan pencatatan alasan gejolak di Pasar Alianyang.',
            'urutan'    => 3,
        ]);
    }
}
