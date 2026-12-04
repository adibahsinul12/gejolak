<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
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

        if (! is_file($script)) {
            $this->error('Skrip Python Isolation Forest tidak ditemukan.');

            return self::FAILURE;
        }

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

        $contaminationRaw = $this->option('contamination') !== null && $this->option('contamination') !== ''
            ? $this->option('contamination')
            : AppSetting::getValue('iforest_contamination', '0.05');

        $minRowsRaw = $this->option('min-rows') !== null && $this->option('min-rows') !== ''
            ? $this->option('min-rows')
            : AppSetting::getValue('iforest_min_rows', '15');

        if (! is_numeric($contaminationRaw) || (float) $contaminationRaw <= 0 || (float) $contaminationRaw > 0.5) {
            $this->error('Parameter --contamination harus berupa angka di antara 0.001 hingga 0.5.');

            return self::FAILURE;
        }
        if (! is_numeric($minRowsRaw) || (int) $minRowsRaw < 5 || (int) $minRowsRaw > 500) {
            $this->error('Parameter --min-rows harus berupa bilangan bulat antara 5 hingga 500.');

            return self::FAILURE;
        }

        $contamination = number_format((float) $contaminationRaw, 4, '.', '');
        $minRows       = (string) (int) $minRowsRaw;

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
            Log::error('Eksekusi Python iforest.py gagal.', [
                'exit_code' => $proses->getExitCode(),
                'output'    => mb_substr($err, 0, 2000),
            ]);
            if (str_contains($err, 'ModuleNotFoundError') || str_contains($err, 'No module named')) {
                $this->error('Paket Python (pandas/scikit-learn) belum terpasang. Ikuti petunjuk di python/README.txt.');
            } else {
                $this->error('Gagal menjalankan skrip Python iforest.py. Periksa log aplikasi untuk detail lengkap.');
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
