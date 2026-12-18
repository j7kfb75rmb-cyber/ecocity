<?php

namespace App\Services;

use App\Exceptions\InvalidInviteException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InviteService
{
    public function __construct(private TeamMembershipService $memberships, private AuditLogger $audit) {}

    /** @return array{0: TeamInvite, 1: string} приглашение и токен (токен показывается один раз, в БД только хеш) */
    public function create(Team $team, User $captain): array
    {
        abort_if($team->isDisbanded(), 403);

        $token = Str::random(48); // криптостойкая случайная строка (random_bytes)

        $invite = new TeamInvite([
            'team_id' => $team->id,
            'created_by' => $captain->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(config('ecocity.invite_ttl_hours')),
            'max_uses' => config('ecocity.invite_max_uses'),
        ]);
        $invite->save();

        // токен в журнал не попадает
        $this->audit->log('invite.created', $team, null, ['invite_id' => $invite->id]);

        return [$invite, $token];
    }

    public function revoke(TeamInvite $invite): void
    {
        if ($invite->revoked_at === null) {
            $invite->revoked_at = now();
            $invite->save();
            $this->audit->log('invite.revoked', $invite->team, null, ['invite_id' => $invite->id]);
        }
    }

    public function findValid(string $token): ?TeamInvite
    {
        $invite = TeamInvite::with('team.captain')->where('token_hash', hash('sha256', $token))->first();

        return $invite && $invite->isActive() && ! $invite->team->isDisbanded() ? $invite : null;
    }

    /** @throws InvalidInviteException */
    public function accept(string $token, User $user): Team
    {
        return DB::transaction(function () use ($token, $user) {
            $invite = TeamInvite::where('token_hash', hash('sha256', $token))->lockForUpdate()->first();
            if (! $invite || ! $invite->isActive()) {
                throw new InvalidInviteException;
            }

            $team = Team::findOrFail($invite->team_id);
            if ($team->isDisbanded()) {
                throw new InvalidInviteException;
            }

            // Атомарный инкремент: лимит проверяется в самом UPDATE, а не в PHP.
            $updated = TeamInvite::whereKey($invite->id)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->whereColumn('uses_count', '<', 'max_uses')
                ->increment('uses_count');
            if ($updated === 0) {
                throw new InvalidInviteException;
            }

            // если вступление запрещено (ValidationException) — транзакция откатит и инкремент
            $this->memberships->join($team, $user);

            $this->audit->log('invite.used', $team, null, ['invite_id' => $invite->id, 'user_id' => $user->id], $user->id);

            return $team;
        });
    }
}