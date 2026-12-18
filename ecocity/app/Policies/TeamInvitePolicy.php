<?php

namespace App\Policies;

use App\Models\TeamInvite;
use App\Models\User;

class TeamInvitePolicy
{
    public function revoke(User $user, TeamInvite $invite): bool
    {
        return ! $invite->team->isDisbanded() && $invite->team->captain_id === $user->id;
    }
}