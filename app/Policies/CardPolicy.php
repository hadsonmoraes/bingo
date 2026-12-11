<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\Game;
use App\Models\User;

class CardPolicy
{
    public function view(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function manage(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function generate(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function buyer(User $user, Card $card): bool
    {
        return $card->game->canUserManage($user)
            && ! in_array($card->status, [Card::STATUS_CANCELLED, Card::STATUS_WINNER], true);
    }

    public function cancel(User $user, Card $card): bool
    {
        return $card->game->canUserManage($user) && $card->status !== Card::STATUS_WINNER;
    }

    public function print(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function pdf(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function check(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function art(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }
}
