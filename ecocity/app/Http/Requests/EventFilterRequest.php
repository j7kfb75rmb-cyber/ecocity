<?php

namespace App\Http\Requests;

use App\Enums\EventStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'direction' => ['nullable', 'integer', 'exists:activity_directions,id'],
            'status' => ['nullable', Rule::enum(EventStatus::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'free' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['date', 'free'])],
        ];
    }

    public function attributes(): array
    {
        return ['q' => 'Поиск', 'direction' => 'Направление', 'status' => 'Статус', 'from' => 'Период «с»', 'to' => 'Период «по»'];
    }
}