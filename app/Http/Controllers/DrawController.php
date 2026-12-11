<?php

namespace App\Http\Controllers;

use App\Http\Requests\AutomaticDrawRequest;
use App\Http\Requests\RevertActionRequest;
use App\Http\Requests\StoreDrawRequest;
use App\Models\Game;
use App\Services\DrawException;
use App\Services\DrawService;
use App\Services\GameStateService;
use Illuminate\Http\Request;

class DrawController extends Controller
{
    public function __construct(
        protected GameStateService $state,
        protected DrawService $drawService,
    ) {}

    public function store(StoreDrawRequest $request, Game $game)
    {
        $this->authorize('operate', $game);

        try {
            $result = $this->drawService->registerManual($game, (int) $request->validated('number'));
        } catch (DrawException $e) {
            return $this->error($request, $game, $e->getMessage(), $e->errorCode);
        }

        return $this->drawResponse($request, $game, $result, false);
    }

    public function automatic(AutomaticDrawRequest $request, Game $game)
    {
        $this->authorize('operate', $game);

        try {
            $result = $this->drawService->drawNext($game);
        } catch (DrawException $e) {
            return $this->error($request, $game->refresh(), $e->getMessage(), $e->errorCode);
        }

        return $this->drawResponse($request, $game, $result, true);
    }

    private function drawResponse(Request $request, Game $game, array $result, bool $automatic)
    {
        $draw = $result['draw'];
        $message = $automatic ? "Pedra {$draw->number} sorteada." : "Pedra {$draw->number} registrada.";

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'type' => 'success',
                'winners' => $result['winners']->map(fn ($winner) => [
                    'winner_name' => $winner->winner_name,
                    'card_code' => $winner->card?->code,
                    'block' => $winner->block?->label(),
                    'prize_name' => $winner->prize?->name,
                    'validated_at' => $winner->validated_at?->format('d/m/Y H:i:s'),
                ])->values()->all(),
                'state' => $this->state->all($game->refresh()),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Desfaz o último registro de pedra, exigindo confirmação e
     * registrando a correção no histórico da partida.
     */
    public function undo(RevertActionRequest $request, Game $game)
    {
        $this->authorize('operate', $game);

        $validated = $request->validated();

        try {
            $last = $this->drawService->undoLast($game, $validated['reason']);
        } catch (DrawException $e) {
            return $this->error($request, $game->refresh(), $e->getMessage(), $e->errorCode);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Registro da pedra {$last->number} desfeito.",
                'type' => 'success',
                'state' => $this->state->all($game->refresh()),
            ]);
        }

        return back()->with('success', "Registro da pedra {$last->number} desfeito.");
    }

    private function error(Request $request, Game $game, string $message, string $code = 'error')
    {
        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'type' => 'error',
                'code' => $code,
                'state' => $this->state->all($game),
            ], 422);
        }

        return back()->with('error', $message);
    }
}
