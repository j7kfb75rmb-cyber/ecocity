<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class StatsService
{
    private const KEY = 'ecocity.stats';

    public function get(): array
    {
        return Cache::remember(self::KEY, now()->addMinutes(config('ecocity.stats_cache_minutes')), fn () => $this->compute());
    }

    /** Вызывать при смене статуса мероприятия и сохранении отметок присутствия. */
    public function forget(): void
    {
        Cache::forget(self::KEY);
    }

    private function compute(): array
    {
        return [
            'users' => User::where('role', UserRole::User->value)->where('is_blocked', false)->count(),
            'teams' => Team::whereNull('disbanded_at')->count(),
            'events' => Event::where('status', EventStatus::Completed->value)->count(),
            'attended' => EventRegistrationMember::where('attended', true)
                ->whereHas('registration.event', fn ($q) => $q->where('status', EventStatus::Completed->value))
                ->count(),
        ];
    }
}