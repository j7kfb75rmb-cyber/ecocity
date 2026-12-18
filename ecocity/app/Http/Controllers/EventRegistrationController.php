<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventRegistrationController extends Controller
{
    public function store(Request $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        $reg = $service->register($event, $request->user(), $request->boolean('join_waitlist'));

        return back()->with('status', $reg->status === RegistrationStatus::Confirmed
            ? 'Команда зарегистрирована на мероприятие.'
            : 'Мест не хватило: команда поставлена в лист ожидания.');
    }

    public function destroy(Request $request, EventRegistration $registration, EventRegistrationService $service): RedirectResponse
    {
        $service->cancel($registration, $request->user());

        return back()->with('status', 'Регистрация отменена.');
    }

    public function exclude(Request $request, EventRegistration $registration, EventRegistrationService $service): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $service->exclude($registration, $request->user(), $request->input('reason'));

        return back()->with('status', 'Команда исключена из мероприятия.');
    }

    public function attendance(Request $request, Event $event, EventRegistrationService $service): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'attendance' => ['required', 'array'],
            'attendance.*' => ['nullable', 'in:0,1'],
        ]);

        $count = $service->markAttendance($event, $data['attendance'], $request->user());

        return back()->with('status', "Присутствие сохранено (участников: {$count}).");
    }
}