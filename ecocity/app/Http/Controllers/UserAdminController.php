<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AdminListService;
use App\Services\AuditLogger;
use App\Services\UserBlockService;
use App\Support\Csv;
use App\Support\Dt;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserAdminController extends Controller
{
    public function index(Request $request, AdminListService $lists)
    {
        $users = $lists->users($this->filters($request))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('users.index', ['users' => $users]);
    }

    public function export(Request $request, AdminListService $lists, AuditLogger $audit): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $lists->users($filters);
        $audit->log('users.exported', null, null, ['filters' => $filters], $request->user()->id);

        $rows = (function () use ($query) {
            foreach ($query->lazyById(200) as $u) {
                yield [
                    $u->id,
                    $u->name,
                    $u->email,
                    ltrim(Phone::format($u->phone), '+'),
                    $u->isAdmin() ? 'Администратор' : 'Волонтёр',
                    $u->is_blocked ? 'Заблокирован' : 'Активен',
                    Dt::show($u->created_at),
                    $u->membership?->team?->name ?? '',
                    $u->blocked_reason ?? '',
                ];
            }
        })();

        return Csv::download(
            'users-'.now()->format('Ymd-His').'.csv',
            ['ID', 'Имя', 'Электронная почта', 'Телефон', 'Роль', 'Статус', 'Дата регистрации', 'Команда', 'Причина блокировки'],
            $rows
        );
    }

    public function block(Request $request, User $user, UserBlockService $service): RedirectResponse
    {
        $service->block($user, $request->user(), $request->input('reason'));

        return back()->with('status', 'Пользователь «'.$user->name.'» заблокирован.');
    }

    public function unblock(Request $request, User $user, UserBlockService $service): RedirectResponse
    {
        $service->unblock($user, $request->user());

        return back()->with('status', 'Пользователь «'.$user->name.'» разблокирован.');
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,blocked'],
        ]);
    }
}