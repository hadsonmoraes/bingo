<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\Game;
use App\Models\User;

class CardPolicy
{
    public function view(?User $user, Game $game): bool
    {
        return $user !== null;
    }

    public function generate(?User $user, Game $game): bool
    {
        return $user !== null;
    }

    public function buyer(?User $user, ?Card $card = null): bool
    {
        return $user !== null
            && ($card === null || ($card->status !== Card::STATUS_CANCELLED && $card->status !== Card::STATUS_WINNER));
    }

    public function cancel(?User $user, ?Card $card = null): bool
    {
        return $user !== null && ($card === null || $card->status !== Card::STATUS_WINNER);
    }

    public function print(?User $user, Game $game): bool
    {
        return $user !== null;
    }

    public function pdf(?User $user, Game $game): bool
    {
        return $user !== null;
    }

    public function check(?User $user, Game $game): bool
    {
        return true; // endpoint público para conferência
    }

    public function art(?User $user, Game $game): bool
    {
        return $user !== null;
    }
}
