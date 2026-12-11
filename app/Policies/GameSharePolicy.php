<?php

namespace App\Policies;

use App\Models\GameShare;
use App\Models\User;

class GameSharePolicy
{
    public function accept(User $user, GameShare $share): bool
    {
        return $share->user_id === $user->id && $share->isPending();
    }
}
