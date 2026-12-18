<?php

namespace App\Services;

use App\Enums\JoinRequestStatus;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\Dt;
use App\Support\Violation;
use Illuminate\Support\Facades\DB;

class JoinRequestService
{
    public function __construct(private TeamMembershipService $memberships, private AuditLogger $audit) {}

    public function apply(Team $team, User $user, ?string $comment): TeamJoinRequest
    {
        return DB::transaction(function () use ($team, $user, $comment) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $team = Team::findOrFail($team->id);

            if ($team->isDisbanded()) {
                throw Violation::of('team_disbanded');
            }
            if ($current = $user->membership()->with('team')->first()) {
                throw Violation::of('already_in_team', ['team' => $current->team->name]);
            }

            $members = TeamMembership::where('team_id', $team->id)->whereNull('left_at')->count();
            if ($members >= config('ecocity.max_team_size')) {
                throw Violation::of('team_full', ['team' => $team->name, 'max' => config('ecocity.max_team_size')]);
            }

            $base = TeamJoinRequest::where('team_id', $team->id)->where('user_id', $user->id);

            if ((clone $base)->where('status', JoinRequestStatus::Pending->value)->exists()) {
                throw Violation::of('join_request_pending');
            }

            $rejected = (clone $base)->where('status', JoinRequestStatus::Rejected->value)->latest('decided_at')->first();
            if ($rejected) {
                $until = $rejected->decided_at->copy()->addHours(config('ecocity.reapply_cooldown_hours'));
                if ($until->isFuture()) {
                    throw Violation::of('reapply_cooldown', ['team' => $team->name, 'datetime' => Dt::show($until)]);
                }
            }

            $request = new TeamJoinRequest(['team_id' => $team->id, 'user_id' => $user->id, 'comment' => $comment]);
            $request->save();
            $request->refresh();

            // TODO этап 6: уведомление капитану
            $this->audit->log('team.join_requested', $team, null, ['user_id' => $user->id]);

            return $request;
        });
    }

    public function withdraw(TeamJoinRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $req = TeamJoinRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($req->status !== JoinRequestStatus::Pending) {
                throw Violation::of('join_request_reviewed');
            }
            $req->status = JoinRequestStatus::Withdrawn;
            $req->decided_at = now();
            $req->save();

            $this->audit->log('team.join_withdrawn', $req->team, null, ['request_id' => $req->id]);
        });
    }

    public function approve(TeamJoinRequest $request, User $captain): void
    {
        DB::transaction(function () use ($request, $captain) {
            $req = TeamJoinRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($req->status !== JoinRequestStatus::Pending) {
                throw Violation::of('join_request_reviewed');
            }

            $team = Team::findOrFail($req->team_id);
            abort_unless($team->captain_id === $captain->id, 403);

            // join() заново проверяет лимит, правила 8.4 и аннулирует остальные заявки пользователя
            $this->memberships->join($team, $req->user);

            $req->status = JoinRequestStatus::Approved;
            $req->decided_at = now();
            $req->decided_by = $captain->id;
            $req->save();

            // TODO этап 6: уведомление автору заявки
            $this->audit->log('team.join_approved', $team, null, ['request_id' => $req->id, 'user_id' => $req->user_id]);
        });
    }

    public function reject(TeamJoinRequest $request, User $captain, ?string $comment): void
    {
        DB::transaction(function () use ($request, $captain, $comment) {
            $req = TeamJoinRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($req->status !== JoinRequestStatus::Pending) {
                throw Violation::of('join_request_reviewed');
            }
            abort_unless($req->team->captain_id === $captain->id, 403);

            $req->status = JoinRequestStatus::Rejected;
            $req->decided_at = now();
            $req->decided_by = $captain->id;
            $req->decision_comment = $comment;
            $req->save();

            // TODO этап 6: уведомление автору заявки
            $this->audit->log('team.join_rejected', $req->team, null, ['request_id' => $req->id, 'user_id' => $req->user_id]);
        });
    }
}
