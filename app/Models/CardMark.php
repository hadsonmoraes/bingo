<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardMark extends Model
{
    protected $fillable = [
        'card_id',
        'card_block_id',
        'number',
    ];

    protected function casts(): array
    {
        return [
            'card_id' => 'integer',
            'card_block_id' => 'integer',
            'number' => 'integer',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(CardBlock::class, 'card_block_id');
    }
}
