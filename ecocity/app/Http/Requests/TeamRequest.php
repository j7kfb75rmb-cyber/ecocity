<?php

namespace App\Http\Requests;

use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');

        return $team ? $this->user()->can('update', $team) : $this->user()->can('create', Team::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim(preg_replace('/\s+/u', ' ', (string) $this->input('name'))),
            'description' => ($d = trim((string) $this->input('description'))) !== '' ? $d : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'min:3', 'max:50',
                // сравнение без учёта регистра (коллация utf8mb4_unicode_ci), только среди нерасформированных
                Rule::unique('teams', 'name_normalized')
                    ->where(fn ($q) => $q->whereNull('disbanded_at'))
                    ->ignore($this->route('team')?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => __('ecocity.team_name_taken')];
    }
}