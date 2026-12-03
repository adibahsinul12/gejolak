<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commodity extends Model
{
    protected $fillable = [
        'nama',
        'satuan',
        'kelompok',
        'untuk_produsen',
        'untuk_konsumen',
        'dipantau',
        'untuk_stok',
        'aktif',
    ];

    protected $casts = [
        'untuk_produsen' => 'boolean',
        'untuk_konsumen' => 'boolean',
        'dipantau'       => 'boolean',
        'untuk_stok'     => 'boolean',
        'aktif'          => 'boolean',
    ];

    public function aliases()
    {
        return $this->hasMany(CommodityAlias::class);
    }

    public function threshold()
    {
        return $this->hasOne(Threshold::class);
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    // Komoditas yang boleh tampil di mode produsen/konsumen
    public function scopeUntukJenis($query, string $jenis)
    {
        return $query->where($jenis === 'produsen' ? 'untuk_produsen' : 'untuk_konsumen', true);
    }
}