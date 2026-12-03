<?php

namespace App\Policies;

use App\Models\Import;
use App\Models\User;

class ImportPolicy
{
    /**
     * Admin boleh membatalkan impor mana pun; enumerator hanya boleh membatalkan impor miliknya di pasarnya.
     */
    public function undo(User $user, Import $import): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'enumerator') {
            return (int) $import->user_id === (int) $user->id
                && $user->hasMarketAccess((int) $import->market_id);
        }

        return false;
    }
}
