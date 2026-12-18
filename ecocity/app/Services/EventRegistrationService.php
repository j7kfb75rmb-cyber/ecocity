<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationMember;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\Dt;
use App\Support\Violation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class EventRegistrationService
{
    public function __construct(private WaitlistService $waitlist, private AuditLogger $audit) {}

    /** Регистрация команды капитана. Порядок блокировок: команда → мероприятие. */
    public function register(Event $event, User $user, bool $joinWaitlist): EventRegistration
    {
        try {
            return DB::transaction(function () use ($event, $user, $joinWaitlist) {
                $membership = TeamMembership::where('user_id', $user->id)->whereNull('left_at')->first();
                if (! $membership) {
                    throw Violation::of('not_team_captain');
                }

                $team = Team::whereKey($membership->team_id)->lockForUpdate()->firstOrFail();
                if ($team->isDisbanded() || $team->captain_id !== $user->id) {
                    throw Violation::of('not_team_captain');
                }

                $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                if ($event->status !== EventStatus::RegistrationOpen || now()->gte($event->registration_ends_at)) {
                    throw Violation::of('registration_closed', ['event' => $event->title]);
                }
                if (now()->lt($event->registration_starts_at)) {
                    throw Violation::of('registration_not_started', [
                        'event' => $event->title,
                        'datetime' => Dt::show($event->registration_starts_at),
                    ]);
                }

                $size = TeamMembership::where('team_id', $team->id)->whereNull('left_at')->count();
                if ($size < config('ecocity.min_team_size')) {
                    throw Violation::of('team_too_small', ['min' => config('ecocity.min_team_size')]);
                }

                $active = EventRegistration::where('team_id', $team->id)
                    ->whereIn('status', RegistrationStatus::activeValues());

                if ((clone $active)->where('event_id', $event->id)->exists()) {
                    throw Violation::of('already_registered', ['team' => $team->name]);
                }

                // пересечение по времени с другими действующими регистрациями команды
                $overlap = (clone $active)->with('event')->whereHas('event', fn ($q) => $q
                    ->whereNotIn('status', [EventStatus::Completed->value, EventStatus::Cancelled->value])
                    ->where('starts_at', '<', $event->ends_at)
                    ->where('ends_at', '>', $event->starts_at))->first();
                if ($overlap) {
                    throw Violation::of('time_overlap', ['team' => $team->name, 'event' => $overlap->event->title]);
                }

                $occupied = (int) EventRegistration::where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Confirmed->value)->sum('team_size');
                $free = max(0, $event->max_participants - $occupied);
                $hasQueue = EventRegistration::where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Waitlisted->value)->exists();

                $fits = $size <= $free && ! $hasQueue;
                if (! $fits && ! $joinWaitlist) {
                    throw Violation::of('not_enough_places', ['required' => $size, 'available' => $free]);
                }

                $reg = new EventRegistration([
                    'event_id' => $event->id,
                    'team_id' => $team->id,
                    'team_size' => $size,
                    'registered_by' => $user->id,
                ]);

                if ($fits) {
                    $reg->status = RegistrationStatus::Confirmed;
                    $reg->confirmed_at = now();
                } else {
                    $reg->status = RegistrationStatus::Waitlisted;
                    $reg->waitlisted_at = now();
                }
                $reg->save();

                if ($fits) { // снимок состава на момент регистрации
                    $userIds = TeamMembership::where('team_id', $team->id)->whereNull('left_at')->pluck('user_id');
                    foreach ($userIds as $userId) {
                        $reg->members()->create(['user_id' => $userId]);
                    }
                }

                $this->audit->log('registration.created', $reg, null, [
                    'event_id' => $event->id, 'team_id' => $team->id, 'status' => $reg->status->value, 'team_size' => $size,
                ], $user->id);
                // TODO этап 8: уведомить участников команды

                return $reg;
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') { // параллельная вторая регистрация: сработал уникальный индекс
                throw Violation::of('already_registered', ['team' => 'вашей команды']);
            }
            throw $e;
        }
    }

    /** Отмена капитаном. */
    public function cancel(EventRegistration $registration, User $user): void
    {
        DB::transaction(function () use ($registration, $user) {
            $team = Team::whereKey($registration->team_id)->lockForUpdate()->firstOrFail();
            if ($team->captain_id !== $user->id) {
                throw Violation::of('not_team_captain');
            }

            $event = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $reg = EventRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $reg->status->isActive()) {
                throw Violation::of('registration_not_active');
            }
            if ($event->status->isFinal() || $event->starts_at->isPast()) {
                throw Violation::of('registration_cancel_forbidden');
            }

            $old = $reg->status->value;
            $reg->status = RegistrationStatus::CancelledByTeam;
            $reg->cancelled_at = now();
            $reg->cancel_reason = 'Отменено капитаном команды';
            $reg->save();

            $this->audit->log('registration.cancelled', $reg, ['status' => $old], ['status' => $reg->status->value], $user->id);
            $this->waitlist->process($event);
            // TODO этап 8: уведомить участников
        });
    }

    /** Исключение команды администратором. */
    public function exclude(EventRegistration $registration, User $admin, ?string $reason): void
    {
        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 10) {
            throw Violation::of('exclude_reason_required');
        }

        DB::transaction(function () use ($registration, $admin, $reason) {
            $event = Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $reg = EventRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $reg->status->isActive() || $event->status->isFinal()) {
                throw Violation::of('registration_not_active');
            }

            $old = $reg->status->value;
            $reg->status = RegistrationStatus::ExcludedByAdmin;
            $reg->cancelled_at = now();
            $reg->cancel_reason = $reason;
            $reg->save();

            $this->audit->log('registration.excluded', $reg, ['status' => $old], ['status' => $reg->status->value, 'reason' => $reason], $admin->id);
            $this->waitlist->process($event);
            // TODO этап 8: уведомить участников
        });
    }

    /** Отметка присутствия. $attendance: [member_id => '' | '1' | '0']. */
    public function markAttendance(Event $event, array $attendance, User $admin): int
    {
        return DB::transaction(function () use ($event, $attendance, $admin) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            $allowed = in_array($event->status, [EventStatus::RegistrationClosed, EventStatus::Completed], true);
            if (! $allowed || $event->starts_at->isFuture()) {
                throw Violation::of('attendance_unavailable');
            }

            $members = EventRegistrationMember::whereIn('id', array_keys($attendance))
                ->whereHas('registration', fn ($q) => $q
                    ->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Confirmed->value))
                ->get();

            foreach ($members as $m) {
                $value = $attendance[$m->id] ?? '';
                if ($value === '' || $value === null) {
                    $m->attended = null;
                    $m->attendance_marked_at = null;
                } else {
                    $m->attended = $value === '1';
                    $m->attendance_marked_at = now();
                }
                $m->save();
            }

            $this->audit->log('event.attendance_marked', $event, null, ['members' => $members->count()], $admin->id);

            return $members->count();
        });
    }
}