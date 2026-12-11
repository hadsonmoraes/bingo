<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\PdfExport;
use App\Models\User;

class PdfExportPolicy
{
    public function index(User $user, Game $game): bool
    {
        return $game->canUserAccess($user);
    }

    public function download(User $user, PdfExport $export): bool
    {
        return $export->game->canUserAccess($user) && $export->status === PdfExport::STATUS_COMPLETED;
    }

    public function destroy(User $user, PdfExport $export): bool
    {
        return $export->game->canUserManage($user);
    }
}
