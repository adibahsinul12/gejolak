<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwalkan pembersihan berkas sementara impor dan retensi arsip log aktivitas setiap hari
Schedule::command('harpa:bersihkan-tmp')->daily();
Schedule::command('harpa:rapikan-log')->daily();
