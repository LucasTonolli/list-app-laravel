<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * O campo precisa vir no body; null (ou string vazia) remove o apelido.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['present', 'nullable', 'string', 'max:40'],
        ];
    }

    public function messages(): array
    {
        return [
            'display_name.present' => 'Informe o apelido (ou null para removê-lo).',
            'display_name.string' => 'O apelido deve ser um texto.',
            'display_name.max' => 'O apelido deve ter no máximo 40 caracteres.',
        ];
    }
}
