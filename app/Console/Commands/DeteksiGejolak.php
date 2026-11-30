<?php

namespace App\Console\Commands;

use App\Services\GejolakService;
use Illuminate\Console\Command;

class DeteksiGejolak extends Command
{
    protected $signature = 'harpa:deteksi {--metode=semua : Metode deteksi (semua, persen, zscore)}';

    protected $description = 'Menjalankan deteksi gejolak harga (persen perubahan & Z-Score bergulir) ke tabel price_alerts';

    public function handle(GejolakService $service): int
    {
        $metode = (string) $this->option('metode');
        if (! in_array($metode, ['semua', 'persen', 'zscore'], true)) {
            $this->error('Pilihan --metode harus salah satu dari: semua, persen, zscore.');

            return self::FAILURE;
        }

        $ringkasan = $service->deteksi($metode);

        foreach ($ringkasan as $m => $jumlah) {
            $this->info("Metode {$m}: {$jumlah} peringatan tersimpan.");
        }

        return self::SUCCESS;
    }
}
