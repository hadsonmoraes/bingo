<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\Game;
use App\Models\User;
use App\Models\Winner;

class WinnerPolicy
{
    public function validate(?User $user, ?Game $game = null): bool
    {
        return $user !== null;
    }

    public function undo(?User $user, ?Winner $winner = null): bool
    {
        return $user !== null;
    }

    public function view(?User $user, Game $game, Card $card): bool
    {
        return $user !== null;
    }
}
