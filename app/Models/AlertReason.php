<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlertReason extends Model
{
    protected $guarded = [];

    public function priceAlert()
    {
        return $this->belongsTo(PriceAlert::class);
    }

    public function reasonTemplate()
    {
        return $this->belongsTo(ReasonTemplate::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
