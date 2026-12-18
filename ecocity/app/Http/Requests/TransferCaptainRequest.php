<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferCaptainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('team'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }

    public function attributes(): array
    {
        return ['user_id' => 'Новый капитан'];
    }
}