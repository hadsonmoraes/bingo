<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\User;

class GamePolicy
{
    public function view(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isOrganizer();
    }

    public function update(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function delete(User $user, Game $game): bool
    {
        return $game->isOwner($user);
    }

    public function start(User $user, Game $game): bool
    {
        return $game->canUserOperate($user);
    }

    public function pause(User $user, Game $game): bool
    {
        return $game->canUserOperate($user);
    }

    public function resume(User $user, Game $game): bool
    {
        return $game->canUserOperate($user);
    }

    public function finish(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function state(User $user, Game $game): bool
    {
        return $this->view($user, $game);
    }

    public function threshold(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function operate(User $user, Game $game): bool
    {
        return $game->canUserOperate($user);
    }

    public function manageCards(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function managePrizes(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function manageParticipants(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function manageTemplates(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function manageShares(User $user, Game $game): bool
    {
        return $game->canUserShare($user);
    }

    public function transferOwnership(User $user, Game $game): bool
    {
        return $game->isOwner($user);
    }

    // Abilities invocadas pelos controllers passando o model Game.

    public function generate(User $user, Game $game): bool
    {
        return $game->canUserManage($user);
    }

    public function print(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function pdf(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function art(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function check(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function advance(User $user, Game $game): bool
    {
        return $game->canUserOperate($user);
    }

    public function validate(User $user, Game $game): bool
    {
        return $game->canUserOperate($user);
    }

    public function index(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }
}
