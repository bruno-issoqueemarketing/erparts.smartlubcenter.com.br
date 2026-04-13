<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AlterarSenhaRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'senha_atual'          => ['required', 'string', 'current_password:web'],
            'nova_senha'           => [
                'required', 'string', 'confirmed',
                Password::min(8)->letters()->mixedCase()->numbers()->symbols(),
            ],
            'nova_senha_confirmation' => ['required'],
        ];
    }

    public function messages(): array
    {
        return [
            'senha_atual.current_password' => 'A senha atual está incorreta.',
            'nova_senha.confirmed'         => 'A confirmação da nova senha não confere.',
            'nova_senha.min'               => 'A nova senha deve ter no mínimo 8 caracteres.',
        ];
    }
}


class PerfilRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nome_completo' => ['required', 'string', 'max:150'],
            'telefone'      => ['nullable', 'string', 'max:20'],
            'foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
