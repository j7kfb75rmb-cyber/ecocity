<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case CancelledByTeam = 'cancelled_by_team';
    case ExcludedByAdmin = 'excluded_by_admin';
    case EventCancelled = 'event_cancelled';
    case WaitlistExpired = 'waitlist_expired';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Подтверждена',
            self::Waitlisted => 'В листе ожидания',
            self::CancelledByTeam => 'Отменена командой',
            self::ExcludedByAdmin => 'Исключена администратором',
            self::EventCancelled => 'Отменена в связи с отменой мероприятия',
            self::WaitlistExpired => 'Не подтверждена (лист ожидания истёк)',
        };
    }

    /** Действующая регистрация (подтверждена или в листе ожидания). */
    public function isActive(): bool
    {
        return in_array($this, [self::Confirmed, self::Waitlisted], true);
    }

    /** Значения действующих статусов — удобно для where/whereIn. */
    public static function activeValues(): array
    {
        return [self::Confirmed->value, self::Waitlisted->value];
    }
}
