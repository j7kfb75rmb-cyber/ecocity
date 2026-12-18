@extends('layouts.app')
@section('title', $team->name.' — команда EcoCity')
@section('description', \Illuminate\Support\Str::limit(strip_tags($team->description ?: 'Команда волонтёров EcoCity.'), 150))
@section('content')
@php
    use App\Enums\JoinRequestStatus;
    use App\Support\Dt;
    $max = config('ecocity.max_team_size');
    $user = auth()->user();
@endphp
<section class="container page">
    <div class="head-row">
        <h1>{{ $team->name }}</h1>
        @if ($team->isDisbanded())
            <span class="status status-cancelled">Расформирована {{ Dt::show($team->disbanded_at, 'd.m.Y') }}</span>
        @endif
        @if ($isCaptain)
            <a class="btn btn-light" href="{{ route('teams.edit', $team) }}">Редактировать</a>
        @endif
    </div>

    <p class="pre">{{ $team->description ?: 'Описание не указано.' }}</p>

    <dl class="dl card">
        <dt>Капитан</dt><dd>{{ $team->captain->name }}</dd>
        <dt>Участников</dt><dd>{{ $members->count() }} из {{ $max }}</dd>
        <dt>Создана</dt><dd>{{ Dt::show($team->created_at, 'd.m.Y') }}</dd>
    </dl>

    {{-- Подача заявки --}}
    @if (! $user->isAdmin() && ! $isMember && ! $team->isDisbanded())
        <div class="card">
            @if ($myRequest && $myRequest->status === JoinRequestStatus::Pending)
                <h2>Ваша заявка на рассмотрении</h2>
                <p>Подана {{ Dt::show($myRequest->created_at) }}.</p>
                <form method="POST" action="{{ route('join-requests.destroy', $myRequest) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-light">Отозвать заявку</button>
                </form>
            @elseif ($inOtherTeam)
                <p>Вы уже состоите в другой команде. Чтобы вступить в эту, сначала покиньте текущую.</p>
            @elseif ($members->count() >= $max)
                <p>В команде достигнуто максимальное количество участников.</p>
            @else
                <h2>Вступить в команду</h2>
                @if ($myRequest && $myRequest->status === JoinRequestStatus::Rejected)
                    <p class="hint">Прошлая заявка отклонена {{ Dt::show($myRequest->decided_at) }}@if ($myRequest->decision_comment): {{ $myRequest->decision_comment }}@endif</p>
                @endif
                <form method="POST" action="{{ route('join-requests.store', $team) }}" class="form">
                    @csrf
                    <div class="field">
                        <label for="comment">Комментарий капитану</label>
                        <textarea id="comment" name="comment" rows="3" maxlength="500">{{ old('comment') }}</textarea>
                        @error('comment') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn">Подать заявку</button>
                </form>
            @endif
        </div>
    @endif

    {{-- Состав --}}
    <h2>Участники</h2>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Состав команды</caption>
            <thead><tr><th scope="col">Имя</th><th scope="col">Роль</th><th scope="col">Вступил(а)</th>@if ($isCaptain)<th scope="col">Действие</th>@endif</tr></thead>
            <tbody>
            @foreach ($members as $m)
                <tr>
                    <td>{{ $m->user->name }}</td>
                    <td>{{ $m->user_id === $team->captain_id ? 'Капитан' : 'Участник' }}</td>
                    <td>{{ Dt::show($m->joined_at, 'd.m.Y') }}</td>
                    @if ($isCaptain)
                        <td>
                            @if ($m->user_id !== $team->captain_id)
                                <form method="POST" action="{{ route('teams.kick', [$team, $m->user_id]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-small btn-danger">Исключить</button>
                                </form>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if ($isMember)
        <form method="POST" action="{{ route('teams.leave', $team) }}" class="inline-form">
            @csrf
            <button type="submit" class="btn btn-light">Покинуть команду</button>
        </form>
    @endif

    {{-- Блок управления капитана --}}
    @if ($isCaptain)
        <h2>Заявки на вступление</h2>
        @forelse ($pending as $req)
            <div class="card">
                <p><strong>{{ $req->user->name }}</strong> · {{ Dt::show($req->created_at) }}</p>
                @if ($req->comment) <p class="pre">{{ $req->comment }}</p> @endif
                <div class="row-forms">
                    <form method="POST" action="{{ route('join-requests.approve', $req) }}">
                        @csrf
                        <button type="submit" class="btn btn-small">Одобрить</button>
                    </form>
                    <form method="POST" action="{{ route('join-requests.reject', $req) }}" class="inline-form">
                        @csrf
                        <label for="reject-{{ $req->id }}" class="sr-only">Комментарий к отклонению</label>
                        <input id="reject-{{ $req->id }}" type="text" name="comment" maxlength="500" placeholder="Комментарий (необязательно)">
                        <button type="submit" class="btn btn-small btn-danger">Отклонить</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="empty">Заявок на рассмотрении нет.</p>
        @endforelse

        <h2>Приглашения</h2>
        @if (session('invite_url'))
            <div class="card invite-link">
                <p><strong>Ссылка-приглашение.</strong> Скопируйте её сейчас — повторно она показана не будет.</p>
                <label for="invite-url" class="sr-only">Ссылка-приглашение</label>
                <input id="invite-url" type="text" readonly value="{{ session('invite_url') }}">
            </div>
        @endif
        <form method="POST" action="{{ route('invites.store', $team) }}">
            @csrf
            <button type="submit" class="btn">Создать приглашение</button>
        </form>
        @if ($invites->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">Создано</th><th scope="col">Действует до</th><th scope="col">Использований</th><th scope="col">Статус</th><th scope="col"></th></tr></thead>
                    <tbody>
                    @foreach ($invites as $invite)
                        <tr>
                            <td>{{ Dt::show($invite->created_at) }}</td>
                            <td>{{ Dt::show($invite->expires_at) }}</td>
                            <td>{{ $invite->uses_count }} из {{ $invite->max_uses }}</td>
                            <td>{{ $invite->statusLabel() }}</td>
                            <td>
                                @if ($invite->isActive())
                                    <form method="POST" action="{{ route('invites.destroy', $invite) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-small btn-danger">Отозвать</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($members->count() > 1)
            <h2>Передача капитанства</h2>
            <form method="POST" action="{{ route('teams.transfer', $team) }}" class="form card">
                @csrf
                <div class="field">
                    <label for="user_id">Новый капитан</label>
                    <select id="user_id" name="user_id" required>
                        <option value="">— выберите участника —</option>
                        @foreach ($members as $m)
                            @if ($m->user_id !== $team->captain_id)
                                <option value="{{ $m->user_id }}" @selected((string) old('user_id') === (string) $m->user_id)>{{ $m->user->name }}</option>
                            @endif
                        @endforeach
                    </select>
                    @error('user_id') <p class="error">{{ $message }}</p> @enderror
                </div>
                <x-field name="current_password" label="Ваш текущий пароль" type="password" autocomplete="current-password" />
                <button type="submit" class="btn">Передать права капитана</button>
            </form>
        @endif
    @endif

    {{-- Регистрации --}}
    <h2>Регистрации на мероприятия</h2>
    @forelse ($registrations as $reg)
        @if ($loop->first)
            <div class="table-wrap"><table>
                <thead><tr><th scope="col">Мероприятие</th><th scope="col">Дата</th><th scope="col">Статус</th></tr></thead>
                <tbody>
        @endif
                <tr>
                    <td><a href="{{ url('/events/'.$reg->event_id) }}">{{ $reg->event->title }}</a></td>
                    <td>{{ Dt::show($reg->event->starts_at) }}</td>
                    <td>{{ $reg->status->label() }}</td>
                </tr>
        @if ($loop->last)
                </tbody></table></div>
        @endif
    @empty
        <p class="empty">Регистраций пока нет.</p>
    @endforelse

    {{-- История членства (администратор) --}}
    @if ($user->isAdmin())
        <h2>История членства</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Участник</th><th scope="col">Вступил(а)</th><th scope="col">Вышел(ла)</th><th scope="col">Причина</th></tr></thead>
                <tbody>
                @foreach ($history as $h)
                    <tr>
                        <td>{{ $h->user->name }}</td>
                        <td>{{ Dt::show($h->joined_at) }}</td>
                        <td>{{ Dt::show($h->left_at) }}</td>
                        <td>{{ $h->end_reason?->label() ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection