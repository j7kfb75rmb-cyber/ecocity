<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\TeamMembership;
use Illuminate\Support\Facades\DB;

class WaitlistService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Обработка листа ожидания: освободившиеся места отдаются командам строго по очереди (FIFO).
     * Если первая в очереди команда не помещается, остальные ждут за ней.
     */
    public function process(Event $event): void
    {
        DB::transaction(function () use ($event) {
            $event = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($event->status !== EventStatus::RegistrationOpen) {
                return;
            }

            $occupied = (int) EventRegistration::where('event_id', $event->id)
                ->where('status', RegistrationStatus::Confirmed->value)->sum('team_size');
            $free = max(0, $event->max_participants - $occupied);

            $queue = EventRegistration::where('event_id', $event->id)
                ->where('status', RegistrationStatus::Waitlisted->value)
                ->orderBy('waitlisted_at')->orderBy('id')->get();

            foreach ($queue as $reg) {
                $userIds = TeamMembership::where('team_id', $reg->team_id)->whereNull('left_at')->pluck('user_id');
                $size = $userIds->count();

                if ($size < config('ecocity.min_team_size')) {
                    continue; // команда стала слишком маленькой, остаётся в очереди
                }
                if ($size > $free) {
                    break;
                }

                $reg->team_size = $size;
                $reg->status = RegistrationStatus::Confirmed;
                $reg->confirmed_at = now();
                $reg->save();

                foreach ($userIds as $userId) {
                    $reg->members()->create(['user_id' => $userId]);
                }
                $free -= $size;

                $this->audit->log('registration.promoted', $reg, ['status' => 'waitlisted'], ['status' => 'confirmed'], null);
                // TODO этап 8: уведомить капитана и участников («Место освободилось»)
            }
        });
    }
}