<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Game;
use App\Models\GameParticipation;
use App\Services\CardGenerator;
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

    /**
     * MELHORIA-002: Aprova uma participação pendente e gera a cartela.
     */
    public function approve(Game $game, GameParticipation $participation)
    {
        if ($participation->game_id !== $game->id) {
            abort(404, 'Participação não encontrada neste jogo.');
        }

        $this->authorize('manageParticipants', $game);

        if ($participation->status !== 'pending') {
            return back()->with('error', 'Esta participação não está pendente de aprovação.');
        }

        $participation->update(['status' => 'active']);
        $this->generateCardForParticipation($game, $participation);

        return back()->with('success', 'Participação aprovada! Cartela gerada para '.$participation->participant_name.'.');
    }

    /**
     * MELHORIA-002: Rejeita uma participação pendente.
     */
    public function reject(Game $game, GameParticipation $participation)
    {
        if ($participation->game_id !== $game->id) {
            abort(404, 'Participação não encontrada neste jogo.');
        }

        $this->authorize('manageParticipants', $game);

        if ($participation->status !== 'pending') {
            return back()->with('error', 'Esta participação não está pendente de aprovação.');
        }

        $participation->update([
            'status' => 'rejected',
            'removed_at' => now(),
            'removed_by' => Auth::id(),
            'removal_reason' => 'Rejeitado pelo organizador',
        ]);

        return back()->with('success', 'Participação rejeitada.');
    }

    /**
     * MELHORIA-003: Fecha as inscrições para o jogo.
     */
    public function closeRegistration(Game $game)
    {
        $this->authorize('manageParticipants', $game);

        $game->closeRegistration();

        return back()->with('success', 'Inscrições encerradas com sucesso.');
    }

    /**
     * MELHORIA-003: Reabre as inscrições para o jogo.
     */
    public function openRegistration(Game $game)
    {
        $this->authorize('manageParticipants', $game);

        $game->openRegistration();

        return back()->with('success', 'Inscrições reabertas com sucesso.');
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

        // MELHORIA-003: Valida se as inscrições estão abertas
        if (! $game->isRegistrationOpen()) {
            return back()->with('error', 'As inscrições para este jogo estão encerradas.');
        }

        // Jogos privados exigem token para participação pública autenticada
        if ($game->visibility === Game::VISIBILITY_PRIVATE && ! $game->allowsPublicAccess($request->query('token'))) {
            abort(404);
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

        // MELHORIA-002: Define status baseado na necessidade de aprovação
        $status = $game->requiresApproval() ? 'pending' : 'active';

        $participation = $game->participations()->create([
            'user_id' => $user->id,
            'participant_name' => $request->name,
            'participant_email' => $user->email,
            'participation_token' => Str::random(64),
            'participation_type' => 'cadastro',
            'status' => $status,
            'joined_at' => now(),
        ]);

        // MELHORIA-002: Só gera cartela se não precisar de aprovação
        if ($status === 'active') {
            $this->generateCardForParticipation($game, $participation);
            $message = 'Participação confirmada! Sua cartela foi gerada.';
        } else {
            $message = 'Participação registrada! Aguarde a aprovação do organizador para receber sua cartela.';
        }

        return redirect()->route('participant.show', $game)->with('success', $message);
    }

    public function showQuick(Game $game, string $token)
    {
        if ($game->online_participation_type !== 'rapido') {
            abort(404);
        }

        if ($game->visibility === Game::VISIBILITY_PRIVATE && ! hash_equals($game->public_token, $token)) {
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

        // MELHORIA-003: Valida se as inscrições estão abertas
        if (! $game->isRegistrationOpen()) {
            return back()->with('error', 'As inscrições para este jogo estão encerradas.');
        }

        if ($game->visibility === Game::VISIBILITY_PRIVATE && ! hash_equals($game->public_token, $token)) {
            abort(404);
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
                'joined_at' => now(),
            ]);
        } else {
            do {
                $participationToken = Str::random(64);
            } while (GameParticipation::where('participation_token', $participationToken)->exists());

            // MELHORIA-002: Define status baseado na necessidade de aprovação
            $status = $game->requiresApproval() ? 'pending' : 'active';

            $participation = $game->participations()->create([
                'participant_name' => $request->name,
                'participation_token' => $participationToken,
                'participation_type' => 'rapido',
                'status' => $status,
                'joined_at' => now(),
            ]);
        }

        // MELHORIA-002: Só gera cartela se não precisar de aprovação
        if ($participation->status === 'active') {
            $this->generateCardForParticipation($game, $participation);
        }

        $request->session()->put($sessionKey, $participation->id);

        return view('games.participants.quick-show', [
            'game' => $game,
            'participation' => $participation->fresh(),
        ]);
    }

    private function generateCardForParticipation(Game $game, GameParticipation $participation)
    {
        // BUG-002/007: Usa CardGenerator para criar cartela com grid válido e blocos
        $generator = app(CardGenerator::class);

        $card = DB::transaction(function () use ($game, $participation, $generator) {
            // Determina o batch atual
            $batch = ($game->cards()->max('batch') ?? 0) + 1;

            // Usa createCard do CardGenerator que cria grid correto, blocos e snapshot
            $card = $generator->createCard(
                game: $game,
                batch: $batch,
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
