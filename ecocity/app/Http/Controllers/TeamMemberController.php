<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferCaptainRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamMemberController extends Controller
{
    public function kick(Request $request, Team $team, User $user, TeamMembershipService $service): RedirectResponse
    {
        Gate::authorize('manage', $team);
        $service->kick($team, $request->user(), $user);

        return back()->with('status', 'Участник исключён из команды.');
    }

    public function leave(Request $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        abort_unless($request->user()->membership?->team_id === $team->id, 403);
        $service->leave($request->user());

        return redirect()->route('teams.index')->with('status', 'Вы покинули команду.');
    }

    public function transfer(TransferCaptainRequest $request, Team $team, TeamMembershipService $service): RedirectResponse
    {
        $service->transferCaptain($team, $request->user(), (int) $request->validated('user_id'));

        return back()->with('status', 'Права капитана переданы.');
    }
}