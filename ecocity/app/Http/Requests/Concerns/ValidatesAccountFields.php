<?php

namespace App\Http\Requests\Concerns;

use App\Support\Phone;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

trait ValidatesAccountFields
{
    protected function normalizeAccountInput(): void
    {
        $this->merge([
            'name' => trim(preg_replace('/\s+/u', ' ', (string) $this->input('name'))),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'phone' => Phone::normalize($this->input('phone')),
        ]);
    }

    /** Общая часть: имя, email, телефон (без проверки уникальности среди пользователей). */
    protected function baseAccountRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+7\d{10}$/'],
        ];
    }

    protected function accountRules(?int $ignoreUserId = null): array
    {
        $rules = $this->baseAccountRules();
        $rules['email'][] = Rule::unique('users', 'email')->ignore($ignoreUserId);
        $rules['phone'][] = Rule::unique('users', 'phone')->ignore($ignoreUserId);

        return $rules;
    }

    protected function accountMessages(): array
    {
        return [
            'email.unique' => __('ecocity.email_taken'),
            'phone.unique' => __('ecocity.phone_taken'),
            'phone.regex' => __('ecocity.phone_invalid'),
        ];
    }

    protected function passwordRule(): Password
    {
        return Password::min(8)->letters()->numbers();
    }
}