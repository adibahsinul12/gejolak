<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceAlert extends Model
{
    protected $fillable = [
        'tanggal',
        'commodity_id',
        'market_id',
        'jenis',
        'metode',
        'nilai',
        'tingkat',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nilai'   => 'float',
    ];

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }

    public function market()
    {
        return $this->belongsTo(Market::class);
    }

    public function reasons()
    {
        return $this->hasMany(AlertReason::class)->latest();
    }
}
