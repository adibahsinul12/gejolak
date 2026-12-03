<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ActivityLogArchive;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityLogRetentionService
{
    public const DAYS_BEFORE_ARCHIVE = 30;
    public const DAYS_IN_ARCHIVE = 30;

    /**
     * Jalankan pengarsipan log aktif (> $archiveAfterDays hari)
     * dan penghapusan permanen arsip yang sudah melewati masa simpan 30 hari.
     *
     * @return array{archived: int, deleted: int, skipped: bool}
     */
    public function maintain(bool $force = false, int $archiveAfterDays = self::DAYS_BEFORE_ARCHIVE): array
    {
        if (! Schema::hasTable('activity_logs') || ! Schema::hasTable('activity_log_archives')) {
            return ['archived' => 0, 'deleted' => 0, 'skipped' => true];
        }

        $cacheKey = 'harpa_log_retention_last_run';
        if (! $force && ! Cache::add($cacheKey, now()->timestamp, now()->addHours(6))) {
            return ['archived' => 0, 'deleted' => 0, 'skipped' => true];
        }

        $archiveAfterDays = max(1, $archiveAfterDays);
        $now = now();
        $batasArsip = $now->copy()->subDays($archiveAfterDays);
        $kedaluwarsaBaru = $now->copy()->addDays(self::DAYS_IN_ARCHIVE);

        $archivedCount = 0;
        $deletedCount = 0;

        DB::transaction(function () use ($batasArsip, $now, $kedaluwarsaBaru, &$archivedCount, &$deletedCount) {
            // 1. Pindahkan log aktif yang lebih lama dari batas hari ke tabel arsip (per 200 baris)
            do {
                $batch = ActivityLog::with('user:id,name')
                    ->where('created_at', '<', $batasArsip)
                    ->orderBy('id')
                    ->limit(200)
                    ->get();

                if ($batch->isEmpty()) {
                    break;
                }

                $rows = [];
                $ids = [];

                foreach ($batch as $log) {
                    $ids[] = $log->id;
                    $rows[] = [
                        'original_id' => $log->id,
                        'user_id'     => $log->user_id,
                        'user_name'   => $log->user?->name,
                        'aksi'        => $log->aksi,
                        'keterangan'  => $log->keterangan,
                        'ip_address'  => $log->ip_address,
                        'logged_at'   => $log->created_at ?? $now,
                        'archived_at' => $now,
                        'expires_at'  => $kedaluwarsaBaru,
                    ];
                }

                ActivityLogArchive::insert($rows);
                ActivityLog::whereIn('id', $ids)->delete();
                $archivedCount += count($ids);
            } while (count($ids) === 200);

            // 2. Hapus permanen arsip yang sudah melewati masa retensi 30 hari
            $deletedCount = ActivityLogArchive::where('expires_at', '<=', $now)->delete();
        });

        if ($force) {
            Cache::put($cacheKey, now()->timestamp, now()->addHours(6));
        }

        return [
            'archived' => $archivedCount,
            'deleted'  => $deletedCount,
            'skipped'  => false,
        ];
    }
}
