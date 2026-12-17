<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardBlock;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Prize;
use App\Models\Winner;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de validação e reversão de ganhadores.
 * Encapsula regras de domínio para manter o controller fino.
 */
class WinnerService
{
    public function __construct(
        protected WinRuleValidator $validator,
        protected GameStateService $state,
    ) {}

    /**
     * Valida um ganhador para um prêmio em uma cartela.
     *
     * @return array{winner: Winner, message: string}
     */
    public function validate(Game $game, Card $card, Prize $prize, string $winnerName): array
    {
        $hadWinner = false;

        $winner = DB::transaction(function () use ($game, $card, $prize, $winnerName, &$hadWinner) {
            $lockedGame = Game::query()->whereKey($game->id)->lockForUpdate()->firstOrFail();
            $lockedCard = $lockedGame->cards()->whereKey($card->id)->lockForUpdate()->firstOrFail();
            $lockedPrize = $lockedGame->prizes()->whereKey($prize->id)->firstOrFail();

            if ($lockedCard->status === Card::STATUS_CANCELLED) {
                throw new \DomainException('Esta cartela está cancelada e não pode receber prêmios.');
            }

            // Verifica se a cartela é elegível para concorrer a este prêmio.
            // Uma cartela gerada durante um prêmio anterior não pode concorrer
            // a prêmios que já foram iniciados.
            if (! $lockedCard->isEligibleForPrize($lockedPrize)) {
                throw new \DomainException(
                    'Esta cartela não é elegível para este prêmio. Ela foi gerada após o início desta disputa.'
                );
            }

            $eligibleBlocks = $lockedCard->effectiveBlocks()
                ->filter(fn (CardBlock $block): bool => $block->competesForPrize($lockedPrize));

            if ($eligibleBlocks->isEmpty()) {
                throw new \DomainException(
                    'Este prêmio não possui bloco numérico nesta cartela. Gere um novo lote com os prêmios atualizados.'
                );
            }

            $duplicate = $lockedGame->winners()
                ->where('prize_id', $lockedPrize->id)
                ->where('card_id', $lockedCard->id)
                ->exists();

            if ($duplicate) {
                throw new \DomainException('Esta cartela já foi validada para este prêmio.');
            }

            $hadWinner = $lockedPrize->winner()->exists();
            $drawnNumbers = $lockedGame->draws()->pluck('number')->all();
            $block = $this->winningBlock($lockedCard, $lockedPrize, $drawnNumbers);

            if ($block === null) {
                throw new \DomainException(
                    'O bloco não cumpre a regra do prêmio com as pedras registradas até agora.'
                );
            }

            return $this->createWinner(
                $lockedGame,
                $lockedCard,
                $block,
                $lockedPrize,
                trim($winnerName) ?: ($lockedCard->buyer_name ?? ''),
            );
        });

        $winnerName = $winner->winner_name ?? '';
        $message = $this->formatWinnerMessage($hadWinner, $winnerName, $winner->card, $winner->block, $winner->prize);

        if (! $winner->card->buyer_name && ! $winner->card->buyer_phone) {
            $message .= ' — Atenção: cartela sem comprador cadastrado.';
        }

        Cache::forget("game.state.{$game->id}");

        return ['winner' => $winner, 'message' => $message];
    }

