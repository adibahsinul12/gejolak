<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BmkgWeatherService
{
    private const ADM4_SINGKAWANG = '61.72.01.1001'; // Kota Singkawang, Singkawang Tengah
    private const API_URL = 'https://api.bmkg.go.id/publik/prakiraan-cuaca';
    private const CACHE_KEY = 'harpa_bmkg_singkawang_v1';
    private const FALLBACK_KEY = 'harpa_bmkg_singkawang_last_ok_v1';

    /**
     * Ambil prakiraan cuaca Kota Singkawang dari API Publik BMKG (cache 30 menit + fallback offline 24 jam).
     */
    public function ambilPrakiraan(bool $forceInTest = false): ?array
    {
        if (app()->runningUnitTests() && ! $forceInTest) {
            return null;
        }

        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $resp = Http::timeout(4)
                ->connectTimeout(3)
                ->acceptJson()
                ->get(self::API_URL, ['adm4' => self::ADM4_SINGKAWANG]);

            if (! $resp->successful()) {
                return $this->fallbackTersimpan();
            }

            $parsed = $this->parseResponBmkg($resp->json());
            if (! $parsed) {
                return $this->fallbackTersimpan();
            }

            Cache::put(self::CACHE_KEY, $parsed, now()->addMinutes(30));
            Cache::put(self::FALLBACK_KEY, $parsed, now()->addHours(24));

            return $parsed;
        } catch (\Throwable $e) {
            return $this->fallbackTersimpan();
        }
    }

    private function fallbackTersimpan(): ?array
    {
        $last = Cache::get(self::FALLBACK_KEY);
        if (! is_array($last)) {
            return null;
        }
        $last['dari_cache_cadangan'] = true;

        return $last;
    }

    private function parseResponBmkg(mixed $json): ?array
    {
        if (! is_array($json) || empty($json['data'][0]['cuaca'])) {
            return null;
        }

        $lokasiRaw = $json['lokasi'] ?? ($json['data'][0]['lokasi'] ?? []);
        $kotkab = trim((string) ($lokasiRaw['kotkab'] ?? 'Kota Singkawang'));
        $kecamatan = trim((string) ($lokasiRaw['kecamatan'] ?? 'Singkawang Tengah'));

        $slots = [];
        foreach ($json['data'][0]['cuaca'] as $grupHari) {
            if (! is_array($grupHari)) {
                continue;
            }
            foreach ($grupHari as $item) {
                if (! is_array($item) || empty($item['local_datetime'])) {
                    continue;
                }
                $slots[] = $item;
            }
        }

        if (empty($slots)) {
            return null;
        }

        $batasSekarang = now()->subMinutes(90);
        $indexMulai = 0;
        foreach ($slots as $idx => $s) {
            try {
                if (Carbon::parse($s['local_datetime'])->greaterThanOrEqualTo($batasSekarang)) {
                    $indexMulai = $idx;
                    break;
                }
            } catch (\Throwable $e) {
                // abaikan format tanggal tidak standar
            }
        }

        $slice = array_slice($slots, $indexMulai, 5);
        $terformat = array_map(fn (array $s) => $this->formatSlot($s), $slice);

        $saatIni = $terformat[0];
        $berikutnya = array_slice($terformat, 1, 4);
        $dampak = $this->nilaiDampakPangan($terformat);

        return [
            'lokasi'              => $kotkab,
            'sub_lokasi'          => $kecamatan,
            'saat_ini'            => $saatIni,
            'berikutnya'          => $berikutnya,
            'dampak'              => $dampak,
            'diperbarui'          => now()->format('H:i').' WIB',
            'dari_cache_cadangan' => false,
        ];
    }

    private function formatSlot(array $s): array
    {
        $desc = trim((string) ($s['weather_desc'] ?? 'Berawan'));
        $jam = '--:--';
        $hariLabel = '';
        try {
            $dt = Carbon::parse($s['local_datetime']);
            $jam = $dt->format('H:i');
            $hariLabel = $dt->isToday() ? 'Hari ini' : ($dt->isTomorrow() ? 'Besok' : $dt->format('d/m'));
        } catch (\Throwable $e) {
            // default
        }

        return [
            'jam'        => $jam,
            'hari'       => $hariLabel,
            'suhu'       => (int) round((float) ($s['t'] ?? 0)),
            'kelembapan' => (int) round((float) ($s['hu'] ?? 0)),
            'angin'      => round((float) ($s['ws'] ?? 0), 1),
            'deskripsi'  => $desc,
            'ikon'       => $this->pilihIkon($desc),
        ];
    }

    private function pilihIkon(string $desc): string
    {
        $low = mb_strtolower($desc);
        if (str_contains($low, 'petir') || str_contains($low, 'badai')) {
            return 'petir';
        }
        if (str_contains($low, 'hujan')) {
            return 'hujan';
        }
        if (str_contains($low, 'cerah berawan')) {
            return 'cerah_berawan';
        }
        if (str_contains($low, 'cerah')) {
            return 'cerah';
        }

        return 'berawan';
    }

    /**
     * Evaluasi potensi dampak cuaca 12-15 jam ke depan terhadap panen & distribusi pangan.
     */
    private function nilaiDampakPangan(array $slots): array
    {
        $adaEkstrem = false;
        $adaHujan = false;

        foreach ($slots as $s) {
            $low = mb_strtolower($s['deskripsi']);
            if (str_contains($low, 'petir') || str_contains($low, 'lebat') || str_contains($low, 'badai') || $s['angin'] >= 25) {
                $adaEkstrem = true;
                break;
            }
            if (str_contains($low, 'hujan')) {
                $adaHujan = true;
            }
        }

        if ($adaEkstrem) {
            return [
                'tingkat' => 'waspada',
                'label'   => 'Waspada Cuaca Ekstrem',
                'pesan'   => 'Berpotensi menghambat panen (cabai/sayur) dan distribusi pasokan ke pasar.',
            ];
        }

        if ($adaHujan) {
            return [
                'tingkat' => 'perhatian',
                'label'   => 'Potensi Hujan',
                'pesan'   => 'Pantau kelancaran pengiriman komoditas segar dari sentra produsen ke pasar konsumen.',
            ];
        }

        return [
            'tingkat' => 'kondusif',
            'label'   => 'Cuaca Kondusif',
            'pesan'   => 'Mendukung kelancaran aktivitas panen, pengangkutan, dan distribusi pangan harian.',
        ];
    }
}
