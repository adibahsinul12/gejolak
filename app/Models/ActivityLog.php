<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'aksi',
        'keterangan',
        'ip_address',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Catat aktivitas penting pengguna secara aman (tidak pernah menggagalkan aksi utama).
     */
    public static function catat(string $aksi, string $keterangan, ?int $userId = null): void
    {
        try {
            if (! Schema::hasTable('activity_logs')) {
                return;
            }

            static::create([
                'user_id'    => $userId ?? auth()->id(),
                'aksi'       => $aksi,
                'keterangan' => mb_substr($keterangan, 0, 255),
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable) {
            // Abaikan error logging agar tidak mengganggu transaksi utama
        }
    }
}
