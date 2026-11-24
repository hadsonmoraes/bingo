<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\Prize;
use App\Models\User;

class PrizePolicy
{
    public function view(?User $user, Game $game): bool
    {
        return $user !== null;
    }

    public function create(?User $user, mixed $model = null): bool
    {
        return $user !== null;
    }

    public function update(?User $user, ?Prize $prize = null): bool
    {
        return $user !== null && ($prize === null || ! $prize->winner()->exists());
    }

    public function delete(?User $user, ?Prize $prize = null): bool
    {
        return $user !== null && ($prize === null || ! $prize->winner()->exists());
    }

    public function advance(?User $user, Game $game): bool
    {
        return $user !== null;
    }
}
