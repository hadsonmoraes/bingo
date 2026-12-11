<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class CardBlock extends Model
{
    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_WINNER = 'winner';

    protected $fillable = [
        'card_id',
        'prize_id',
        'prize_name',
        'prize_rule_label',
        'rule',
        'pattern',
        'position',
        'grid',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'grid' => 'array',
            'pattern' => 'array',
            'position' => 'integer',
        ];
    }

    /**
     * Identificador público do bloco: código da cartela + posição.
     * Ex.: C-0001/B2 (segundo bloco da cartela C-0001).
     */
    public function label(): string
    {
        return 'B'.$this->position;
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function prize(): BelongsTo
    {
        return $this->belongsTo(Prize::class);
    }

    public function prizes(): BelongsToMany
    {
        return $this->belongsToMany(Prize::class)->withTimestamps();
    }

    public function competesForPrize(Prize $prize): bool
    {
        if ($this->prize_id === $prize->id) {
            return true;
        }

        $isShared = $this->relationLoaded('prizes')
            ? $this->prizes->contains($prize->id)
            : $this->prizes()->where('prizes.id', $prize->id)->exists();

        if ($isShared) {
            return true;
        }

        $card = $this->relationLoaded('card') ? $this->card : $this->card()->first();

        return $card !== null && $card->blocks()->count() <= 1;
    }

    public function sharesPrizes(): bool
    {
        $sharedCount = $this->relationLoaded('prizes')
            ? $this->prizes->count()
            : $this->prizes()->count();

        if ($sharedCount > 1) {
            return true;
        }

        $card = $this->relationLoaded('card') ? $this->card : $this->card()->first();

        return $card !== null
            && $card->blocks()->count() <= 1
            && $card->game->prizes()->count() > 1;
    }

    public function displayPrizeName(): string
    {
        return $this->sharesPrizes() ? 'Todos os prêmios' : $this->prize_name;
    }

    public function displayRuleLabel(): string
    {
        return $this->sharesPrizes() ? 'Regras por prêmio' : $this->prize_rule_label;
    }

    /**
     * @return array{rule: string, pattern: ?array}
     */
    public function ruleForPrize(Prize $prize): array
    {
        $card = $this->relationLoaded('card') ? $this->card : $this->card()->first();

        if ($card !== null) {
            foreach ($card->prize_snapshot ?? [] as $snapshot) {
                $matchesId = isset($snapshot['id']) && (int) $snapshot['id'] === $prize->id;
                $matchesName = ! isset($snapshot['id']) && ($snapshot['name'] ?? null) === $prize->name;

                if ($matchesId || $matchesName) {
                    if (isset($snapshot['rule'])) {
                        return [
                            'rule' => (string) $snapshot['rule'],
                            'pattern' => $snapshot['pattern'] ?? null,
                        ];
                    }
                }
            }
        }

        if ($this->prize_id === $prize->id && $this->rule !== '') {
            return [
                'rule' => $this->rule,
                'pattern' => $this->pattern,
            ];
        }

        return [
            'rule' => $prize->rule,
            'pattern' => $prize->pattern,
        ];
    }

    public function winner(): HasOne
    {
        return $this->hasOne(Winner::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(CardMark::class);
    }

    /**
     * Números marcados digitalmente neste bloco.
     *
     * @return array<int, int>
     */
    public function markedNumbers(): array
    {
        return $this->marks()->pluck('number')->all();
    }

    /**
     * Marca ou desmarca um número digitalmente.
     * Retorna true se o número agora está marcado.
     */
    public function toggleMark(int $number): bool
    {
        // Verifica se o número pertence à grade do bloco
        $gridNumbers = [];
        foreach ($this->grid as $row) {
            foreach ($row as $cell) {
                if ($cell !== null) {
                    $gridNumbers[] = (int) $cell;
                }
            }
        }

        if (! in_array($number, $gridNumbers, true)) {
            return false;
        }

        $mark = $this->marks()->where('number', $number)->first();

        if ($mark) {
            $mark->delete();

            return false;
        }

        $this->marks()->create([
            'card_id' => $this->card_id,
            'number' => $number,
        ]);

        return true;
    }
}
