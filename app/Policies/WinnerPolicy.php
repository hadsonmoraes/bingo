<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\Game;
use App\Models\User;
use App\Models\Winner;

class WinnerPolicy
{
    public function validate(User $user, Game $game): bool
    {
        return $game->canUserOperate($user);
    }

    public function undo(User $user, Winner $winner): bool
    {
        return $winner->game->canUserManage($user);
    }

    public function view(User $user, Game $game, Card $card): bool
    {
        return $game->canUserAccess($user) && $card->game_id === $game->id;
    }
}
