<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Game;
use App\Models\GameParticipation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GameParticipationController extends Controller
{
    public function index(Game $game)
    {
        $this->authorize('manageParticipants', $game);

        $participations = $game->participations()
            ->with(['user', 'card'])
            ->latest()
            ->paginate(20);

        return view('games.participants.index', [
            'game' => $game,
            'participations' => $participations,
        ]);
    }

    public function destroy(Game $game, GameParticipation $participation)
    {
        // BUG-001: Valida que a participação pertence ao jogo informado
        if ($participation->game_id !== $game->id) {
            abort(404, 'Participação não encontrada neste jogo.');
        }

        $this->authorize('manageParticipants', $game);

        $participation->update([
            'status' => 'removed',
            'removed_at' => now(),
            'removed_by' => Auth::id(),
            'removal_reason' => 'Removido pelo organizador',
        ]);

        if ($participation->card) {
            $participation->card->update(['status' => Card::STATUS_CANCELLED]);
        }

        return back()->with('success', 'Participação removida.');
    }

    public function participate(Request $request, Game $game)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        // BUG-005: Valida se o jogo já foi finalizado
        if ($game->status === Game::STATUS_FINISHED) {
            return back()->with('error', 'Este jogo já foi encerrado.');
        }

        if ($game->online_participation_type !== 'cadastro') {
            return back()->with('error', 'Este jogo não permite participação com cadastro.');
        }

        $user = Auth::user();

        $existing = $game->participations()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'removed')
            ->first();

        if ($existing) {
            return back()->with('error', 'Você já está participando deste bingo.');
        }

        $participation = $game->participations()->create([
            'user_id' => $user->id,
            'participant_name' => $request->name,
            'participant_email' => $user->email,
            'participation_token' => Str::random(64),
            'participation_type' => 'cadastro',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->generateCardForParticipation($game, $participation);

        return redirect()->route('games.show', $game)->with('success', 'Participação confirmada! Sua cartela foi gerada.');
    }

    public function showQuick(Game $game, string $token)
    {
        if ($game->online_participation_type !== 'rapido') {
            abort(404);
        }

        $sessionKey = 'quick_participation_'.$game->id.'_'.$token;
        $participationId = session($sessionKey);
        $participation = $participationId
            ? $game->participations()->find($participationId)
            : $game->participations()
                ->where('participation_token', $token)
                ->where('status', '!=', 'removed')
                ->first();

        if ($participation) {
            return view('games.participants.quick-show', [
                'game' => $game,
                'participation' => $participation,
            ]);
        }

        return view('games.participants.quick-form', [
            'game' => $game,
            'token' => $token,
        ]);
    }

    public function generateQuickCard(Request $request, Game $game, string $token)
    {
        // BUG-005: Valida se o jogo já foi finalizado
        if ($game->status === Game::STATUS_FINISHED) {
            return back()->with('error', 'Este jogo já foi encerrado.');
        }

        if ($game->online_participation_type !== 'rapido') {
            return back()->with('error', 'Este jogo não permite participação rápida.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        $sessionKey = 'quick_participation_'.$game->id.'_'.$token;
        $participationId = $request->session()->get($sessionKey);
        $participation = $participationId
            ? $game->participations()->find($participationId)
            : $game->participations()
                ->where('participation_token', $token)
                ->where('status', '!=', 'removed')
                ->first();

        if ($participation?->card_id) {
            return view('games.participants.quick-show', [
                'game' => $game,
                'participation' => $participation->fresh(),
            ]);
        }

        if ($participation) {
            $participation->update([
                'participant_name' => $request->name,
                'status' => 'active',
                'joined_at' => now(),
            ]);
        } else {
            do {
                $participationToken = Str::random(64);
            } while (GameParticipation::where('participation_token', $participationToken)->exists());

            $participation = $game->participations()->create([
                'participant_name' => $request->name,
                'participation_token' => $participationToken,
                'participation_type' => 'rapido',
                'status' => 'active',
                'joined_at' => now(),
            ]);
        }

        $this->generateCardForParticipation($game, $participation);
        $request->session()->put($sessionKey, $participation->id);

        return view('games.participants.quick-show', [
            'game' => $game,
            'participation' => $participation->fresh(),
        ]);
    }

    private function generateCardForParticipation(Game $game, GameParticipation $participation)
    {
        // BUG-002/007: Usa CardGenerator para criar cartela com grid válido e blocos
        $generator = app(\App\Services\CardGenerator::class);

        $card = DB::transaction(function () use ($game, $participation, $generator) {
            // Determina o batch atual
            $batch = ($game->cards()->max('batch') ?? 0) + 1;

            // Usa createCard do CardGenerator que cria grid correto, blocos e snapshot
            $card = $generator->createCard(
                game: $game,
                batch: $batch,
                nextId: null,
                blocksCount: 1
            );

            // Marca a cartela como em jogo
            $card->update(['status' => Card::STATUS_IN_PLAY]);

            $participation->update(['card_id' => $card->id]);

            return $card;
        });

        return $card;
    }
}
