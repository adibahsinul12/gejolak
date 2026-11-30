<?php

namespace App\Services;

use App\Models\Commodity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PriceSeriesService
{
    public const BULAN = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    /**
     * Ambil ambang gejolak (%) untuk komoditas.
     * Membaca tabel thresholds jika sudah ada, atau fallback ke config/harpa.php.
     * Mengembalikan null jika ambang dinonaktifkan.
     */
    public function ambangKomoditas(?Commodity $komoditas): ?float
    {
        if (! $komoditas) {
            return null;
        }

        if (Schema::hasTable('thresholds')) {
            $baris = $komoditas->relationLoaded('threshold')
                ? $komoditas->threshold
                : DB::table('thresholds')
                    ->where('commodity_id', $komoditas->id)
                    ->first(['persen', 'aktif']);

            if ($baris !== null) {
                return $baris->aktif ? (float) $baris->persen : null;
            }

            if (! $komoditas->dipantau) {
                return null;
            }
        }

        return (float) config('harpa.ambang.'.$komoditas->nama, config('harpa.ambang_default', 10));
    }

    /**
     * Agregasikan seri harga (terurut tanggal ASC) menurut skala harian, mingguan, atau bulanan,
     * lalu hitung persentase perubahan, selisih hari, dan penanda gejolak.
     *
     * @param  Collection  $data      Koleksi model Price (minimal punya tanggal & harga)
     * @param  string      $skala     harian|mingguan|bulanan
     * @param  float|null  $ambang    Persen ambang gejolak (null = tidak ditandai)
     * @param  int|null    $jedaMaks  Maksimal selisih hari untuk penandaan harian
     * @return array<int, array{tanggal: string, label: string, rata: float, ubah: ?float, selisih_hari: ?int, tanda: ?string}>
     */
    public function agregasi(Collection $data, string $skala, ?float $ambang, ?int $jedaMaks = null): array
    {
        $jedaMaks = $jedaMaks ?? (int) config('harpa.jeda_maks_hari', 3);

        // Kelompokkan per hari, per minggu dalam bulan (tgl 1-7 = Mgg 1, dst), atau per bulan
        $kelompok = $data->groupBy(function ($p) use ($skala) {
            $t = $p->tanggal;

            return match ($skala) {
                'harian'   => $t->format('Y-m-d'),
                'mingguan' => $t->format('Y-m').'-'.(int) ceil($t->day / 7),
                'bulanan'  => $t->format('Y-m'),
            };
        });

        $baris = [];
        $prev = null;
        $prevTanggal = null;

        foreach ($kelompok as $items) {
            $t = $items->first()->tanggal;
            $rata = round((float) $items->avg('harga'));

            $label = match ($skala) {
                'harian'   => $t->format('d-m-Y'),
                'mingguan' => 'Mgg '.(int) ceil($t->day / 7).' '.self::BULAN[$t->month].' '.$t->year,
                'bulanan'  => self::BULAN[$t->month].' '.$t->year,
            };

            $selisihHari = ($skala === 'harian' && $prevTanggal !== null)
                ? (int) $prevTanggal->diffInDays($t)
                : null;

            // Cegah pembagian nol bila harga periode sebelumnya <= 0
            $ubah = ($prev !== null && $prev > 0)
                ? round(($rata - $prev) / $prev * 100, 1)
                : null;

            // Pada skala harian, jangan tandai gejolak bila jeda antar titik > jeda_maks_hari
            $bolehTanda = $skala !== 'harian' || ($selisihHari !== null && $selisihHari <= $jedaMaks);
            $tanda = ($bolehTanda && $ubah !== null && $ambang !== null && $ambang > 0 && abs($ubah) >= $ambang)
                ? ($ubah > 0 ? 'naik' : 'turun')
                : null;

            $baris[] = [
                'tanggal'      => $t->format('Y-m-d'),
                'label'        => $label,
                'rata'         => $rata,
                'ubah'         => $ubah,
                'selisih_hari' => $selisihHari,
                'tanda'        => $tanda,
            ];

            $prev = $rata;
            $prevTanggal = $t;
        }

        return $baris;
    }
}
