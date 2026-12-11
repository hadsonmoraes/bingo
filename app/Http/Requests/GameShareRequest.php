<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class GameShareRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check() && $this->user()->canManageShares();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['nullable', 'in:admin,operator,viewer'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Selecione um usuário para compartilhar.',
            'user_id.exists' => 'Usuário selecionado não existe.',
            'role.in' => 'Role inválida.',
        ];
    }
}
