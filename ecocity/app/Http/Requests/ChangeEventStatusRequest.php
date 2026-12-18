<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeEventStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('event'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(EventStatus::class)],
            'comment' => ['nullable', 'string', 'max:1000', 'required_if:status,cancelled'],
        ];
    }

    public function messages(): array
    {
        return ['comment.required_if' => __('ecocity.cancel_reason_required')];
    }

    public function attributes(): array
    {
        return ['status' => 'Новый статус', 'comment' => 'Комментарий'];
    }
}