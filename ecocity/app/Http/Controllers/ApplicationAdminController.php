<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationFormat;
use App\Enums\VolunteerApplicationStatus;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\AdminListService;
use App\Services\AuditLogger;
use App\Services\VolunteerApplicationService;
use App\Support\Csv;
use App\Support\Dt;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationAdminController extends Controller
{
    public function index(Request $request, AdminListService $lists)
    {
        $applications = $lists->applications($this->filters($request))
            ->orderByRaw("status = 'pending' desc")->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('applications.index', ['applications' => $applications]);
    }

    public function export(Request $request, AdminListService $lists, AuditLogger $audit): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $lists->applications($filters);
        $audit->log('volunteer_applications.exported', null, null, ['filters' => $filters], $request->user()->id);

        $rows = (function () use ($query) {
            foreach ($query->lazyById(200) as $a) {
                yield [
                    $a->id,
                    Dt::show($a->created_at),
                    $a->name,
                    $a->email,
                    ltrim(Phone::format($a->phone), '+'),
                    $a->participation_format->label(),
                    $a->team_name ?? '',
                    $a->direction?->name ?? '',
                    implode(', ', $a->convenient_times_labels),
                    $a->status->label(),
                    $a->comment ?? '',
                    $a->reject_reason ?? '',
                ];
            }
        })();

        return Csv::download(
            'applications-'.now()->format('Ymd-His').'.csv',
            ['№', 'Дата подачи', 'Имя', 'Электронная почта', 'Телефон', 'Формат участия', 'Название команды', 'Направление', 'Удобное время', 'Статус', 'Комментарий', 'Причина отклонения'],
            $rows
        );
    }

    public function show(VolunteerApplication $application)
    {
        $application->load('direction');

        return view('applications.show', [
            'application' => $application,
            'reviewer' => $application->reviewed_by ? User::find($application->reviewed_by) : null,
            'createdUser' => $application->user_id ? User::find($application->user_id) : null,
        ]);
    }

    public function approve(Request $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        [$app, $user, $password] = $service->approve($application, $request->user());

        return redirect()->route('applications.show', $app)->with(
            'status',
            "Заявка одобрена. Создан пользователь «{$user->name}». Временный пароль: {$password} — он показывается один раз, передайте его волонтёру. При первом входе потребуется сменить пароль."
        );
    }

    public function reject(Request $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        $service->reject($application, $request->user(), $request->input('reason'));

        return redirect()->route('applications.show', $application)->with('status', 'Заявка отклонена.');
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(VolunteerApplicationStatus::class)],
            'format' => ['nullable', Rule::enum(ParticipationFormat::class)],
        ]);
    }
}