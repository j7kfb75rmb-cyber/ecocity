<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAccountFields;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use ValidatesAccountFields;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeAccountInput();
    }

    public function rules(): array
    {
        return $this->accountRules() + [
            'password' => ['required', 'string', 'confirmed', $this->passwordRule()],
        ];
    }

    public function messages(): array
    {
        return $this->accountMessages();
    }
}