<?php

namespace App\Models;

use App\Enums\GameRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Game extends Model
{
    use SoftDeletes;

    public const STATUS_SETUP = 'setup';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_FINISHED = 'finished';

    public const MODE_IN_PERSON = 'in_person';

    public const MODE_ONLINE = 'online';

    public const MODES = [
        self::MODE_IN_PERSON => 'Bingo Presencial',
        self::MODE_ONLINE => 'Bingo Online',
    ];

    // BUG-008: Visibilidade do jogo
    public const VISIBILITY_PRIVATE = 'private';

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_APPROVAL = 'approval';

    public const VISIBILITIES = [
        self::VISIBILITY_PRIVATE => 'Privado (apenas link direto)',
        self::VISIBILITY_PUBLIC => 'Público (listado na vitrine)',
        self::VISIBILITY_APPROVAL => 'Público com aprovação',
    ];

    public const LETTERS = ['B', 'I', 'N', 'G', 'O'];

    /** Código impresso no canhoto destacável das cartelas. */
    public const STUB_CODE_TYPES = [
        'barcode' => 'Código de barras',
        'qrcode' => 'QR Code',
        'none' => 'Somente o número da cartela',
    ];

    protected $attributes = [
        'mode' => self::MODE_IN_PERSON,
        'visibility' => self::VISIBILITY_PUBLIC,
        'requires_approval' => false,
        'registration_closed' => false,
    ];

    public const PRIZE_ORDER_DIRECTIONS = [
        'asc' => 'Menor para maior (prêmios menores primeiro)',
        'desc' => 'Maior para menor (prêmio principal primeiro)',
    ];

    protected $fillable = [
        'name',
        'mode',
        'number_min',
        'number_max',
        'use_letters',
        'letters_word',
        'card_format',
        'status',
        'started_at',
        'finished_at',
        'organization_name',
        'logo_path',
        'event_date',
        'card_price',
        'theme_color',
        'stub_code_type',
        'na_boa_threshold',
        'prize_order_direction',
        'current_prize_id',
        'check_global_card_uniqueness',
        'owner_id',
        'online_participation_type',
        'visibility', // BUG-008: Visibilidade do jogo
        'requires_approval', // MELHORIA-002: Aprovação manual opcional
        'registration_closed', // MELHORIA-003: Fechamento independente
        'registration_closed_at', // MELHORIA-003: Data de fechamento
    ];

    protected function casts(): array
    {
        return [
            'number_min' => 'integer',
            'number_max' => 'integer',
            'use_letters' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'event_date' => 'date',
            'card_price' => 'decimal:2',
            'na_boa_threshold' => 'integer',
            'current_prize_id' => 'integer',
            'check_global_card_uniqueness' => 'boolean',
            'requires_approval' => 'boolean', // MELHORIA-002
            'registration_closed' => 'boolean', // MELHORIA-003
            'registration_closed_at' => 'datetime', // MELHORIA-003
        ];
    }

    public function prizeOrderDirection(): string
    {
        return array_key_exists($this->prize_order_direction, self::PRIZE_ORDER_DIRECTIONS)
            ? $this->prize_order_direction
            : 'desc';
    }

    public const THEME_COLORS = [
        'amber' => 'Âmbar',
        'emerald' => 'Verde',
        'sky' => 'Azul',
        'rose' => 'Rosa',
        'violet' => 'Violeta',
        'slate' => 'Grafite',
    ];

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    protected static function booted(): void
    {
        static::creating(function (Game $game): void {
            $game->owner_id ??= auth()->id();
            $game->public_token ??= Str::random(48);
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(GameShare::class);
    }

    public function activeShares(): HasMany
    {
        return $this->shares()->where('status', GameShare::STATUS_ACTIVE);
    }

    public function shareFor(User $user): ?GameShare
    {
        return $this->activeShares()->where('user_id', $user->id)->first();
    }

    public function participations(): HasMany
    {
        return $this->hasMany(GameParticipation::class);
    }

    /**
     * Prêmios na ordem de disputa do evento, respeitando a configuração
     * prize_order_direction (asc = sort_order menor primeiro;
     * desc = sort_order maior primeiro). Fonte única da sequência usada
     * pela elegibilidade de cartelas e pelo encerramento automático de
     * inscrições.
     *
     * @return Collection<int, Prize>
     */
    public function disputeSequence(): Collection
    {
        $order = $this->prizeOrderDirection() === 'asc' ? 'asc' : 'desc';

        return $this->prizes()->reorder()
            ->orderBy('sort_order', $order)
            ->orderBy('id', $order)
            ->get();
    }

    public function scopeAccessibleTo(Builder $query, User $user): void
    {
        $query->where(function (Builder $accessible) use ($user): void {
            $accessible->where('owner_id', $user->id)
                ->orWhereHas('activeShares', fn (Builder $shares) => $shares->where('user_id', $user->id));
        });
    }

    public function draws(): HasMany
    {
        return $this->hasMany(Draw::class)->orderBy('sequence');
    }

    public function prizes(): HasMany
    {
        return $this->hasMany(Prize::class)->orderBy('sort_order');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(GameEvent::class)->latest('id');
    }

    public function winners(): HasMany
    {
        return $this->hasMany(Winner::class)->oldest('id');
    }

    public function cardTemplates(): HasMany
    {
        return $this->hasMany(CardTemplate::class)->latest('updated_at');
    }

    public function pdfExports(): HasMany
    {
        return $this->hasMany(PdfExport::class)->latest('id');
    }

    public function recordEvent(string $type, array $data = []): GameEvent
    {
        return $this->events()->create([
            'type' => $type,
            'data' => $data,
            'user_id' => auth()->id(),
        ]);
    }

    public function totalNumbers(): int
    {
        return $this->number_max - $this->number_min + 1;
    }

    /**
     * Tipo de código impresso no canhoto, normalizado (padrão: barcode).
     */
    public function stubCodeType(): string
    {
        return array_key_exists($this->stub_code_type, self::STUB_CODE_TYPES)
            ? $this->stub_code_type
            : 'barcode';
    }

    /**
     * MELHORIA-003: Verifica se as inscrições estão abertas.
     * Considera o status do jogo e o fechamento manual de inscrições.
     */
    public function isRegistrationOpen(): bool
    {
        if ($this->registration_closed) {
            return false;
        }

        // Se o jogo já foi finalizado, inscrições estão fechadas
        if ($this->status === self::STATUS_FINISHED) {
            return false;
        }

        return true;
    }

    /**
     * MELHORIA-002: Verifica se a participação requer aprovação.
     */
    public function requiresApproval(): bool
    {
        return $this->requires_approval || $this->visibility === self::VISIBILITY_APPROVAL;
    }

    public function isPubliclyListed(): bool
    {
        return in_array($this->visibility, [self::VISIBILITY_PUBLIC, self::VISIBILITY_APPROVAL], true);
    }

    public function allowsPublicAccess(?string $token = null, ?string $cardAccessToken = null): bool
    {
        if ($this->visibility !== self::VISIBILITY_PRIVATE) {
            return true;
        }

        if (auth()->check() && $this->canUserAccess(auth()->user())) {
            return true;
        }

        if ($token !== null && $this->public_token && hash_equals($this->public_token, $token)) {
            return true;
        }

        return $cardAccessToken !== null
            && $this->cards()->where('access_token', $cardAccessToken)->exists();
    }

    public function screenUrl(): string
    {
        return route('games.screen', [
            'game' => $this,
            ...($this->visibility === self::VISIBILITY_PRIVATE ? ['token' => $this->public_token] : []),
        ]);
    }

    public function cardPublicUrl(Card $card): string
    {
        if ($this->visibility === self::VISIBILITY_PRIVATE) {
            return route('games.cards.public', [$this, $card->getAccessToken()]);
        }

        return route('games.cards.public', [$this, $card->code]);
    }

    /**
     * MELHORIA-003: Fecha as inscrições manualmente.
     */
    public function closeRegistration(): void
    {
        $this->update([
            'registration_closed' => true,
            'registration_closed_at' => now(),
        ]);
    }

    /**
     * Verifica se o prêmio informado é o último prêmio da sequência de disputa.
     */
    public function isLastPrize(Prize $prize): bool
    {
        $sequence = $this->prizes()->orderBy('sort_order')->orderBy('id')->get();

        return $sequence->last()?->id === $prize->id;
    }

    /**
     * Verifica se as inscrições devem ser encerradas automaticamente porque
     * o último prêmio já foi iniciado.
     */
    public function isRegistrationClosedByLastPrize(): bool
    {
        return $this->registration_closed && $this->registration_closed_at !== null;
    }

    /**
     * Encerra as inscrições automaticamente quando o último prêmio começa.
     * Retorna true se as inscrições foram encerradas por esta ação.
     */
    public function closeRegistrationForLastPrize(): bool
    {
        $sequence = $this->disputeSequence();

        if ($sequence->isEmpty()) {
            return false;
        }

        $lastPrize = $sequence->last();
        $currentPrizeId = $this->current_prize_id;

        // Se já está fechado, não faz nada
        if ($this->registration_closed) {
            return false;
        }

        // Se não há prêmio atual definido (jogo acabou de iniciar) e há apenas um prêmio,
        // fecha as inscrições porque o único prêmio já está em disputa
        if ($currentPrizeId === null && $sequence->count() === 1) {
            $this->closeRegistration();

            return true;
        }

        // Se o ponteiro está no último prêmio da sequência de disputa,
        // fecha as inscrições
        if ($currentPrizeId === $lastPrize->id) {
            $this->closeRegistration();

            return true;
        }

        // Sem ponteiro definido, o prêmio em disputa é o primeiro sem ganhador
        // na sequência (sorteio automático). Se apenas o último prêmio da
        // sequência de disputa ainda está sem ganhador, o sorteio já chegou
        // ao fim e as inscrições devem ser encerradas.
        if ($currentPrizeId === null) {
            $wonPrizeIds = $this->winners()->pluck('prize_id')->all();

            if ($wonPrizeIds !== []) {
                $remaining = $sequence->filter(
                    fn (Prize $prize) => ! in_array($prize->id, $wonPrizeIds, true)
                );

                if ($remaining->count() === 1 && $remaining->first()->id === $lastPrize->id) {
                    $this->closeRegistration();

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Retorna a posição (base 0) do prêmio atual na sequência de disputa.
     * Retorna null se não há prêmio atual definido.
     */
    public function getCurrentPrizePosition(): ?int
    {
        if ($this->current_prize_id === null) {
            return null;
        }

        $sequence = $this->disputeSequence();

        foreach ($sequence as $index => $prize) {
            if ($prize->id === $this->current_prize_id) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Retorna o prêmio a partir do qual novas cartelas serão elegíveis.
     * Se não há prêmio atual (jogo ainda não começou), retorna null (elegível a partir do primeiro).
     * Se há prêmio atual, retorna o próximo prêmio na sequência.
     */
    public function getNextEligiblePrize(): ?Prize
    {
        $currentPosition = $this->getCurrentPrizePosition();

        if ($currentPosition === null) {
            return null;
        }

        $sequence = $this->disputeSequence();
        $nextIndex = $currentPosition + 1;

        if ($nextIndex >= $sequence->count()) {
            return null; // Último prêmio já começou, não há próximo
        }

        return $sequence->get($nextIndex);
    }

    /**
     * MELHORIA-003: Reabre as inscrições manualmente.
     */
    public function openRegistration(): void
    {
        $this->update([
            'registration_closed' => false,
            'registration_closed_at' => null,
        ]);
    }

    /**
     * Palavra exibida no lugar de "BINGO" (painel de números e
     * cabeçalho das grades das cartelas). Padrão: BINGO.
     */
    public function lettersWord(): string
    {
        return mb_strtoupper($this->letters_word ?: implode('', self::LETTERS));
    }

    /**
     * Letras do cabeçalho das grades — uma por faixa de números.
     */
    public function letters(): array
    {
        if (! $this->use_letters) {
            return [];
        }

        return mb_str_split($this->lettersWord());
    }

    public function letterFor(int $number): ?string
    {
        $letters = $this->letters();
        if ($letters === []) {
            return null;
        }

        $perLetter = max(1, intdiv($this->totalNumbers(), count($letters)));
        $index = min(count($letters) - 1, intdiv(max(0, $number - $this->number_min), $perLetter));

        return $letters[$index];
    }

    public function isPlaying(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isOnline(): bool
    {
        return $this->mode === self::MODE_ONLINE;
    }

    public function modeLabel(): string
    {
        return self::MODES[$this->mode] ?? self::MODES[self::MODE_IN_PERSON];
    }

    public function isOwner(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    public function roleFor(User $user): ?GameRole
    {
        if ($this->isOwner($user)) {
            return GameRole::OWNER;
        }

        // Check all shares (including revoked) for ownership, but only active for access
        $share = $this->shares()->where('user_id', $user->id)->first();
        if ($share && $share->status === GameShare::STATUS_ACTIVE) {
            return $share->role;
        }

        return null;
    }

    public function canUserAccess(User $user): bool
    {
        if ($this->isOwner($user)) {
            return true;
        }

        $share = $this->shares()->where('user_id', $user->id)->first();

        return $share !== null && $share->status === GameShare::STATUS_ACTIVE;
    }

    public function canUserManage(User $user): bool
    {
        return $this->roleFor($user)?->canManage() ?? false;
    }

    public function canUserOperate(User $user): bool
    {
        return $this->roleFor($user)?->canOperate() ?? false;
    }

    public function canUserShare(User $user): bool
    {
        if ($this->isOwner($user)) {
            return true;
        }

        $share = $this->shareFor($user);

        return $share?->role === GameRole::ADMIN && $share->can_invite;
    }
}
