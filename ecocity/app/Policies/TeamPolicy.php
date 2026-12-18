<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function view(User $user, Team $team): bool
    {
        return true;
    }

    /** Администратор команды не создаёт (403); «уже в команде» проверяет сервис с понятным сообщением. */
    public function create(User $user): bool
    {
        return ! $user->isAdmin();
    }

    /** Управление командой: только капитан нерасформированной команды. */
    public function manage(User $user, Team $team): bool
    {
        return ! $team->isDisbanded() && $team->captain_id === $user->id;
    }

    public function update(User $user, Team $team): bool
    {
        return $this->manage($user, $team);
    }

    public function apply(User $user, Team $team): bool
    {
        return ! $user->isAdmin() && ! $team->isDisbanded();
    }
}