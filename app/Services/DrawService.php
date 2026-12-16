<?php

namespace App\Services;

use App\Models\Draw;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Winner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DrawService
{
    public function __construct(
        protected GameStateService $state,
        protected WinnerService $winnerService,
    ) {}

    /**
     * @return array{draw: Draw, winners: Collection<int, Winner>}
     */
    public function registerManual(Game $game, int $number): array
    {
        return $this->register($game, $number, false);
    }

    /**
     * @return array{draw: Draw, winners: Collection<int, Winner>}
     */
    public function drawNext(Game $game): array
    {
        return $this->register($game, null, true);
    }

    /**
     * Desfaz a última pedra manual e invalida validações que deixaram
     * de cumprir a regra após a retirada da pedra.
     */
    public function undoLast(Game $game, string $reason): Draw
    {
        $last = DB::transaction(function () use ($game, $reason): Draw {
            $lockedGame = Game::query()->whereKey($game->id)->lockForUpdate()->firstOrFail();

            if ($lockedGame->isOnline()) {
                throw new DrawException(
                    'No modo online, as pedras são sorteadas automaticamente pelo servidor e não podem ser desfeitas para garantir a integridade do sorteio.',
                    'invalid_mode',
                );
            }

            if (! in_array($lockedGame->status, [Game::STATUS_IN_PROGRESS, Game::STATUS_PAUSED])) {
                throw new DrawException('Não é possível desfazer registros com a partida neste estado.');
            }

            $last = $lockedGame->draws()->reorder()->orderByDesc('sequence')->first();

            if (! $last) {
                throw new DrawException('Não há pedras registradas para desfazer.');
            }

            // MELHORIA-005: Usa soft delete em vez de force delete para preservar auditoria
            $last->delete();

            $lockedGame->recordEvent(GameEvent::TYPE_DRAW_REVERTED, [
                'number' => $last->number,
                'letter' => $last->letter,
                'sequence' => $last->sequence,
                'reason' => $reason,
            ]);

            $this->winnerService->reconcileAfterDrawChange(
                $lockedGame,
                "Pedra {$last->number} desfeita: {$reason}",
            );

            return $last;
        });

        Cache::forget("game.state.{$game->id}");

        return $last;
    }

    /**
     * @return array{draw: Draw, winners: Collection<int, Winner>}
     */
    private function register(Game $game, ?int $number, bool $automatic): array
    {
        $result = DB::transaction(function () use ($game, $number, $automatic): array {
            $lockedGame = Game::query()->whereKey($game->id)->lockForUpdate()->firstOrFail();

            if ($automatic !== $lockedGame->isOnline()) {
                throw new DrawException(
                    $automatic
                        ? 'Esta partida é presencial e utiliza o registro manual das pedras.'
                        : 'O bingo online utiliza somente o sorteio automático das pedras.',
                    'invalid_mode',
                );
            }

            if ($lockedGame->status !== Game::STATUS_IN_PROGRESS) {
                throw new DrawException('A partida precisa estar em andamento para registrar pedras.');
            }

            if ($automatic && $this->state->currentPrize($lockedGame) === null) {
                throw new DrawException('Não há um prêmio em disputa para continuar o sorteio.', 'no_prize');
            }

            if ($automatic) {
                $drawnNumbers = $lockedGame->draws()->pluck('number')->all();
                $remainingNumbers = array_values(array_diff(
                    range($lockedGame->number_min, $lockedGame->number_max),
                    $drawnNumbers,
                ));

                if ($remainingNumbers === []) {
                    throw new DrawException('Todas as pedras desta rodada já foram sorteadas.', 'no_numbers_left');
                }

                $number = $remainingNumbers[random_int(0, count($remainingNumbers) - 1)];
            }

            if ($number < $lockedGame->number_min || $number > $lockedGame->number_max) {
                throw new DrawException("Número fora do intervalo válido ({$lockedGame->number_min} a {$lockedGame->number_max}).");
            }

            // Verifica se o número já existe, incluindo soft deletes (desfeitos).
            // Se existir e estiver soft deleted, restaura em vez de criar novo,
            // evitando violação da constraint única (game_id, number).
            $existingDraw = $lockedGame->draws()->withTrashed()->where('number', $number)->first();

            $sequence = ((int) $lockedGame->draws()->max('sequence')) + 1;

            if ($existingDraw) {
                if ($existingDraw->trashed()) {
                    $existingDraw->restore();
                    $existingDraw->update([
                        'sequence' => $sequence,
                    ]);
                    $draw = $existingDraw;
                } else {
                    throw new DrawException("O número {$number} já foi sorteado nesta rodada.", 'duplicate');
                }
            } else {
                $draw = $lockedGame->draws()->create([
                    'number' => $number,
                    'letter' => $lockedGame->letterFor($number),
                    'sequence' => $sequence,
                ]);
            }

            $lockedGame->recordEvent(GameEvent::TYPE_DRAW_REGISTERED, [
                'number' => $number,
                'letter' => $draw->letter,
                'sequence' => $sequence,
            ]);

            // Encerra inscrições automaticamente quando o último prêmio começa.
            $lockedGame->closeRegistrationForLastPrize();

            return [
                'draw' => $draw,
                'winners' => $automatic
                    ? $this->winnerService->detectCurrentPrizeWinners($lockedGame)
                    : new Collection,
            ];
        });

        Cache::forget("game.state.{$game->id}");

        return $result;
    }
}
