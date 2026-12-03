<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlertReason extends Model
{
    protected $fillable = [
        'price_alert_id',
        'reason_template_id',
        'catatan',
        'user_id',
    ];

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
