<?php

namespace App\Console\Commands;

use App\Services\PriceSheetReader;
use Illuminate\Console\Command;

class CekHeaderExcel extends Command
{
    protected $signature = 'harpa:cek-header {berkas : Path berkas Excel (.xls/.xlsx)} {jenis : produsen atau konsumen}';

    protected $description = 'Memeriksa struktur lembar, kecocokan kolom komoditas/alias, dan kolom tak dikenal pada berkas Excel';

    public function handle(PriceSheetReader $reader): int
    {
        $berkas = (string) $this->argument('berkas');
        $jenis  = strtolower(trim((string) $this->argument('jenis')));

        if (! in_array($jenis, ['produsen', 'konsumen'], true)) {
            $this->error("Argumen jenis harus 'produsen' atau 'konsumen'.");

            return self::FAILURE;
        }

        $path = (str_starts_with($berkas, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $berkas))
            ? $berkas
            : base_path($berkas);

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("Berkas tidak ditemukan atau tidak dapat dibaca: {$path}");

            return self::FAILURE;
        }

        try {
            $hasil = $reader->read($path, $jenis);
        } catch (\Throwable $e) {
            $this->error('Gagal membaca berkas: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("=== Laporan Cek Header Excel ({$jenis}) ===");
        $this->line("Berkas: {$path}");
        $this->line('Total lembar: '.count($hasil['lembar']));
        $this->newLine();

        foreach ($hasil['lembar'] as $idx => $lembar) {
            $nomor = $idx + 1;
            $status = $lembar['valid']
                ? "VALID (baris judul ditemukan di baris ke-{$lembar['baris_judul']})"
                : 'TIDAK VALID (tidak ditemukan header No+Tanggal)';

            $this->info("[Lembar {$nomor}] {$lembar['nama_lembar_trim']} — {$status}");

            if ($lembar['valid']) {
                $rentang = $lembar['tanggal_mulai']
                    ? "{$lembar['tanggal_mulai']} s.d. {$lembar['tanggal_akhir']}"
                    : '-';
                $this->line("  Hari data     : {$lembar['jumlah_hari']} hari ({$rentang}) | Harga terbaca: {$lembar['jumlah_harga']}");
                $this->line('  Pilihan awal  : '.($lembar['terpilih_default'] ? 'Tercentang default' : 'Tidak tercentang default'));

                if (! empty($lembar['daftar_peringatan'])) {
                    $this->warn('  Peringatan:');
                    foreach ($lembar['daftar_peringatan'] as $p) {
                        $this->line("    - {$p}");
                    }
                }

                $this->line('  Kolom cocok ('.count($lembar['kolom_cocok']).'):');
                foreach ($lembar['kolom_cocok'] as $kc) {
                    $this->line("    ✓ {$kc['kolom']} -> {$kc['nama_komoditas']} [lewat {$kc['sumber']}]");
                }

                if (! empty($lembar['kolom_tak_dikenal'])) {
                    $this->warn('  Kolom TIDAK DIKENAL ('.count($lembar['kolom_tak_dikenal']).'):');
                    foreach ($lembar['kolom_tak_dikenal'] as $kt) {
                        $this->line("    ! {$kt}");
                    }
                } else {
                    $this->line('  Kolom tidak dikenal: tidak ada.');
                }
            } else {
                foreach ($lembar['daftar_peringatan'] as $p) {
                    $this->warn("  - {$p}");
                }
            }

            $this->newLine();
        }

        return self::SUCCESS;
    }
}
