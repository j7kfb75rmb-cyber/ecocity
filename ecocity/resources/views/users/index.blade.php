@extends('layouts.app')
@section('title', 'Пользователи — EcoCity')
@section('description', 'Управление пользователями EcoCity: поиск, блокировка и экспорт.')
@section('content')
@php use App\Support\Dt; use App\Support\Phone; @endphp
<section class="container page">
    <div class="head-row">
        <h1>Пользователи</h1>
        <a class="btn btn-light" href="{{ route('users.export', request()->query()) }}">Экспорт в CSV</a>
    </div>

    <form method="GET" action="{{ route('users.index') }}" class="filters card">
        <div class="field">
            <label for="q">Поиск по имени, e-mail и телефону</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}">
            @error('q') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="status">Состояние</label>
            <select id="status" name="status">
                <option value="">Все</option>
                <option value="active" @selected(request('status') === 'active')>Активные</option>
                <option value="blocked" @selected(request('status') === 'blocked')>Заблокированные</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn">Применить</button>
            <a href="{{ route('users.index') }}">Сбросить</a>
        </div>
    </form>

    @if ($users->isEmpty())
        <p class="empty">Пользователи не найдены.</p>
    @else
        <p>Найдено: {{ $users->total() }}</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Пользователь</th><th scope="col">Контакты</th><th scope="col">Команда</th>
                        <th scope="col">Состояние</th><th scope="col">Действие</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td>{{ $u->name }}<br><small>{{ $u->isAdmin() ? 'Администратор' : 'Волонтёр' }}, с {{ Dt::show($u->created_at, 'd.m.Y') }}</small></td>
                        <td>{{ $u->email }}<br><small>{{ Phone::format($u->phone) }}</small></td>
                        <td>{{ $u->membership?->team?->name ?? '—' }}</td>
                        <td>
                            @if ($u->is_blocked)
                                <span class="status status-blocked">Заблокирован</span>
                                <br><small>{{ Dt::show($u->blocked_at) }}: {{ $u->blocked_reason }}</small>
                            @else
                                <span class="status status-approved">Активен</span>
                            @endif
                        </td>
                        <td>
                            @if ($u->is_blocked)
                                <form method="POST" action="{{ route('users.unblock', $u) }}" class="inline-form">
                                    @csrf
                                    <button type="submit" class="btn btn-light btn-small">Разблокировать</button>
                                </form>
                            @elseif (! $u->isAdmin() && $u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.block', $u) }}" class="inline-form">
                                    @csrf
                                    <label class="sr-only" for="reason-{{ $u->id }}">Причина блокировки {{ $u->name }}</label>
                                    <input type="text" id="reason-{{ $u->id }}" name="reason" placeholder="Причина (от 10 символов)" maxlength="500">
                                    <button type="submit" class="btn btn-danger btn-small">Заблокировать</button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    @endif
</section>
@endsection