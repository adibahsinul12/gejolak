<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BersihkanTmpImpor extends Command
{
    protected $signature = 'harpa:bersihkan-tmp';

    protected $description = 'Menghapus berkas sementara impor yang berusia lebih dari 24 jam';

    public function handle(): int
    {
        $batasWaktu = now()->subHours(24)->timestamp;
        $files = Storage::files('imports_tmp');
        $dihapus = 0;

        foreach ($files as $file) {
            if (Storage::lastModified($file) < $batasWaktu) {
                Storage::delete($file);
                $dihapus++;
            }
        }

        $this->info("Pembersihan selesai: {$dihapus} berkas sementara (> 24 jam) dihapus dari total ".count($files).' berkas.');

        return self::SUCCESS;
    }
}
