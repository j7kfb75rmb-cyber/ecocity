<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Enums\MembershipEndReason;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\Violation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class TeamMembershipService
{
    public function __construct(private RosterChangeService $roster, private AuditLogger $audit) {}

    /** Вступление (одобрение заявки или приглашение). Порядок блокировок: пользователь → команда → мероприятия. */
    public function join(Team $team, User $user): TeamMembership
    {
        return DB::transaction(function () use ($team, $user) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            if ($user->is_blocked) {
                throw Violation::of('user_blocked');
            }
            if ($team->isDisbanded()) {
                throw Violation::of('team_disbanded');
            }
            $this->assertNoTeam($user);

            $count = TeamMembership::where('team_id', $team->id)->whereNull('left_at')->count();
            if ($count >= config('ecocity.max_team_size')) {
                throw Violation::of('team_full', ['team' => $team->name, 'max' => config('ecocity.max_team_size')]);
            }

            $this->roster->check($team, 'add');

            try {
                $membership = TeamMembership::create(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                // второй рубеж: уникальный индекс active_user_id
                $this->assertNoTeam($user);
                throw Violation::of('user_blocked');
            }

            // все остальные заявки пользователя на рассмотрении аннулируются
            TeamJoinRequest::where('user_id', $user->id)->where('status', JoinRequestStatus::Pending->value)
                ->update(['status' => JoinRequestStatus::Annulled->value, 'decided_at' => now()]);
            // TODO этап 6: уведомления «Заявка аннулирована» авторам

            $this->roster->sync($team);
            $this->audit->log('team.member_joined', $team, null, ['user_id' => $user->id]);

            return $membership;
        });
    }

    public function leave(User $user): void
    {
        $this->exit($user, MembershipEndReason::Left);
    }

    /** Вызывается при блокировке пользователя (модуль G): те же правила, что и при выходе. */
    public function removeForBlock(User $user): void
    {
        $this->exit($user, MembershipEndReason::Blocked);
    }

    public function kick(Team $team, User $captain, User $target): void
    {
        DB::transaction(function () use ($team, $captain, $target) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            abort_unless($team->captain_id === $captain->id && ! $team->isDisbanded(), 403);

            if ($target->id === $captain->id) {
                throw Violation::of('cannot_kick_self');
            }

            $membership = TeamMembership::where('team_id', $team->id)->where('user_id', $target->id)
                ->whereNull('left_at')->lockForUpdate()->first();
            if (! $membership) {
                throw Violation::of('not_team_member');
            }

            $this->roster->check($team, 'remove');
            $this->end($membership, MembershipEndReason::KickedByCaptain);
            $this->roster->sync($team);

            // TODO этап 6: уведомление исключённому участнику
            $this->audit->log('team.member_kicked', $team, null, ['user_id' => $target->id]);
        });
    }

    public function transferCaptain(Team $team, User $captain, int $newCaptainId): void
    {
        DB::transaction(function () use ($team, $captain, $newCaptainId) {
            $team = Team::whereKey($team->id)->lockForUpdate()->firstOrFail();

            abort_unless($team->captain_id === $captain->id && ! $team->isDisbanded(), 403);

            if ($newCaptainId === $captain->id) {
                throw Violation::of('transfer_self');
            }

            $isMember = TeamMembership::where('team_id', $team->id)->where('user_id', $newCaptainId)
                ->whereNull('left_at')->exists();
            if (! $isMember) {
                throw Violation::of('not_team_member');
            }

            $team->captain_id = $newCaptainId;
            $team->save();

            // TODO этап 6: уведомление новому капитану и всем участникам
            $this->audit->log('team.captain_transferred', $team, ['captain_id' => $captain->id], ['captain_id' => $newCaptainId]);
        });
    }

    private function exit(User $user, MembershipEndReason $reason): void
    {
        DB::transaction(function () use ($user, $reason) {
            $membership = TeamMembership::where('user_id', $user->id)->whereNull('left_at')->lockForUpdate()->first();
            if (! $membership) {
                return;
            }

            $team = Team::whereKey($membership->team_id)->lockForUpdate()->firstOrFail();

            if ($team->captain_id === $user->id) {
                $others = TeamMembership::where('team_id', $team->id)->whereNull('left_at')
                    ->where('user_id', '!=', $user->id)->count();

                if ($others > 0) {
                    throw Violation::of('captain_cannot_leave');
                }

                $this->disband($team, $membership, $reason);

                return;
            }

            $this->roster->check($team, 'remove');
            $this->end($membership, $reason);
            $this->roster->sync($team);

            $this->audit->log('team.member_left', $team, null, ['user_id' => $user->id, 'reason' => $reason->value]);
        });
    }

    private function disband(Team $team, TeamMembership $lastMembership, MembershipEndReason $reason): void
    {
        $this->roster->check($team, 'disband');
        $this->end($lastMembership, $reason);

        $team->disbanded_at = now();
        $team->save();

        TeamJoinRequest::where('team_id', $team->id)->where('status', JoinRequestStatus::Pending->value)
            ->update(['status' => JoinRequestStatus::Annulled->value, 'decided_at' => now()]);
        TeamInvite::where('team_id', $team->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

        $this->roster->cancelOnDisband($team);

        $this->audit->log('team.disbanded', $team, null, ['reason' => $reason->value]);
    }

    private function end(TeamMembership $membership, MembershipEndReason $reason): void
    {
        $membership->left_at = now();
        $membership->end_reason = $reason;
        $membership->save();
    }

    private function assertNoTeam(User $user): void
    {
        if ($current = $user->membership()->with('team')->first()) {
            throw Violation::of('already_in_team', ['team' => $current->team->name]);
        }
    }
}