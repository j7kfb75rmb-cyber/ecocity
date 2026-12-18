<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplyToTeamRequest;
use App\Http\Requests\JoinRequestDecisionRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\JoinRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamJoinRequestController extends Controller
{
    public function store(ApplyToTeamRequest $request, Team $team, JoinRequestService $service): RedirectResponse
    {
        $service->apply($team, $request->user(), $request->validated('comment'));

        return back()->with('status', 'Заявка отправлена капитану команды.');
    }

    public function destroy(Request $request, TeamJoinRequest $joinRequest, JoinRequestService $service): RedirectResponse
    {
        Gate::authorize('withdraw', $joinRequest);
        $service->withdraw($joinRequest);

        return back()->with('status', 'Заявка отозвана.');
    }

    public function approve(JoinRequestDecisionRequest $request, TeamJoinRequest $joinRequest, JoinRequestService $service): RedirectResponse
    {
        $service->approve($joinRequest, $request->user());

        return back()->with('status', 'Заявка одобрена. Участник добавлен в команду.');
    }

    public function reject(JoinRequestDecisionRequest $request, TeamJoinRequest $joinRequest, JoinRequestService $service): RedirectResponse
    {
        $service->reject($joinRequest, $request->user(), $request->validated('comment'));

        return back()->with('status', 'Заявка отклонена.');
    }
}