    /**
     * Registra todos os ganhadores simultâneos do prêmio em disputa.
     * O chamador do sorteio mantém a partida bloqueada na mesma transação.
     *
     * @return Collection<int, Winner>
     */
    public function detectCurrentPrizeWinners(Game $game): Collection
    {
        $winners = DB::transaction(function () use ($game): Collection {
            $lockedGame = Game::query()->whereKey($game->id)->lockForUpdate()->firstOrFail();
            $prize = $this->state->currentPrize($lockedGame);

            if ($prize === null) {
                return new Collection;
            }

            $drawnNumbers = $lockedGame->draws()->pluck('number')->all();
            $validatedCardIds = $lockedGame->winners()
                ->where('prize_id', $prize->id)
                ->pluck('card_id')
                ->all();
            $cards = $lockedGame->cards()
                ->with('blocks.prizes')
                ->whereIn('status', [Card::STATUS_IN_PLAY, Card::STATUS_WINNER])
                ->orderBy('id')
                ->get();

            $winners = [];
            foreach ($cards as $card) {
                if (in_array($card->id, $validatedCardIds, true)) {
                    continue;
                }

                // Regra de entrada tardia: cartelas geradas durante um prêmio
                // não podem vencer prêmios que já estavam em disputa quando
                // foram criadas — nem por validação manual nem automática.
                if (! $card->isEligibleForPrize($prize)) {
                    continue;
                }

                $block = $this->winningBlock($card, $prize, $drawnNumbers);
                if ($block !== null) {
                    $winners[] = $this->createWinner(
                        $lockedGame,
                        $card,
                        $block,
                        $prize,
                        $card->buyer_name ?? '',
                    );
                }
            }

            return new Collection($winners);
        });

        Cache::forget("game.state.{$game->id}");

        return $winners;
    }

    /**
     * @param  array<int, int>  $drawnNumbers
     */
    private function winningBlock(Card $card, Prize $prize, array $drawnNumbers): ?CardBlock
    {
        return $card->effectiveBlocks()->first(
            function (CardBlock $block) use ($card, $prize, $drawnNumbers): bool {
                if (! $block->competesForPrize($prize)) {
                    return false;
                }

                $block->setRelation('card', $card);
                $effectiveRule = $block->ruleForPrize($prize);

                return $this->validator->validate(
                    $block->grid,
                    $drawnNumbers,
                    $effectiveRule['rule'],
                    $effectiveRule['pattern'],
                );
            },
        );
    }

    private function createWinner(Game $game, Card $card, ?CardBlock $block, Prize $prize, string $winnerName): Winner
    {
        // MELHORIA-005: Se existe winner soft deleted para esta cartela/prêmio, restaura ao invés de criar novo
        $existingWinner = $game->winners()
            ->withTrashed()
            ->where('prize_id', $prize->id)
            ->where('card_id', $card->id)
            ->first();

        if ($existingWinner && $existingWinner->trashed()) {
            // Restaura o winner soft deleted
            $existingWinner->restore();
            $existingWinner->update([
                'card_block_id' => $block?->id,
                'winner_name' => $winnerName,
                'validated_at' => now(),
            ]);
            $winner = $existingWinner;
        } else {
            // Cria novo winner
            $winner = $game->winners()->create([
                'prize_id' => $prize->id,
                'card_id' => $card->id,
                'card_block_id' => $block?->id,
                'winner_name' => $winnerName,
                'validated_at' => now(),
            ]);
        }

        if ($block?->exists && $block->status !== CardBlock::STATUS_WINNER) {
            $block->update(['status' => CardBlock::STATUS_WINNER]);
        }
        $card->update(['status' => Card::STATUS_WINNER]);

        $game->recordEvent(GameEvent::TYPE_WINNER_VALIDATED, [
            'prize' => $prize->name,
            'card_code' => $card->code,
            'block' => $block?->label(),
            'winner_name' => $winner->winner_name,
        ]);

        $winner->setRelation('game', $game);
        $winner->setRelation('card', $card);
        $winner->setRelation('block', $block);
        $winner->setRelation('prize', $prize);

        return $winner;
    }

