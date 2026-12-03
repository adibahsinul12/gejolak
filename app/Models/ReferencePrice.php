<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferencePrice extends Model
{
    protected $fillable = [
        'commodity_id',
        'jenis',
        'harga',
        'berlaku_mulai',
        'berlaku_sampai',
        'keterangan',
    ];

    protected $casts = [
        'harga'          => 'float',
        'berlaku_mulai'  => 'date',
        'berlaku_sampai' => 'date',
    ];

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }
}
