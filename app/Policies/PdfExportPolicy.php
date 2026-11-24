<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\PdfExport;
use App\Models\User;

class PdfExportPolicy
{
    public function index(?User $user, Game $game): bool
    {
        return $user !== null;
    }

    public function download(?User $user, ?PdfExport $export = null): bool
    {
        return $user !== null && ($export === null || $export->status === PdfExport::STATUS_COMPLETED);
    }

    public function destroy(?User $user, ?PdfExport $export = null): bool
    {
        return $user !== null;
    }
}
