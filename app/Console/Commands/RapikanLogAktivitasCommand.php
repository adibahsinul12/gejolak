<?php

namespace App\Console\Commands;

use App\Services\ActivityLogRetentionService;
use Illuminate\Console\Command;

class RapikanLogAktivitasCommand extends Command
{
    protected $signature = 'harpa:rapikan-log {--hari=30 : Pindahkan log aktif yang lebih lama dari N hari ke arsip}';

    protected $description = 'Arsipkan log aktivitas lama (>30 hari) dan hapus permanen arsip yang melewati masa simpan 30 hari.';

    public function handle(ActivityLogRetentionService $service): int
    {
        $hari = max(1, (int) $this->option('hari'));
        $hasil = $service->maintain(true, $hari);

        $this->info("Selesai merapikan log aktivitas: {$hasil['archived']} log dipindahkan ke arsip, {$hasil['deleted']} arsip kedaluwarsa dihapus permanen.");

        return self::SUCCESS;
    }
}
