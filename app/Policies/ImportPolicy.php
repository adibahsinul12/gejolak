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

        if ($user->role === 'enumerator' && $user->market_id) {
            return (int) $import->user_id === (int) $user->id
                && (int) $import->market_id === (int) $user->market_id;
        }

        return false;
    }
}
