<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Collection;

class HomePageService
{
    /** Ровно до трёх карточек: сначала с открытой регистрацией, затем с закрытой (в будущем). */
    public function upcomingEvents(): Collection
    {
        $base = fn (EventStatus $status, int $limit) => Event::withOccupied()->with('direction')
            ->where('status', $status->value)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->limit($limit)
            ->get();

        $events = $base(EventStatus::RegistrationOpen, 3);

        if ($events->count() < 3) {
            $events = $events->concat($base(EventStatus::RegistrationClosed, 3 - $events->count()));
        }

        return $events;
    }

    /** @return array{label: string, url: string} */
    public function heroCta(?User $user): array
    {
        if (! $user) {
            return ['label' => 'Стать волонтёром', 'url' => url('/volunteer')];
        }
        if ($user->isAdmin()) {
            return ['label' => 'Все мероприятия', 'url' => url('/events')];
        }

        $teamId = $user->membership?->team_id;
        if (! $teamId) {
            return ['label' => 'Найти команду', 'url' => url('/teams')];
        }

        $next = Event::whereHas('registrations', fn ($q) => $q->where('team_id', $teamId)
                ->whereIn('status', RegistrationStatus::activeValues()))
            ->whereIn('status', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->first();

        return $next
            ? ['label' => 'Ближайшее мероприятие команды', 'url' => url('/events/'.$next->id)]
            : ['label' => 'Выбрать мероприятие', 'url' => url('/events')];
    }
}