<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Support\Facades\Auth;

class ParticipantController extends Controller
{
    public function index()
    {
        $participations = Auth::user()->participations()
            ->with(['game', 'card'])
            ->latest()
            ->paginate(20);

        return view('participant.index', [
            'participations' => $participations,
        ]);
    }

    public function show(Game $game)
    {
        $participation = $game->participations()
            ->where('user_id', Auth::id())
            ->whereIn('status', ['active', 'pending', 'rejected', 'completed'])
            ->firstOrFail();

        return view('participant.show', [
            'game' => $game,
            'participation' => $participation,
        ]);
    }
}
