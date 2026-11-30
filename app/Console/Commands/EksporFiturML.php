<?php

namespace App\Console\Commands;

use App\Models\Commodity;
use App\Models\Market;
use App\Models\Price;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class EksporFiturML extends Command
{
    protected $signature = 'harpa:ekspor-fitur {--keluaran=storage/app/ml/fitur.csv : Path keluaran CSV fitur}';

    protected $description = 'Mengekspor fitur deret harga pangan ke CSV untuk pelatihan Isolation Forest';

    public function handle(): int
    {
        $keluaran = (string) $this->option('keluaran');
        $path = $this->resolvePath($keluaran);

        File::ensureDirectoryExists(dirname($path));

        $komoditasIds = Commodity::aktif()->where('dipantau', true)->pluck('id')->all();
        $pasarIds     = Market::aktif()->pluck('id')->all();

        $fp = fopen($path, 'w');
        if ($fp === false) {
            $this->error("Tidak dapat membuka berkas keluaran: {$path}");

            return self::FAILURE;
        }

        fputcsv($fp, [
            'tanggal', 'commodity_id', 'market_id', 'jenis', 'harga',
            'pct_1h', 'pct_7h', 'selisih_rata7', 'std7', 'rasio_rata30',
        ]);

        $jumlahBaris = 0;

        if (! empty($komoditasIds) && ! empty($pasarIds)) {
            $prices = Price::whereIn('commodity_id', $komoditasIds)
                ->whereIn('market_id', $pasarIds)
                ->orderBy('tanggal')
                ->get(['tanggal', 'commodity_id', 'market_id', 'jenis', 'harga']);

            foreach ($prices->groupBy(fn ($p) => $p->commodity_id.'|'.$p->market_id.'|'.$p->jenis) as $items) {
                $riwayat = [];

                foreach ($items as $p) {
                    $harga = (float) $p->harga;
                    $n = count($riwayat);

                    // Minimal 7 titik sebelumnya diperlukan agar pct_1h, pct_7h, selisih_rata7, std7, dan rasio_rata30 lengkap.
                    // Untuk rasio_rata30, gunakan hingga 30 titik sebelumnya yang tersedia (minimal 7 titik) agar seri bulanan tetap terproses.
                    if ($n >= 7) {
                        $prev1 = $riwayat[$n - 1];
                        $prev7 = $riwayat[$n - 7];

                        $jendela7  = array_slice($riwayat, -7);
                        $rata7     = array_sum($jendela7) / 7;
                        $varians7  = 0.0;
                        foreach ($jendela7 as $x) {
                            $varians7 += ($x - $rata7) ** 2;
                        }
                        $std7 = sqrt($varians7 / 7);

                        $jendela30 = array_slice($riwayat, -30);
                        $rata30    = array_sum($jendela30) / count($jendela30);

                        if ($prev1 > 0 && $prev7 > 0 && $rata30 > 0) {
                            $pct1h        = round(($harga - $prev1) / $prev1 * 100, 4);
                            $pct7h        = round(($harga - $prev7) / $prev7 * 100, 4);
                            $selisihRata7 = round($harga - $rata7, 4);
                            $rasioRata30  = round($harga / $rata30, 6);

                            fputcsv($fp, [
                                $p->tanggal->format('Y-m-d'),
                                $p->commodity_id,
                                $p->market_id,
                                $p->jenis,
                                $harga,
                                $pct1h,
                                $pct7h,
                                $selisihRata7,
                                round($std7, 4),
                                $rasioRata30,
                            ]);
                            $jumlahBaris++;
                        }
                    }

                    $riwayat[] = $harga;
                }
            }
        }

        fclose($fp);

        $this->info("Ekspor fitur selesai: {$jumlahBaris} baris ditulis ke {$path}");

        return self::SUCCESS;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
            return $path;
        }

        return base_path($path);
    }
}
