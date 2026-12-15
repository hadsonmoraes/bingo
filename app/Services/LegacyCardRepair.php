<?php

namespace App\Services;

use App\Models\Card;
use App\Models\GameParticipation;
use Illuminate\Support\Facades\DB;

class LegacyCardRepair
{
    public function __construct(
        protected CardGenerator $generator,
    ) {}

    /**
     * @return array{cards_scanned: int, invalid_grids: int, missing_blocks: int, missing_snapshots: int, zero_codes: int}
     */
    public function audit(?int $gameId = null): array
    {
        $summary = [
            'cards_scanned' => 0,
            'invalid_grids' => 0,
            'missing_blocks' => 0,
            'missing_snapshots' => 0,
            'zero_codes' => 0,
        ];

        $this->cards($gameId)->chunkById(100, function ($cards) use (&$summary): void {
            foreach ($cards as $card) {
                $summary['cards_scanned']++;
                $summary['invalid_grids'] += (int) $this->hasInvalidGrid($card);
                $summary['missing_blocks'] += (int) $this->needsBlocks($card);
                $summary['missing_snapshots'] += (int) $this->needsSnapshot($card);
                $summary['zero_codes'] += (int) ($card->code === 'C-0000');
            }
        });

        return $summary;
    }

    /**
     * @return array{cards_scanned: int, invalid_grids: int, missing_blocks: int, missing_snapshots: int, zero_codes: int, reissued: int, repaired_in_place: int}
     */
    public function repair(?int $gameId = null): array
    {
        $summary = $this->audit($gameId) + ['reissued' => 0, 'repaired_in_place' => 0];
        $maximumId = (int) $this->cards($gameId)->max('id');

        $this->cards($gameId)
            ->where('id', '<=', $maximumId)
            ->chunkById(100, function ($cards) use (&$summary): void {
                foreach ($cards as $card) {
                    if ($this->hasInvalidGrid($card) || $card->code === 'C-0000') {
                        $this->reissue($card);
                        $summary['reissued']++;

                        continue;
                    }

                    $changed = false;
                    if ($this->needsSnapshot($card)) {
                        $card->update(['prize_snapshot' => $card->prizesForPrint()]);
                        $changed = true;
                    }

                    if ($this->needsBlocks($card)) {
                        $this->createMissingBlocks($card);
                        $changed = true;
                    }

                    $summary['repaired_in_place'] += (int) $changed;
                }
            });

        return $summary;
    }

    private function cards(?int $gameId)
    {
        return Card::query()
            ->with(['game.prizes', 'blocks'])
            ->when($gameId, fn ($query) => $query->where('game_id', $gameId))
            ->orderBy('id');
    }

    private function hasInvalidGrid(Card $card): bool
    {
        $grid = $card->grid;
        if (! is_array($grid) || count($grid) !== 5) {
            return true;
        }

        $numbers = [];
        foreach (range(0, 4) as $column) {
            $columnNumbers = [];
            foreach (range(0, 4) as $row) {
                if (! array_key_exists($row, $grid) || ! is_array($grid[$row]) || count($grid[$row]) !== 5) {
                    return true;
                }

                $value = $grid[$row][$column] ?? null;
                if ($card->game->card_format === '75' && $row === 2 && $column === 2) {
                    if ($value !== null) {
                        return true;
                    }

                    continue;
                }

                if (! is_int($value) && ! ctype_digit((string) $value)) {
                    return true;
                }

                $number = (int) $value;
                if ($card->game->card_format === '75') {
                    $minimum = $card->game->number_min + $column * 15;
                    if ($number < $minimum || $number > $minimum + 14) {
                        return true;
                    }
                } elseif ($number < $card->game->number_min || $number > $card->game->number_max) {
                    return true;
                }

                $columnNumbers[] = $number;
                $numbers[] = $number;
            }

            $expectedCount = $card->game->card_format === '75' && $column === 2 ? 4 : 5;
            if (count($columnNumbers) !== $expectedCount) {
                return true;
            }
        }

        return count($numbers) !== count(array_unique($numbers));
    }

    private function needsBlocks(Card $card): bool
    {
        return $card->game->prizes->isNotEmpty() && $card->blocks->isEmpty();
    }

    private function needsSnapshot(Card $card): bool
    {
        return empty($card->prize_snapshot) && $card->game->prizes->isNotEmpty();
    }

    private function createMissingBlocks(Card $card): void
    {
        foreach ($card->game->prizes as $index => $prize) {
            $block = $card->blocks()->create([
                'prize_id' => $prize->id,
                'prize_name' => $prize->name,
                'prize_rule_label' => $prize->ruleLabel(),
                'rule' => $prize->rule,
                'pattern' => $prize->pattern,
                'position' => $index + 1,
                'grid' => $card->grid,
                'status' => 'active',
            ]);
            $block->prizes()->sync([$prize->id]);
        }
    }

    private function reissue(Card $card): void
    {
        DB::transaction(function () use ($card): void {
            $accessToken = $card->access_token;
            $newCard = $this->generator->createCard(
                $card->game,
                batch: $card->batch,
                blocksCount: max(1, $card->blocks->count()),
            );

            $newCard->update([
                'buyer_name' => $card->buyer_name,
                'buyer_phone' => $card->buyer_phone,
                'status' => $card->status,
                'printed_at' => $card->printed_at,
            ]);

            if ($accessToken) {
                $card->update(['access_token' => null]);
                $newCard->update(['access_token' => $accessToken]);
            }

            GameParticipation::where('card_id', $card->id)->update(['card_id' => $newCard->id]);
            $card->update(['status' => Card::STATUS_CANCELLED]);
        });
    }
}
