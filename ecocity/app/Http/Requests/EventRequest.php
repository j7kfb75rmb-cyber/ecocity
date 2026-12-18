<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Support\Dt;
use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event ? $this->user()->can('update', $event) : $this->user()->can('create', Event::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['title' => trim((string) $this->input('title')), 'address' => trim((string) $this->input('address'))]);
    }

    public function rules(): array
    {
        $dt = 'date_format:Y-m-d\TH:i';

        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'direction_id' => ['required', 'integer', 'exists:activity_directions,id'],
            'description' => ['required', 'string', 'min:50', 'max:10000'],
            'starts_at' => ['required', $dt],
            'ends_at' => ['required', $dt, 'after:starts_at', function (string $attribute, mixed $value, Closure $fail) {
                $start = Carbon::createFromFormat('Y-m-d\TH:i', (string) $this->input('starts_at'));
                $end = Carbon::createFromFormat('Y-m-d\TH:i', (string) $value);
                if ($start && $end && abs($start->diffInMinutes($end)) > 720) {
                    $fail('Длительность мероприятия не должна превышать 12 часов.');
                }
            }],
            'address' => ['required', 'string', 'max:255'],
            'max_participants' => ['required', 'integer', 'between:'.config('ecocity.min_team_size').',1000'],
            'registration_starts_at' => ['required', $dt],
            'registration_ends_at' => ['required', $dt, 'after_or_equal:registration_starts_at', 'before_or_equal:starts_at'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:min_width=800,min_height=450'],
            'remove_image' => ['nullable', 'boolean'],
            'version' => [$this->route('event') ? 'required' : 'nullable', 'integer'],
        ];
    }

    /** Данные для сохранения: даты из формы (Asia/Almaty) переводятся в UTC. */
    public function eventData(): array
    {
        $data = $this->validated();

        foreach (['starts_at', 'ends_at', 'registration_starts_at', 'registration_ends_at'] as $field) {
            $data[$field] = Dt::fromInput($data[$field]);
        }

        return Arr::except($data, ['image', 'remove_image', 'version']);
    }

    public function attributes(): array
    {
        return [
            'title' => 'Название',
            'description' => 'Описание',
            'starts_at' => 'Дата и время начала',
            'ends_at' => 'Дата и время окончания',
            'address' => 'Адрес',
            'max_participants' => 'Максимальное количество участников',
            'registration_starts_at' => 'Начало регистрации',
            'registration_ends_at' => 'Окончание регистрации',
            'image' => 'Изображение',
        ];
    }
}