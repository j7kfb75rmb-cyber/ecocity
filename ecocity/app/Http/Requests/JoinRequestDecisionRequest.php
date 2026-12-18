<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JoinRequestDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('decide', $this->route('joinRequest'));
    }

    public function rules(): array
    {
        return ['comment' => ['nullable', 'string', 'max:500']];
    }
}