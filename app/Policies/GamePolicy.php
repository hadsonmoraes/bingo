<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\User;

class GamePolicy
{
    public function view(?User $user, Game $game): bool
    {
        return $user !== null;
    }

    public function create(?User $user): bool
    {
        return $user !== null;
    }

    public function update(?User $user, ?Game $game = null): bool
    {
        return $user !== null;
    }

    public function delete(?User $user, ?Game $game = null): bool
    {
        return $user !== null;
    }

    public function start(?User $user, ?Game $game = null): bool
    {
        return $user !== null && ($game === null || $game->status === Game::STATUS_SETUP);
    }

    public function pause(?User $user, ?Game $game = null): bool
    {
        return $user !== null && ($game === null || $game->status === Game::STATUS_IN_PROGRESS);
    }

    public function resume(?User $user, ?Game $game = null): bool
    {
        return $user !== null && ($game === null || $game->status === Game::STATUS_PAUSED);
    }

    public function finish(?User $user, ?Game $game = null): bool
    {
        return $user !== null && ($game === null || in_array($game->status, [Game::STATUS_IN_PROGRESS, Game::STATUS_PAUSED]));
    }

    public function state(?User $user, ?Game $game = null): bool
    {
        return true; // endpoint público via polling (telão)
    }

    public function threshold(?User $user, ?Game $game = null): bool
    {
        return $user !== null;
    }

    public function draw(?User $user, ?Game $game = null): bool
    {
        return $user !== null;
    }

    public function validate(?User $user, ?Game $game = null): bool
    {
        return $user !== null;
    }

    public function generate(?User $user, ?Game $game = null): bool
    {
        return $user !== null;
    }
}