    /**
     * Desfaz uma validação de ganhador.
     */
    public function undo(Game $game, Winner $winner, string $reason): void
    {
        $card = $winner->card;
        $block = $winner->block;
        $prize = $winner->prize;

        DB::transaction(function () use ($game, $winner, $card, $block, $prize, $reason) {
            // MELHORIA-005: Usa soft delete em vez de force delete para preservar auditoria
            $winner->delete();

            if ($block && $block->status === CardBlock::STATUS_WINNER
                && ! $game->winners()->where('card_block_id', $block->id)->exists()) {
                $block->update(['status' => CardBlock::STATUS_ACTIVE]);
            }

            if ($card && $card->status === Card::STATUS_WINNER
                && ! $game->winners()->where('card_id', $card->id)->exists()) {
                $card->update([
                    'status' => $game->isPlaying()
                        ? Card::STATUS_IN_PLAY
                        : ($card->buyer_name || $card->buyer_phone ? Card::STATUS_SOLD : Card::STATUS_AVAILABLE),
                ]);
            }

            $game->recordEvent(GameEvent::TYPE_WINNER_REVERTED, [
                'prize' => $prize?->name,
                'card_code' => $card?->code,
                'block' => $block?->label(),
                'reason' => $reason,
            ]);

            $game->update(['current_prize_id' => $prize?->id]);
        });

        Cache::forget("game.state.{$game->id}");
    }

    /**
     * Remove validações que deixaram de ser matematicamente válidas após
     * uma correção da ordem de pedras da rodada.
     */
    public function reconcileAfterDrawChange(Game $game, string $reason): void
    {
        DB::transaction(function () use ($game, $reason) {
            $lockedGame = Game::query()->whereKey($game->id)->lockForUpdate()->firstOrFail();
            $drawnNumbers = $lockedGame->draws()->pluck('number')->all();
            $winners = $lockedGame->winners()
                ->with(['card', 'block', 'prize'])
                ->get();

            foreach ($winners as $winner) {
                $card = $winner->card;
                $block = $winner->block;
                $prize = $winner->prize;

                if ($card !== null && $block === null && $prize !== null) {
                    $block = $card->effectiveBlocks()->first(
                        fn (CardBlock $candidate): bool => $candidate->competesForPrize($prize),
                    );
                }

                $winningBlock = $card !== null && $prize !== null
                    ? $this->winningBlock($card, $prize, $drawnNumbers)
                    : null;
                $valid = $winningBlock !== null
                    && $block !== null
                    && $winningBlock->id === $block->id;

                if ($valid) {
                    continue;
                }

                // MELHORIA-005: Usa soft delete em vez de force delete para preservar auditoria
                $winner->delete();

                if ($block
                    && $block->status === CardBlock::STATUS_WINNER
                    && ! $lockedGame->winners()->where('card_block_id', $block->id)->exists()) {
                    $block->update(['status' => CardBlock::STATUS_ACTIVE]);
                }

                if ($card
                    && $card->status === Card::STATUS_WINNER
                    && ! $lockedGame->winners()->where('card_id', $card->id)->exists()) {
                    $card->update([
                        'status' => $lockedGame->isPlaying()
                            ? Card::STATUS_IN_PLAY
                            : ($card->buyer_name || $card->buyer_phone ? Card::STATUS_SOLD : Card::STATUS_AVAILABLE),
                    ]);
                }

                $lockedGame->recordEvent(GameEvent::TYPE_WINNER_REVERTED, [
                    'prize' => $prize?->name,
                    'card_code' => $card?->code,
                    'block' => $block?->label(),
                    'reason' => $reason,
                ]);

                if ($prize) {
                    $lockedGame->update(['current_prize_id' => $prize->id]);
                }
            }
        });

        Cache::forget("game.state.{$game->id}");
    }

    private function formatWinnerMessage(
        bool $hadWinner,
        string $winnerName,
        Card $card,
        ?CardBlock $block,
        Prize $prize
    ): string {
        return sprintf(
            '%s! %s — cartela %s%s — prêmio "%s" (%s) — %s',
            $hadWinner ? 'EMPATE REGISTRADO' : 'TEMOS UM GANHADOR',
            $winnerName ?: 'Ganhador',
            $card->code,
            $block ? '/'.$block->label() : '',
            $prize->name,
            $prize->ruleLabel(),
            now()->format('d/m/Y H:i'),
        );
    }
}
