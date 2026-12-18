<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    // status, version, cancel_reason, image_path, thumb_path меняются только сервисами
    protected $fillable = [
        'title', 'direction_id', 'description', 'starts_at', 'ends_at', 'address',
        'max_participants', 'registration_starts_at', 'registration_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'version' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_starts_at' => 'datetime',
            'registration_ends_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(ActivityDirection::class, 'direction_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(EventStatusHistory::class)->orderBy('id');
    }

    /** Занятые места = люди в подтверждённых регистрациях (один запрос на весь список, без N+1). */
    public function scopeWithOccupied(Builder $query): Builder
    {
        return $query->withSum(
            ['registrations as occupied_seats' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value)],
            'team_size'
        );
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', '!=', EventStatus::Draft->value);
    }

    public function getFreeSeatsAttribute(): int
    {
        return max(0, $this->max_participants - (int) ($this->occupied_seats ?? 0));
    }

    public function getDurationLabelAttribute(): string
    {
        $minutes = (int) abs($this->starts_at->diffInMinutes($this->ends_at));
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return trim(($h ? $h.' ч ' : '').($m ? $m.' мин' : ''));
    }

    public function imageUrl(bool $full = false): string
    {
        $path = $full ? $this->image_path : $this->thumb_path;
        if ($path) {
            return Storage::disk('public')->url($path);
        }

        return asset('media/images/'.match ($this->direction?->slug) {
            'parks' => 'event-park.jpg',
            'water' => 'event-river.jpg',
            'streets' => 'event-street.jpg',
            'greening' => 'event-greening.jpg',
            default => 'event-sorting.jpg',
        });
    }
}