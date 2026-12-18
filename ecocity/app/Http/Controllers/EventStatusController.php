<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\ChangeEventStatusRequest;
use App\Models\Event;
use App\Services\EventStatusService;
use Illuminate\Http\RedirectResponse;

class EventStatusController extends Controller
{
    public function store(ChangeEventStatusRequest $request, Event $event, EventStatusService $service): RedirectResponse
    {
        $event = $service->change(
            $event,
            EventStatus::from($request->validated('status')),
            $request->user(),
            $request->validated('comment'),
        );

        return back()->with('status', 'Статус изменён: «'.$event->status->label().'».');
    }
}