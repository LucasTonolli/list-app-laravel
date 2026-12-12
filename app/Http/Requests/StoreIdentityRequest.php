<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIdentityRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * String vazia ou só com espaços vira null (TrimStrings + ConvertEmptyStringsToNull),
     * então o apelido tem de 1 a 40 caracteres ou não existe.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function messages(): array
    {
        return [
            'display_name.string' => 'O apelido deve ser um texto.',
            'display_name.max' => 'O apelido deve ter no máximo 40 caracteres.',
        ];
    }
}
