<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAccountFields;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use ValidatesAccountFields;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeAccountInput();
    }

    public function rules(): array
    {
        return $this->accountRules($this->user()->id);
    }

    public function messages(): array
    {
        return $this->accountMessages();
    }
}