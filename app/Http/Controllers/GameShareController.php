<?php

namespace App\Http\Controllers;

use App\Enums\GameRole;
use App\Http\Requests\GameShareRequest;
use App\Models\Game;
use App\Models\GameShare;
use App\Models\User;
use Illuminate\Http\Request;

class GameShareController extends Controller
{
    public function index(Game $game, Request $request)
    {
        $this->authorize('manageShares', $game);

        $user = $request->user();

        $shares = $game->shares()
            ->where('status', GameShare::STATUS_ACTIVE)
            ->with('user')
            ->latest('id')
            ->get();

        $users = User::where('id', '!=', $user->id)->get();

        return view('games.shares.index', [
            'game' => $game,
            'shares' => $shares,
            'users' => $users,
        ]);
    }

    public function store(GameShareRequest $request, Game $game)
    {
        $this->authorize('manageShares', $game);

        $validated = $request->validated();
        $userId = $validated['user_id'];
        $role = $validated['role'] ?? GameRole::VIEWER->value;

        // Não compartilhar com o próprio proprietário
        if ($userId == $request->user()->id) {
            return back()->withErrors(['user_id' => 'Não é possível compartilhar o jogo consigo mesmo.']);
        }

        // Verificar se já existe um convite ativo
        $existingShare = $game->shares()
            ->where('user_id', $userId)
            ->where('status', GameShare::STATUS_ACTIVE)
            ->first();

        if ($existingShare) {
            return back()->withErrors(['user_id' => 'Este usuário já tem acesso ativo a este jogo.']);
        }

        // Verificar convite pendente
        $pendingShare = $game->shares()
            ->where('user_id', $userId)
            ->where('status', GameShare::STATUS_PENDING)
            ->first();

        if ($pendingShare) {
            return back()->withErrors(['user_id' => 'Já existe um convite pendente para este usuário.']);
        }

        // Criar novo convite pendente
        $share = $game->shares()->create([
            'game_id' => $game->id,
            'user_id' => $userId,
            'role' => $role,
            'status' => GameShare::STATUS_PENDING,
            'granted_by' => $request->user()->id,
        ]);

        // TODO: Enviar e-mail de convite
        // Mail::to(User::find($userId)->email)->queue(new GameShareNotification($share));

        $invitedUser = User::find($userId);

        return back()->with('success', 'Convite enviado para '.$invitedUser->name.'. Aguarde a aceitação.');
    }

    public function update(GameShareRequest $request, Game $game, GameShare $share)
    {
        $this->authorize('manageShares', $game);

        $validated = $request->validated();

        // Impedir alteração da role se o usuário não tem permissão
        $currentRole = $share->role;
        $newRole = $validated['role'] ?? $currentRole;

        // Se está mudando de viewer para admin/operator, verifica se o usuário tem permissão
        if (in_array($newRole, [GameRole::ADMIN->value, GameRole::OPERATOR->value])
            && ! $request->user()->canManageShares()) {
            return back()->with('error', 'Você não tem permissão para alterar esta role.');
        }

        $share->update([
            'role' => $newRole,
        ]);

        return back()->with('success', 'Permissão alterada para '.$share->role->label().'.');
    }

    public function revoke(Request $request, Game $game, GameShare $share)
    {
        $this->authorize('manageShares', $game);

        // Não permitir revogar a si mesmo
        if ($share->user_id == $request->user()->id) {
            return back()->withErrors(['share' => 'Não é possível revogar seu próprio acesso.']);
        }

        // Marcar como revogado em vez de deletar (mantém histórico)
        $share->update([
            'status' => GameShare::STATUS_REVOKED,
            'revoked_by' => $request->user()->id,
            'revoked_at' => now(),
        ]);

        return back()->with('success', 'Acesso revogado para '.$share->user->name.'.');
    }

    public function accept(Request $request, Game $game, GameShare $share)
    {
        $this->authorize('accept', $share);

        $share->update([
            'status' => GameShare::STATUS_ACTIVE,
            'accepted_at' => now(),
        ]);

        return redirect()->route('games.show', $game)->with('success', 'Acesso ao jogo concedido com sucesso.');
    }
}
