<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Card extends Model
{
    use SoftDeletes;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_SOLD = 'sold';

    public const STATUS_IN_PLAY = 'in_play';

    public const STATUS_WINNER = 'winner';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_AVAILABLE => 'Disponível',
        self::STATUS_SOLD => 'Vendida',
        self::STATUS_IN_PLAY => 'Em jogo',
        self::STATUS_WINNER => 'Vencedora',
        self::STATUS_CANCELLED => 'Cancelada',
    ];

    protected $fillable = [
        'game_id',
        'code',
        'grid',
        'status',
        'buyer_name',
        'buyer_phone',
        'batch',
        'printed_at',
        'prize_snapshot',
        'access_token',
        'eligible_from_prize_id',
    ];

    protected function casts(): array
    {
        return [
            'grid' => 'array',
            'prize_snapshot' => 'array',
            'printed_at' => 'datetime',
            'batch' => 'integer',
        ];
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /**
     * Normaliza a entrada usada para localizar uma cartela: aceita o
     * código puro (C-0001), o conteúdo do código de barras do canhoto
     * ou a URL completa do QR Code impresso.
     */
    public static function normalizeCodeInput(string $input): string
    {
        $code = trim($input);

        if (str_contains($code, '/')) {
            $path = parse_url($code, PHP_URL_PATH) ?: $code;
            $code = substr($path, (int) strrpos($path, '/') + 1);
        }

        return strtoupper(rawurldecode(trim($code)));
    }

    /**
     * Prêmios exibidos na cartela impressa: usa o snapshot capturado na
     * emissão, garantindo que cartelas já emitidas nunca mudem em silêncio.
     */
    public function prizesForPrint(): array
    {
        if (! empty($this->prize_snapshot)) {
            return $this->prize_snapshot;
        }

        return $this->game->prizes()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Prize $prize) => $prize->snapshot())
            ->all();
    }

    /**
     * Verifica se o snapshot de prêmios da cartela difere dos prêmios atuais do evento.
     * Útil para alertar o operador que a cartela impressa tem prêmios desatualizados.
     */
    public function hasOutdatedPrizeSnapshot(): bool
    {
        if (empty($this->prize_snapshot) || ! $this->printed_at) {
            return false;
        }

        $currentPrizes = $this->game->prizes()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Prize $prize) => $prize->snapshot())
            ->all();

        return $this->prize_snapshot !== $currentPrizes;
    }

    /**
     * Gera um token de acesso único para a cartela (usado no QR Code público).
     */
    public function generateAccessToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->update(['access_token' => $token]);

        return $token;
    }

    /**
     * Obtém ou gera o token de acesso da cartela.
     */
    public function getAccessToken(): string
    {
        return $this->access_token ?? $this->generateAccessToken();
    }

    public static function generateUniqueCode(Game $game): string
    {
        $maxAttempts = 10;
        for ($i = 0; $i < $maxAttempts; $i++) {
            $batch = (int) $game->cards()->max('batch') + 1;
            $sequence = $game->cards()->where('batch', $batch)->count() + 1;
            $code = sprintf('C-%04d', $sequence);

            if (! $game->cards()->where('code', $code)->exists()) {
                return $code;
            }
        }

        return 'C-'.Str::random(6);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * Prêmio a partir do qual esta cartela é elegível para concorrer.
     * Null significa que é elegível a partir do primeiro prêmio.
     */
    public function eligibleFromPrize(): ?BelongsTo
    {
        return $this->belongsTo(Prize::class, 'eligible_from_prize_id');
    }

    /**
     * Verifica se esta cartela é elegível para concorrer ao prêmio informado.
     * Uma cartela é elegível se o prêmio informado for igual ou posterior ao
     * prêmio a partir do qual ela foi gerada.
     */
    public function isEligibleForPrize(Prize $prize): bool
    {
        // Se não há prêmio de referência, é elegível a partir do primeiro prêmio
        if ($this->eligible_from_prize_id === null) {
            return true;
        }

        // Compara as posições na sequência de disputa do evento (respeita
        // prize_order_direction), e não na ordem de sort_order — caso
        // contrário a regra de entrada tardia quebra nos jogos "desc".
        $sequence = $this->game->disputeSequence();

        $eligiblePosition = null;
        $targetPosition = null;

        foreach ($sequence as $index => $p) {
            if ($p->id === $this->eligible_from_prize_id) {
                $eligiblePosition = $index;
            }
            if ($p->id === $prize->id) {
                $targetPosition = $index;
            }
        }

        // Se não encontrou algum dos prêmios na sequência, não é elegível
        if ($eligiblePosition === null || $targetPosition === null) {
            return false;
        }

        // É elegível se o prêmio alvo for igual ou posterior na sequência de disputa
        return $targetPosition >= $eligiblePosition;
    }

    /**
     * Retorna a posição (base 0) do prêmio a partir do qual esta cartela é elegível.
     * Retorna 0 se é elegível a partir do primeiro prêmio.
     * Retorna null se não há prêmio de referência definido.
     */
    public function getEligiblePrizePosition(): ?int
    {
        if ($this->eligible_from_prize_id === null) {
            return 0;
        }

        $sequence = $this->game->disputeSequence();

        foreach ($sequence as $index => $prize) {
            if ($prize->id === $this->eligible_from_prize_id) {
                return $index;
            }
        }

        return null;
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(CardBlock::class)->orderBy('position');
    }

    public function winners(): HasMany
    {
        return $this->hasMany(Winner::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(CardMark::class);
    }

    /**
     * Blocos numéricos da cartela, dedicados ou compartilhados pelos
     * prêmios do evento. Cartelas legadas usam a grade original como
     * bloco único, preservando os números já emitidos.
     *
     * @return Collection<int, CardBlock>
     */
    public function effectiveBlocks(): Collection
    {
        // Usa a relação carregada (eager load) quando disponível — a
        // relação já vem ordenada por position.
        $blocks = $this->blocks;

        if ($blocks->isNotEmpty()) {
            return $blocks;
        }

        // Cartela legada sem blocos: a grade original vira o bloco 1,
        // associado ao primeiro prêmio do evento (quando existir).
        $prize = $this->game->prizes()->orderBy('sort_order')->orderBy('id')->first();

        $block = new CardBlock([
            'card_id' => $this->id,
            'prize_id' => $prize?->id,
            'prize_name' => $prize?->name ?? 'Bingo',
            'prize_rule_label' => $prize?->ruleLabel() ?? '',
            'rule' => $prize?->rule ?? '',
            'pattern' => $prize?->pattern,
            'position' => 1,
            'grid' => $this->grid,
            'status' => CardBlock::STATUS_ACTIVE,
        ]);
        $block->setRelation('card', $this);

        return new Collection([$block]);
    }
}
