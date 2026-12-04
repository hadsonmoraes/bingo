<?php

namespace App\Http\Controllers;

use App\Http\Requests\AutomaticDrawRequest;
use App\Http\Requests\RevertActionRequest;
use App\Http\Requests\StoreDrawRequest;
use App\Models\Game;
use App\Models\GameEvent;
use App\Services\DrawException;
use App\Services\DrawService;
use App\Services\GameStateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DrawController extends Controller
{
    public function __construct(
        protected GameStateService $state,
        protected DrawService $drawService,
    ) {}

    public function store(StoreDrawRequest $request, Game $game)
    {
        try {
            $result = $this->drawService->registerManual($game, (int) $request->validated('number'));
        } catch (DrawException $e) {
            return $this->error($request, $game, $e->getMessage(), $e->errorCode);
        }

        return $this->drawResponse($request, $game, $result, false);
    }

    public function automatic(AutomaticDrawRequest $request, Game $game)
    {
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
        if ($game->isOnline()) {
            return $this->error($request, $game,
                'No modo online, as pedras são sorteadas automaticamente pelo servidor e não podem ser desfeitas para garantir a integridade do sorteio. '.
                'Se houve um erro, pause a partida e, se necessário, reinicie-a criando uma nova rodada.',
                'invalid_mode'
            );
        }

        if (! in_array($game->status, [Game::STATUS_IN_PROGRESS, Game::STATUS_PAUSED])) {
            return $this->error($request, $game, 'Não é possível desfazer registros com a partida neste estado.');
        }

        $validated = $request->validated();

        // reorder() remove o orderBy embutido na relação Game::draws()
        // (sequence ASC) — sem ele, first() devolveria a pedra mais antiga.
        $last = $game->draws()->reorder()->orderByDesc('sequence')->first();

        if (! $last) {
            return $this->error($request, $game, 'Não há pedras registradas para desfazer.');
        }

        DB::transaction(function () use ($game, $last, $validated) {
            $last->delete();

            $game->events()->create([
                'type' => GameEvent::TYPE_DRAW_REVERTED,
                'data' => [
                    'number' => $last->number,
                    'letter' => $last->letter,
                    'sequence' => $last->sequence,
                    'reason' => $validated['reason'],
                ],
            ]);
        });

        Cache::forget("game.state.{$game->id}");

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
