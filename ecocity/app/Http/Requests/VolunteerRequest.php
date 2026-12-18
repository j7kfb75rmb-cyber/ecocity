<?php

namespace App\Http\Requests;

use App\Enums\ParticipationFormat;
use App\Http\Requests\Concerns\ValidatesAccountFields;
use App\Models\VolunteerApplication;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VolunteerRequest extends FormRequest
{
    use ValidatesAccountFields;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeAccountInput();

        $team = $this->input('team_name');
        $this->merge([
            'team_name' => $team === null ? null : (trim(preg_replace('/\s+/u', ' ', (string) $team)) ?: null),
        ]);
    }

    public function rules(): array
    {
        $rules = $this->baseAccountRules();
        $rules['name'][] = 'regex:/^\p{L}+(?:[ \-]\p{L}+)*$/u';
        $rules['name'][] = function (string $attribute, mixed $value, Closure $fail) {
            if (! str_contains((string) $value, ' ')) {
                $fail('Укажите имя и фамилию (не менее двух слов).');
            }
        };

        return $rules + [
            'participation_format' => ['required', Rule::enum(ParticipationFormat::class)],
            'team_name' => ['nullable', 'required_if:participation_format,team', 'string', 'max:50'],
            'direction_id' => ['required', 'integer', 'exists:activity_directions,id'],
            'convenient_times' => ['required', 'array', 'min:1'],
            'convenient_times.*' => ['string', Rule::in(array_keys(VolunteerApplication::TIMES))],
            'comment' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return $this->accountMessages() + [
            'name.regex' => 'Имя может содержать только буквы, пробел и дефис.',
            'team_name.required_if' => 'Укажите название команды.',
            'participation_format.required' => 'Выберите формат участия.',
            'direction_id.required' => 'Выберите предпочтительное направление.',
            'convenient_times.required' => 'Выберите хотя бы один вариант времени.',
            'convenient_times.min' => 'Выберите хотя бы один вариант времени.',
            'consent.accepted' => 'Необходимо согласие на обработку персональных данных.',
        ];
    }
}