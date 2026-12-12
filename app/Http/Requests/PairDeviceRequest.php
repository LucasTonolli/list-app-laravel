<?php

namespace App\Http\Requests;

use App\Services\PairingService;
use Illuminate\Foundation\Http\FormRequest;

class PairDeviceRequest extends FormRequest
{
    /**
     * Aceita o código com espaços, hífen ou em minúsculas (ex.: "abcd-efgh").
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => PairingService::normalize($this->input('code'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'size:'.PairingService::CODE_LENGTH],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Informe o código de pareamento.',
            'code.size' => 'O código de pareamento tem '.PairingService::CODE_LENGTH.' caracteres.',
        ];
    }
}
