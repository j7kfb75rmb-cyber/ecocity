@props(['event', 'level' => 3, 'registration' => null])
@php
    use App\Support\Dt;
    use Illuminate\Support\Str;
    $h = 'h'.$level;
@endphp
<article class="event-card">
    <img src="{{ $event->imageUrl() }}" alt="" width="400" height="225" loading="lazy">
    <div class="event-body">
        <p class="chip">{{ $event->direction->name }}</p>
        <{{ $h }}><a href="{{ url('/events/'.$event->id) }}">{{ $event->title }}</a></{{ $h }}>
        <p>{{ Str::limit(strip_tags($event->description), 199, '…') }}</p>
        <ul class="meta">
            <li><img src="{{ asset('media/icons/calendar.svg') }}" alt="" width="20" height="20">{{ Dt::show($event->starts_at) }} – {{ Dt::show($event->ends_at, 'H:i') }}</li>
            <li><img src="{{ asset('media/icons/location.svg') }}" alt="" width="20" height="20">{{ $event->address }}</li>
            <li><img src="{{ asset('media/icons/team.svg') }}" alt="" width="20" height="20">Занято {{ (int) $event->occupied_seats }}, свободно {{ $event->free_seats }}</li>
        </ul>
        <p>
            <span class="status status-{{ $event->status->value }}">{{ $event->status->label() }}</span>
            @if ($registration)
                <span class="chip chip-team">Ваша команда: {{ $registration->label() }}</span>
            @endif
        </p>
        <a class="btn btn-light" href="{{ url('/events/'.$event->id) }}">Подробнее</a>
    </div>
</article>