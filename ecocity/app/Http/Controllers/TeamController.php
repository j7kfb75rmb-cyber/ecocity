<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Http\Requests\TeamRequest;
use App\Models\Team;
use App\Services\TeamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeamController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $sort = $request->query('sort') === 'members' ? 'members_count' : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $search = trim((string) $request->query('q'));

        $teams = Team::query()
            ->with('captain:id,name')
            ->withCount([
                'memberships as members_count' => fn ($m) => $m->whereNull('left_at'),
                'registrations as confirmed_count' => fn ($r) => $r->where('status', RegistrationStatus::Confirmed->value),
            ])
            ->when(! ($user->isAdmin() && $request->boolean('disbanded')), fn ($t) => $t->whereNull('disbanded_at'))
            ->when($search !== '', fn ($t) => $t->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($request->boolean('free'), fn ($t) => $t->whereRaw(
                '(select count(*) from team_memberships tm where tm.team_id = teams.id and tm.left_at is null) < ?',
                [config('ecocity.max_team_size')]
            ))
            ->orderBy($sort, $dir)->orderBy('id')
            ->paginate(12)->withQueryString();

        return view('teams.index', compact('teams'));
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Team::class);

        if ($current = $request->user()->membership()->with('team')->first()) {
            return redirect()->route('teams.show', $current->team)
                ->withErrors(['action' => __('ecocity.already_in_team', ['team' => $current->team->name])]);
        }

        return view('teams.form', ['team' => null]);
    }

    public function store(TeamRequest $request, TeamService $teams)
    {
        $team = $teams->create($request->user(), $request->validated());

        return redirect()->route('teams.show', $team)->with('status', 'Команда создана. Вы — капитан.');
    }

    public function show(Request $request, Team $team)
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $members = $team->activeMemberships()->with('user:id,name')->orderBy('joined_at')->get();
        $isMember = $members->contains('user_id', $user->id);
        $isCaptain = ! $team->isDisbanded() && $team->captain_id === $user->id;

        return view('teams.show', [
            'team' => $team->load('captain:id,name'),
            'members' => $members,
            'isMember' => $isMember,
            'isCaptain' => $isCaptain,
            'inOtherTeam' => ! $isMember && ! $isAdmin && $user->membership()->exists(),
            'myRequest' => (! $isMember && ! $isAdmin) ? $team->joinRequests()->where('user_id', $user->id)->latest('id')->first() : null,
            'pending' => $isCaptain ? $team->joinRequests()->with('user:id,name')->where('status', 'pending')->oldest()->get() : collect(),
            'invites' => $isCaptain ? $team->invites()->latest()->get() : collect(),
            'registrations' => $team->registrations()->with('event:id,title,starts_at')
                ->when(! $isAdmin, fn ($q) => $q->whereIn('status', RegistrationStatus::activeValues()))
                ->latest()->get(),
            'history' => $isAdmin ? $team->memberships()->with('user:id,name')->orderBy('joined_at')->get() : collect(),
        ]);
    }

    public function edit(Team $team)
    {
        Gate::authorize('update', $team);

        return view('teams.form', compact('team'));
    }

    public function update(TeamRequest $request, Team $team, TeamService $teams)
    {
        $teams->update($team, $request->validated());

        return redirect()->route('teams.show', $team)->with('status', 'Данные команды обновлены.');
    }
}