<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockRecord extends Model
{
    protected $fillable = [
        'bulan',
        'commodity_id',
        'jumlah',
        'satuan',
        'catatan',
        'user_id',
    ];

    protected $casts = [
        'jumlah' => 'float',
    ];

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
