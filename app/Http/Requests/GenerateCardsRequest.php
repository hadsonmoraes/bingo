<?php

namespace App\Http\Requests;

use App\Models\Game;
use Illuminate\Foundation\Http\FormRequest;

class GenerateCardsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('generate', Game::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'blocks_count' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.required' => 'Informe a quantidade de cartelas.',
            'quantity.max' => 'Gere no máximo 10.000 cartelas por vez.',
        ];
    }
}
