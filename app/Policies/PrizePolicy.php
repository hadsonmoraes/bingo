<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\Prize;
use App\Models\User;

class PrizePolicy
{
    public function view(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function create(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function update(User $user, Prize $prize): bool
    {
        return $prize->game->canUserManage($user);
    }

    public function delete(User $user, Prize $prize): bool
    {
        return $prize->game->canUserManage($user);
    }

    public function advance(User $user, Game $game): bool
    {
        return $game->canUserOperate($user);
    }
}
