<?php

namespace App\Policies;

use App\Models\PriceAlert;
use App\Models\User;

class PriceAlertPolicy
{
    /**
     * Hanya admin atau enumerator pemegang pasar terkait yang boleh mengisi alasan gejolak.
     */
    public function createReason(User $user, PriceAlert $priceAlert): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'enumerator' && $user->market_id) {
            return (int) $priceAlert->market_id === (int) $user->market_id;
        }

        return false;
    }
}
