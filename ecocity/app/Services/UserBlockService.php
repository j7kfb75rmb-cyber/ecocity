<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\Violation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserBlockService
{
    public function __construct(private TeamMembershipService $teams, private AuditLogger $audit) {}

    /** Порядок блокировок: пользователь → команда → мероприятия (внутри TeamMembershipService). */
    public function block(User $target, User $admin, ?string $reason): void
    {
        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 10) {
            throw Violation::of('block_reason_required');
        }

        DB::transaction(function () use ($target, $admin, $reason) {
            $user = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if ($user->id === $admin->id) {
                throw Violation::of('cannot_block_self');
            }
            if ($user->isAdmin()) {
                throw Violation::of('cannot_block_admin');
            }
            if ($user->is_blocked) {
                throw Violation::of('user_already_blocked');
            }

            // капитана с участниками заблокировать нельзя: те же правила, что и при выходе из команды
            $membership = TeamMembership::where('user_id', $user->id)->whereNull('left_at')->first();
            if ($membership) {
                $team = Team::whereKey($membership->team_id)->first();
                $hasOthers = $team && $team->captain_id === $user->id
                    && TeamMembership::where('team_id', $team->id)->whereNull('left_at')->where('user_id', '!=', $user->id)->exists();
                if ($hasOthers) {
                    throw Violation::of('block_captain_has_members');
                }
            }

            $this->teams->removeForBlock($user);

            TeamJoinRequest::where('user_id', $user->id)->where('status', JoinRequestStatus::Pending->value)
                ->update(['status' => JoinRequestStatus::Annulled->value, 'decided_at' => now()]);

            $user->is_blocked = true;
            $user->blocked_reason = $reason;
            $user->blocked_at = now();
            $user->remember_token = Str::random(60);
            $user->save();

            // завершаем активные сессии пользователя
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $this->audit->log('user.blocked', $user, ['is_blocked' => false], ['is_blocked' => true, 'reason' => $reason], $admin->id);
            // TODO этап 8: письмо пользователю
        });
    }

    public function unblock(User $target, User $admin): void
    {
        DB::transaction(function () use ($target, $admin) {
            $user = User::whereKey($target->id)->lockForUpdate()->firstOrFail();

            if (! $user->is_blocked) {
                throw Violation::of('user_not_blocked');
            }

            $user->is_blocked = false;
            $user->blocked_reason = null;
            $user->blocked_at = null;
            $user->save();

            $this->audit->log('user.unblocked', $user, ['is_blocked' => true], ['is_blocked' => false], $admin->id);
        });
    }
}