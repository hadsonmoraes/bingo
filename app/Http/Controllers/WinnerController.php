<?php

namespace App\Http\Controllers;

use App\Http\Requests\RevertActionRequest;
use App\Http\Requests\ValidateWinnerRequest;
use App\Models\Card;
use App\Models\Game;
use App\Models\Prize;
use App\Models\Winner;
use App\Services\GameStateService;
use App\Services\WinnerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class WinnerController extends Controller
{
    public function __construct(
        protected GameStateService $state,
        protected WinnerService $winnerService,
    ) {}

    /**
     * Valida um ganhador usando exclusivamente os números registrados
     * na rodada atual e a regra configurada para o prêmio.
     */
    public function validate(ValidateWinnerRequest $request, Game $game)
    {
        $this->authorize('validate', $game);

        $validated = $request->validated();

        $card = $game->cards()->where('code', Card::normalizeCodeInput($validated['card_code']))->first();
        if (! $card) {
            return $this->error($request, $game, 'Cartela não encontrada nesta partida.');
        }

        $prize = Prize::where('game_id', $game->id)->findOrFail($validated['prize_id']);

        try {
            $result = $this->winnerService->validate($game, $card, $prize, $validated['winner_name'] ?? '');
        } catch (\DomainException $e) {
            return $this->error($request, $game, $e->getMessage());
        }

        $winner = $result['winner'];
        $block = $winner->block;

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $result['message'],
                'type' => 'success',
                'winner' => [
                    'name' => $winner->winner_name,
                    'card_code' => $card->code,
                    'block' => $block?->label(),
                    'prize' => $prize->name,
                    'rule_label' => $prize->ruleLabel(),
                    'validated_at' => $winner->validated_at->format('d/m/Y H:i:s'),
                ],
                'state' => $this->state->all($game->refresh()),
            ]);
        }

        Cache::forget("game.state.{$game->id}");

        return back()->with('success', $result['message']);
    }

    /**
     * Desfaz uma validação de ganhador — usado, por exemplo, quando a
     * cartela não foi vendida ou foi validada por engano. O prêmio
     * volta à disputa, a cartela e o bloco retornam ao jogo e a
     * correção fica registrada no histórico com motivo obrigatório.
     */
    public function undo(RevertActionRequest $request, Game $game, Winner $winner)
    {
        $this->authorize('undo', $winner);

        $validated = $request->validated();

        $this->winnerService->undo($game, $winner, $validated['reason']);

        Cache::forget("game.state.{$game->id}");

        $message = sprintf(
            'Validação desfeita: prêmio "%s" volta à disputa. Correção registrada no histórico.',
            $winner->prize?->name ?? 'prêmio',
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'type' => 'success',
                'state' => $this->state->all($game->refresh()),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Aceita o código puro (C-0001) ou a URL completa do QR Code
     * impresso na cartela (leitores enviam o endereço inteiro).
     */
    private function normalizeCardCode(string $input): string
    {
        return Card::normalizeCodeInput($input);
    }

    private function error(Request $request, Game $game, string $message)
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message, 'type' => 'error'], 422);
        }

        return back()->with('error', $message);
    }
}
