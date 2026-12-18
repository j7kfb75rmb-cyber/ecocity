@php
    use App\Enums\EventStatus;
    use App\Support\Dt;
    $canRegister = $event->status === EventStatus::RegistrationOpen
        && now()->gte($event->registration_starts_at) && now()->lt($event->registration_ends_at);
@endphp
<div class="card">
    <h2>Участие</h2>
    @guest
        <p>Чтобы зарегистрировать команду, <a href="{{ route('login') }}">войдите</a> или <a href="{{ route('register') }}">зарегистрируйтесь</a>.</p>
    @else
        @if ($event->status === EventStatus::RegistrationOpen && now()->lt($event->registration_starts_at))
            <p>Регистрация начнётся {{ Dt::show($event->registration_starts_at) }}.</p>
        @endif

        @if ($myReg)
            <p>Статус регистрации вашей команды: <strong>{{ $myReg->status->label() }}</strong>@if ($position) (позиция в очереди: {{ $position }})@endif.</p>
            @if (! $isCaptain)
                <p>{{ $inSnapshot ? 'Вы входите в состав регистрации.' : 'Вы не входите в состав регистрации.' }}</p>
            @endif
            @if ($isCaptain && ! $event->status->isFinal() && $event->starts_at->isFuture())
                <form method="POST" action="{{ route('registrations.destroy', $myReg) }}" class="inline-form">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger">Отменить регистрацию</button>
                </form>
            @endif
        @elseif ($isCaptain)
            @if ($canRegister)
                <form method="POST" action="{{ route('registrations.store', $event) }}" class="form">
                    @csrf
                    <div class="check">
                        <input type="checkbox" id="join_waitlist" name="join_waitlist" value="1" checked>
                        <label for="join_waitlist">Если мест не хватит, встать в лист ожидания</label>
                    </div>
                    <button type="submit" class="btn">Зарегистрировать команду</button>
                </form>
            @else
                <p>Регистрация команд сейчас недоступна.</p>
            @endif
        @elseif ($hasTeam)
            <p>Ваша команда не зарегистрирована на это мероприятие. Регистрирует команду капитан.</p>
        @elseif (! auth()->user()->isAdmin())
            <p>Чтобы участвовать, вступите в команду или создайте свою на странице <a href="{{ route('teams.index') }}">«Команды»</a>.</p>
        @endif
    @endguest
</div>