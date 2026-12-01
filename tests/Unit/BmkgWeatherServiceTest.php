<?php

namespace Tests\Unit;

use App\Services\BmkgWeatherService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BmkgWeatherServiceTest extends TestCase
{
    public function test_parse_respon_bmkg_dan_deteksi_waspada_cuaca_ekstrem(): void
    {
        Cache::flush();

        $sekarang = now()->addHour()->format('Y-m-d H:00:00');
        $nanti = now()->addHours(4)->format('Y-m-d H:00:00');

        Http::fake([
            'api.bmkg.go.id/*' => Http::response([
                'lokasi' => [
                    'kotkab'    => 'Kota Singkawang',
                    'kecamatan' => 'Singkawang Tengah',
                ],
                'data' => [[
                    'cuaca' => [[
                        [
                            'local_datetime' => $sekarang,
                            't'              => 28,
                            'hu'             => 95,
                            'ws'             => 6.2,
                            'weather_desc'   => 'Hujan Petir',
                        ],
                        [
                            'local_datetime' => $nanti,
                            't'              => 26,
                            'hu'             => 90,
                            'ws'             => 4.5,
                            'weather_desc'   => 'Berawan',
                        ],
                    ]],
                ]],
            ], 200),
        ]);

        $svc = new BmkgWeatherService();
        $hasil = $svc->ambilPrakiraan(forceInTest: true);

        $this->assertIsArray($hasil);
        $this->assertSame('Kota Singkawang', $hasil['lokasi']);
        $this->assertSame(28, $hasil['saat_ini']['suhu']);
        $this->assertSame('petir', $hasil['saat_ini']['ikon']);
        $this->assertSame('waspada', $hasil['dampak']['tingkat']);
        $this->assertCount(1, $hasil['berikutnya']);
    }

    public function test_fallback_ke_cache_cadangan_saat_offline(): void
    {
        Cache::flush();

        Cache::put('harpa_bmkg_singkawang_last_ok_v1', [
            'lokasi'     => 'Kota Singkawang',
            'sub_lokasi' => 'Singkawang Tengah',
            'saat_ini'   => ['jam' => '15:00', 'hari' => 'Hari ini', 'suhu' => 29, 'kelembapan' => 80, 'angin' => 5.0, 'deskripsi' => 'Berawan', 'ikon' => 'berawan'],
            'berikutnya' => [],
            'dampak'     => ['tingkat' => 'kondusif', 'label' => 'Cuaca Kondusif', 'pesan' => 'Aman'],
            'diperbarui' => '14:00 WIB',
        ], now()->addHours(2));

        Http::fake([
            'api.bmkg.go.id/*' => Http::response([], 503),
        ]);

        $svc = new BmkgWeatherService();
        $hasil = $svc->ambilPrakiraan(forceInTest: true);

        $this->assertIsArray($hasil);
        $this->assertTrue($hasil['dari_cache_cadangan']);
        $this->assertSame(29, $hasil['saat_ini']['suhu']);
    }
}
