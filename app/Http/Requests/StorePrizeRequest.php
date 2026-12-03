<?php

namespace App\Http\Requests;

use App\Models\Prize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePrizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Prize::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'estimated_value' => ['nullable', 'string', 'max:60'],
            'sort_order' => [
                'nullable',
                'integer',
                'min:1',
                'max:255',
                Rule::unique('prizes', 'sort_order')
                    ->where(fn ($query) => $query->where('game_id', $this->route('game')?->id))
                    ->ignore($this->route('prize')),
            ],
            'rule' => ['required', 'in:'.implode(',', array_keys(Prize::RULES))],
            'pattern' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do prêmio.',
            'rule.required' => 'Selecione a regra de vitória.',
        ];
    }
}
