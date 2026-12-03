<?php

namespace App\Policies;

use App\Models\AlertReason;
use App\Models\User;

class AlertReasonPolicy
{
    /**
     * Admin boleh menghapus alasan mana pun; enumerator hanya boleh menghapus alasan miliknya sendiri di pasarnya.
     */
    public function delete(User $user, AlertReason $alertReason): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'enumerator' && $user->market_id) {
            $alert = $alertReason->priceAlert;

            return $alert !== null
                && (int) $alert->market_id === (int) $user->market_id
                && (int) $alertReason->user_id === (int) $user->id;
        }

        return false;
    }
}
