<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLogArchive extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'original_id',
        'user_id',
        'user_name',
        'aksi',
        'keterangan',
        'ip_address',
        'logged_at',
        'archived_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'logged_at'   => 'datetime',
            'archived_at' => 'datetime',
            'expires_at'  => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
