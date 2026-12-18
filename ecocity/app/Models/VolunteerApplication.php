<?php

namespace App\Models;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerApplication extends Model
{
    public const TIMES = [
        'weekday_morning' => 'Будние дни утром',
        'weekday_evening' => 'Будние дни вечером',
        'weekend' => 'Выходные дни',
    ];

    // status, reviewed_by, reviewed_at, user_id, reject_reason — только через сервис
    protected $fillable = [
        'name', 'email', 'phone', 'participation_format', 'team_name',
        'direction_id', 'convenient_times', 'comment', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'status' => VolunteerApplicationStatus::class,
            'participation_format' => ParticipationFormat::class,
            'convenient_times' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function getConvenientTimesLabelsAttribute(): array
    {
        return array_map(fn ($k) => self::TIMES[$k] ?? $k, $this->convenient_times ?? []);
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(ActivityDirection::class, 'direction_id');
    }
}