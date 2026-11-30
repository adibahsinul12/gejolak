<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Threshold extends Model
{
    protected $guarded = [];

    protected $casts = [
        'persen' => 'float',
        'aktif'  => 'boolean',
    ];

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }
}
