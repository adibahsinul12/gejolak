<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class JalankanIforest extends Command
{
    protected $signature = 'harpa:iforest {--contamination= : Proporsi anomali Isolation Forest (kosong = baca pengaturan DB)} {--min-rows= : Minimal baris latih per kelompok (kosong = baca pengaturan DB)}';

    protected $description = 'Menjalankan pipeline penuh Isolation Forest (ekspor fitur -> Python iforest.py -> impor hasil)';

    public function handle(): int
    {
        $fiturPath = storage_path('app/ml/fitur.csv');
        $hasilPath = storage_path('app/ml/hasil_iforest.csv');
        $script    = base_path('python/iforest.py');

        // Tahap 1: Ekspor fitur
        $this->info('Tahap 1/3: Mengekspor fitur deret harga...');
        $kodeEkspor = $this->call('harpa:ekspor-fitur', ['--keluaran' => $fiturPath]);
        if ($kodeEkspor !== self::SUCCESS) {
            return self::FAILURE;
        }

        // Tahap 2: Jalankan Python iforest.py memakai Symfony Process (aman untuk path berspasi)
        $pythonBin = $this->cariPython();
        if ($pythonBin === null) {
            $this->error('Python tidak ditemukan di sistem. Pasang Python 3 dan paket pandas/scikit-learn sesuai panduan di python/README.txt, atau atur HARPA_PYTHON_BIN di .env.');

            return self::FAILURE;
        }

        $contamination = $this->option('contamination') !== null && $this->option('contamination') !== ''
            ? (string) $this->option('contamination')
            : (string) AppSetting::getValue('iforest_contamination', '0.05');

        $minRows = $this->option('min-rows') !== null && $this->option('min-rows') !== ''
            ? (string) $this->option('min-rows')
            : (string) AppSetting::getValue('iforest_min_rows', '30');

        $this->info("Tahap 2/3: Menjalankan Isolation Forest menggunakan {$pythonBin} (contamination={$contamination}, min-rows={$minRows})...");
        $proses = new Process([
            $pythonBin,
            $script,
            '--input', $fiturPath,
            '--output', $hasilPath,
            '--contamination', $contamination,
            '--min-rows', $minRows,
        ]);
        $proses->setTimeout(180);
        $proses->run();

        if (! $proses->isSuccessful()) {
            $err = trim($proses->getErrorOutput() ?: $proses->getOutput());
            if (str_contains($err, 'ModuleNotFoundError') || str_contains($err, 'No module named')) {
                $this->error("Paket Python (pandas/scikit-learn) belum terpasang. Ikuti petunjuk di python/README.txt.\nDetail: {$err}");
            } else {
                $this->error("Gagal menjalankan skrip Python iforest.py.\nDetail: {$err}");
            }

            return self::FAILURE;
        }

        if (trim($proses->getOutput()) !== '') {
            $this->line(trim($proses->getOutput()));
        }

        // Tahap 3: Impor hasil ke price_alerts
        $this->info('Tahap 3/3: Mengimpor hasil anomali ke tabel price_alerts...');

        return $this->call('harpa:impor-iforest', ['berkas' => $hasilPath]);
    }

    private function cariPython(): ?string
    {
        $kandidat = array_filter([
            config('harpa.python_bin'),
            base_path('python/venv/Scripts/python.exe'),
            base_path('python/venv/bin/python'),
            'python',
            'py',
        ]);

        foreach ($kandidat as $bin) {
            // Jika berupa path absolut, cek apakah file ada terlebih dahulu
            if ((str_contains($bin, '/') || str_contains($bin, '\\')) && ! is_file($bin)) {
                continue;
            }

            $cek = new Process([$bin, '--version']);
            $cek->setTimeout(10);
            $cek->run();
            if ($cek->isSuccessful()) {
                return $bin;
            }
        }

        return null;
    }
}
