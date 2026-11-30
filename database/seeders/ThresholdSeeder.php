<?php

namespace Database\Seeders;

use App\Models\Commodity;
use App\Models\Threshold;
use Illuminate\Database\Seeder;

class ThresholdSeeder extends Seeder
{
    public function run(): void
    {
        // Nilai ambang awal per komoditas yang dipantau (persen)
        $khusus = [
            'Telur Ayam Ras'            => 5.00,
            'Ayam Ras Pedaging (Hidup)' => 10.00,
            'Cabai Merah Keriting'      => 15.00,
            'Cabai Merah Besar'         => 15.00,
            'Cabai Rawit Merah'         => 15.00,
            'Bawang Merah'              => 15.00,
        ];

        $dipantau = Commodity::where('dipantau', true)->get();

        foreach ($dipantau as $c) {
            Threshold::updateOrCreate(
                ['commodity_id' => $c->id],
                [
                    'persen' => $khusus[$c->nama] ?? 10.00,
                    'aktif'  => true,
                ]
            );
        }
    }
}
