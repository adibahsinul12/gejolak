<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommodityAlias extends Model
{
    protected $fillable = [
        'commodity_id',
        'alias',
    ];

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }
}