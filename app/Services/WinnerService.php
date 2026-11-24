<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardBlock;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\Prize;
use App\Models\Winner;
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
    ) {}

    /**
     * Valida um ganhador para um prêmio em uma cartela.
     *
     * @return array{winner: Winner, message: string}
     */
    public function validate(Game $game, Card $card, Prize $prize, string $winnerName): array
    {
        if ($card->status === Card::STATUS_CANCELLED) {
            throw new \DomainException('Esta cartela está cancelada e não pode receber prêmios.');
        }

        $block = $card->blocks()->where('prize_id', $prize->id)->first();

        $blocks = $card->effectiveBlocks();
        if ($block === null && $blocks->count() > 1) {
            throw new \DomainException(
                'Este prêmio não possui bloco numérico nesta cartela. Gere um novo lote com os prêmios atualizados.'
            );
        }

        $duplicate = $game->winners()
            ->where('prize_id', $prize->id)
            ->where('card_id', $card->id)
            ->when($block?->id, fn ($query) => $query->where('card_block_id', $block?->id), fn ($query) => $query->whereNull('card_block_id'))
            ->exists();

        if ($duplicate) {
            throw new \DomainException('Esta cartela já foi validada para este prêmio.');
        }

        $hadWinner = $prize->winner()->exists();

        $grid = $block?->grid ?? $card->grid;
        $drawnNumbers = $game->draws()->pluck('number')->all();

        if (! $this->validator->validate($grid, $drawnNumbers, $prize->rule, $prize->pattern)) {
            throw new \DomainException(
                'O bloco não cumpre a regra do prêmio com as pedras registradas até agora.'
            );
        }

        $winnerName = trim($winnerName) ?: $card->buyer_name ?? '';

        $winner = DB::transaction(function () use ($game, $card, $block, $prize, $winnerName) {
            $winner = $game->winners()->create([
                'prize_id' => $prize->id,
                'card_id' => $card->id,
                'card_block_id' => $block?->id,
                'winner_name' => $winnerName,
                'validated_at' => now(),
            ]);

            if ($block && $block->status !== CardBlock::STATUS_WINNER) {
                $block->update(['status' => CardBlock::STATUS_WINNER]);
            }
            $card->update(['status' => Card::STATUS_WINNER]);

            $game->events()->create([
                'type' => GameEvent::TYPE_WINNER_VALIDATED,
                'data' => [
                    'prize' => $prize->name,
                    'card_code' => $card->code,
                    'block' => $block?->label(),
                    'winner_name' => $winner->winner_name,
                ],
            ]);

            return $winner;
        });

        $message = $this->formatWinnerMessage($hadWinner, $winnerName, $card, $block, $prize);

        if (! $card->buyer_name && ! $card->buyer_phone) {
            $message .= ' — Atenção: cartela sem comprador cadastrado.';
        }

        Cache::forget("game.state.{$game->id}");

        return ['winner' => $winner, 'message' => $message];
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
            $winner->delete();

            if ($block && $block->status === CardBlock::STATUS_WINNER) {
                $block->update(['status' => CardBlock::STATUS_ACTIVE]);
            }

            if ($card && $card->status === Card::STATUS_WINNER) {
                $card->update([
                    'status' => $game->isPlaying()
                        ? Card::STATUS_IN_PLAY
                        : ($card->buyer_name || $card->buyer_phone ? Card::STATUS_SOLD : Card::STATUS_AVAILABLE),
                ]);
            }

            $game->events()->create([
                'type' => GameEvent::TYPE_WINNER_REVERTED,
                'data' => [
                    'prize' => $prize?->name,
                    'card_code' => $card?->code,
                    'block' => $block?->label(),
                    'reason' => $reason,
                ],
            ]);

            $game->update(['current_prize_id' => $prize?->id]);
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
