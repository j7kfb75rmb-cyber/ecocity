<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Support\Violation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class TeamService
{
    public function __construct(private AuditLogger $audit) {}

    public function create(User $user, array $data): Team
    {
        return DB::transaction(function () use ($user, $data) {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($current = $user->membership()->with('team')->first()) {
                throw Violation::of('already_in_team', ['team' => $current->team->name]);
            }

            $team = new Team(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $team->name_normalized = Team::normalizeName($data['name']);
            $team->captain_id = $user->id;

            try {
                $team->save();
            } catch (UniqueConstraintViolationException) {
                // защита на уровне БД (генерируемый столбец active_name_key)
                throw Violation::of('team_name_taken', [], 'name');
            }

            TeamMembership::create(['team_id' => $team->id, 'user_id' => $user->id, 'joined_at' => now()]);

            $this->audit->log('team.created', $team, null, ['name' => $team->name]);

            return $team;
        });
    }

    public function update(Team $team, array $data): Team
    {
        return DB::transaction(function () use ($team, $data) {
            $old = $team->only(['name', 'description']);

            $team->fill(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $team->name_normalized = Team::normalizeName($data['name']);

            try {
                $team->save();
            } catch (UniqueConstraintViolationException) {
                throw Violation::of('team_name_taken', [], 'name');
            }

            $this->audit->log('team.updated', $team, $old, $team->only(['name', 'description']));

            return $team;
        });
    }
}