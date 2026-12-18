<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplyToTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('apply', $this->route('team'));
    }

    public function rules(): array
    {
        return ['comment' => ['nullable', 'string', 'max:500']];
    }
}