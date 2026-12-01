<?php

namespace Database\Seeders;

use App\Models\Market;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $produsen  = Market::where('nama', 'Produsen')->value('id');
        $konsumen1 = Market::where('nama', 'Pasar Konsumen 1')->value('id');
        $konsumen2 = Market::where('nama', 'Pasar Konsumen 2')->value('id');

        // Password otomatis di-hash oleh cast 'hashed' di model User.
        $akun = [
            ['name' => 'Admin',                 'username' => 'admin',     'role' => 'admin'],
            ['name' => 'Pimpinan',              'username' => 'pimpinan',  'role' => 'pimpinan'],
            ['name' => 'Enumerator Produsen',   'username' => 'produsen',  'role' => 'enumerator', 'jenis_default' => 'produsen', 'market_id' => $produsen],
            ['name' => 'Enumerator Konsumen 1', 'username' => 'konsumen1', 'role' => 'enumerator', 'jenis_default' => 'konsumen', 'market_id' => $konsumen1],
            ['name' => 'Enumerator Konsumen 2', 'username' => 'konsumen2', 'role' => 'enumerator', 'jenis_default' => 'konsumen', 'market_id' => $konsumen2],
        ];

        foreach ($akun as $a) {
            User::updateOrCreate(['username' => $a['username']], $a + ['password' => 'password', 'aktif' => true]);
        }
    }
}
