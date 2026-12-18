<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidInviteException;
use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\InviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamInviteController extends Controller
{
    public function store(Request $request, Team $team, InviteService $service): RedirectResponse
    {
        Gate::authorize('manage', $team);
        [, $token] = $service->create($team, $request->user());

        // полная ссылка показывается один раз — только во flash-сессии
        return back()->with('status', 'Приглашение создано.')->with('invite_url', route('invite.show', $token));
    }

    public function destroy(TeamInvite $invite, InviteService $service): RedirectResponse
    {
        Gate::authorize('revoke', $invite);
        $service->revoke($invite);

        return back()->with('status', 'Приглашение отозвано.');
    }

    public function show(Request $request, string $token, InviteService $service)
    {
        $invite = $service->findValid($token);
        if (! $invite) {
            return $this->invalid();
        }

        // после входа/регистрации пользователь вернётся на эту страницу
        if (! $request->user()) {
            session()->put('url.intended', url()->current());
        }

        return view('teams.invite', [
            'team' => $invite->team,
            'token' => $token,
            'membersCount' => $invite->team->activeMemberships()->count(),
        ]);
    }

    public function join(Request $request, string $token, InviteService $service): RedirectResponse|\Illuminate\Http\Response
    {
        abort_if($request->user()->isAdmin(), 403);

        try {
            $team = $service->accept($token, $request->user());
        } catch (InvalidInviteException) {
            return $this->invalid();
        }

        return redirect()->route('teams.show', $team)->with('status', 'Вы вступили в команду «'.$team->name.'».');
    }

    private function invalid(): \Illuminate\Http\Response
    {
        // одно и то же сообщение и код 404 для любых недействительных токенов
        return response()->view('teams.invite-invalid', [], 404);
    }
}