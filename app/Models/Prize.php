<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prize extends Model
{
    use SoftDeletes;

    public const RULE_FULL_CARD = 'full_card';

    public const RULE_ONE_LINE = 'one_line';

    public const RULE_TWO_LINES = 'two_lines';

    public const RULE_FOUR_CORNERS = 'four_corners';

    public const RULE_CUSTOM_PATTERN = 'custom_pattern';

    // Novas regras de vitória
    public const RULE_VERTICAL_LINE = 'vertical_line';

    public const RULE_DIAGONAL_LINE = 'diagonal_line';

    public const RULE_ANY_LINE = 'any_line';

    public const RULES = [
        self::RULE_FULL_CARD => 'Cartela cheia',
        self::RULE_ONE_LINE => 'Linha horizontal',
        self::RULE_TWO_LINES => 'Duas linhas horizontais',
        self::RULE_FOUR_CORNERS => 'Quatro cantos',
        self::RULE_CUSTOM_PATTERN => 'Padrão personalizado',
        self::RULE_VERTICAL_LINE => 'Linha vertical',
        self::RULE_DIAGONAL_LINE => 'Linha diagonal',
        self::RULE_ANY_LINE => 'Qualquer linha (horizontal, vertical ou diagonal)',
    ];

    protected $fillable = [
        'game_id',
        'name',
        'description',
        'rule',
        'pattern',
        'sort_order',
        'estimated_value',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'pattern' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function winner(): HasOne
    {
        return $this->hasOne(Winner::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(CardBlock::class);
    }

    public function ruleLabel(): string
    {
        return self::RULES[$this->rule] ?? $this->rule;
    }

    /**
     * Dados congelados exibidos em cartelas já emitidas.
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'estimated_value' => $this->estimated_value,
            'rule_label' => $this->ruleLabel(),
            'rule' => $this->rule,
            'pattern' => $this->pattern,
            'sort_order' => $this->sort_order,
        ];
    }
}
