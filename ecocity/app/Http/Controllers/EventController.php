<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\EventFilterRequest;
use App\Http\Requests\EventRequest;
use App\Models\ActivityDirection;
use App\Models\Event;
use App\Services\EventListService;
use App\Services\EventPageService;
use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function index(EventFilterRequest $request, EventListService $list)
    {
        $user = $request->user();
        $isAdmin = (bool) $user?->isAdmin();
        $events = $list->paginate($request->validated(), $isAdmin);

        return view('events.index', [
            'events' => $events,
            'directions' => ActivityDirection::orderBy('id')->get(),
            'statuses' => array_filter(EventStatus::cases(), fn ($s) => $isAdmin || $s !== EventStatus::Draft),
            'teamStatuses' => $list->teamStatuses($events->getCollection(), $user),
        ]);
    }

    public function show(Request $request, Event $event, EventPageService $page)
    {
        $user = $request->user();

        // черновик виден только администратору, для остальных — 404
        abort_if($event->status === EventStatus::Draft && ! $user?->isAdmin(), 404);

        return view('events.show', $page->forShow($event, $user));
    }

    public function create()
    {
        Gate::authorize('create', Event::class);

        return view('events.form', ['event' => null, 'directions' => ActivityDirection::orderBy('id')->get()]);
    }

    public function store(EventRequest $request, EventService $events): RedirectResponse
    {
        $event = $events->create($request->eventData(), $request->file('image'), $request->user());

        return redirect()->route('events.show', $event)->with('status', 'Мероприятие создано в статусе «Черновик».');
    }

    public function edit(Event $event)
    {
        Gate::authorize('update', $event);

        return view('events.form', ['event' => $event, 'directions' => ActivityDirection::orderBy('id')->get()]);
    }

    public function update(EventRequest $request, Event $event, EventService $events): RedirectResponse
    {
        $events->update(
            $event,
            $request->eventData(),
            $request->file('image'),
            $request->boolean('remove_image'),
            (int) $request->input('version'),
            $request->user(),
        );

        return redirect()->route('events.show', $event)->with('status', 'Изменения сохранены.');
    }

    public function destroy(Request $request, Event $event, EventService $events): RedirectResponse
    {
        Gate::authorize('delete', $event);
        $events->delete($event, $request->user());

        return redirect()->route('events.index')->with('status', 'Мероприятие удалено.');
    }
}