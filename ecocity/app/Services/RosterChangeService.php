<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Support\Violation;
use Illuminate\Support\Collection;

/**
 * Влияние смены состава команды на её регистрации. Вызывать ТОЛЬКО внутри транзакции,
 * сначала заблокировав строку команды (порядок блокировок: команда → мероприятия по возрастанию id).
 */
class RosterChangeService
{
    public function __construct(private WaitlistService $waitlist) {}

    /** Проверки до изменения. $mode: add | remove | disband. Бросает ValidationException. */
    public function check(Team $team, string $mode): void
    {
        foreach ($this->lockedRegistrations($team) as $reg) {
            $event = $reg->event;

            // п.1: завершённые и отменённые мероприятия на изменение состава не влияют
            if ($event->status->isFinal() || $reg->status !== RegistrationStatus::Confirmed) {
                continue;
            }

            if ($event->status === EventStatus::RegistrationClosed) {
                throw Violation::of('roster_registration_closed', ['event' => $event->title]);
            }

            if ($mode === 'add') { // п.3
                $free = max(0, $event->max_participants - $this->occupied($event));
                if ($free < 1) {
                    throw Violation::of('roster_over_limit', ['event' => $event->title, 'available' => $free, 'required' => 1]);
                }
            }

            if ($mode === 'remove' && $reg->team_size - 1 < config('ecocity.min_team_size')) { // п.4
                throw Violation::of('roster_too_small', ['event' => $event->title, 'min' => config('ecocity.min_team_size')]);
            }
        }
    }

    /** После изменения: пересчитать размер, обновить снимок состава (п.2, п.6), запустить лист ожидания (п.5). */
    public function sync(Team $team): void
    {
        $userIds = TeamMembership::where('team_id', $team->id)->whereNull('left_at')->pluck('user_id');
        $size = $userIds->count();

        foreach ($this->lockedRegistrations($team) as $reg) {
            $event = $reg->event;
            if ($event->status->isFinal()) {
                continue;
            }
            // для подтверждённой регистрации при закрытой регистрации снимок зафиксирован (сюда не попадём: check заблокирует)
            if ($reg->status === RegistrationStatus::Confirmed && $event->status === EventStatus::RegistrationClosed) {
                continue;
            }

            $old = $reg->team_size;
            $reg->team_size = $size;
            $reg->save();

            if ($reg->status === RegistrationStatus::Confirmed) {
                $reg->members()->whereNotIn('user_id', $userIds->all())->delete();
                $existing = $reg->members()->pluck('user_id');
                foreach ($userIds->diff($existing) as $userId) {
                    $reg->members()->create(['user_id' => $userId]);
                }
            }

            if ($size < $old) {
                $this->waitlist->process($event);
            }
        }
    }

    /** При расформировании: действующие регистрации на не завершённые мероприятия отменяются. */
    public function cancelOnDisband(Team $team): void
    {
        foreach ($this->lockedRegistrations($team) as $reg) {
            if ($reg->event->status->isFinal()) {
                continue;
            }
            $reg->status = RegistrationStatus::CancelledByTeam;
            $reg->cancelled_at = now();
            $reg->cancel_reason = 'Команда расформирована';
            $reg->save();

            $this->waitlist->process($reg->event);
        }
    }

    private function occupied(Event $event): int
    {
        return (int) EventRegistration::where('event_id', $event->id)
            ->where('status', RegistrationStatus::Confirmed->value)->sum('team_size');
    }

    /** Действующие регистрации команды; события заблокированы FOR UPDATE в порядке возрастания id. */
    private function lockedRegistrations(Team $team): Collection
    {
        $regs = EventRegistration::where('team_id', $team->id)
            ->whereIn('status', RegistrationStatus::activeValues())->get();

        if ($regs->isEmpty()) {
            return $regs;
        }

        $events = Event::whereIn('id', $regs->pluck('event_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        return $regs->each(fn ($r) => $r->setRelation('event', $events[$r->event_id]));
    }
}