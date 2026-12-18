@extends('layouts.app')
@section('title', 'Команды — EcoCity')
@section('description', 'Команды волонтёров EcoCity: найдите команду по названию, проверьте свободные места и подайте заявку на вступление.')
@section('content')
<section class="container page">
    <div class="head-row">
        <h1>Команды</h1>
        @can('create', \App\Models\Team::class)
            <a class="btn" href="{{ route('teams.create') }}">Создать команду</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('teams.index') }}" class="filters card">
        <div class="field">
            <label for="q">Поиск по названию</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}">
        </div>
        <div class="field">
            <label for="sort">Сортировка</label>
            <select id="sort" name="sort">
                <option value="name" @selected(request('sort', 'name') === 'name')>По названию</option>
                <option value="members" @selected(request('sort') === 'members')>По количеству участников</option>
            </select>
        </div>
        <div class="field">
            <label for="dir">Порядок</label>
            <select id="dir" name="dir">
                <option value="asc" @selected(request('dir', 'asc') === 'asc')>По возрастанию</option>
                <option value="desc" @selected(request('dir') === 'desc')>По убыванию</option>
            </select>
        </div>
        <div class="check">
            <input type="checkbox" id="free" name="free" value="1" @checked(request()->boolean('free'))>
            <label for="free">Есть свободные места</label>
        </div>
        @if (auth()->user()->isAdmin())
            <div class="check">
                <input type="checkbox" id="disbanded" name="disbanded" value="1" @checked(request()->boolean('disbanded'))>
                <label for="disbanded">Показывать расформированные</label>
            </div>
        @endif
        <div class="filter-actions">
            <button type="submit" class="btn">Применить</button>
            <a href="{{ route('teams.index') }}">Сбросить</a>
        </div>
    </form>

    @if ($teams->isEmpty())
        <p class="empty">Команды не найдены. Измените условия поиска.</p>
    @else
        <div class="grid-3">
            @foreach ($teams as $team)
                <article class="card team-card">
                    <h2><a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a></h2>
                    @if ($team->isDisbanded())
                        <p><span class="status status-cancelled">Расформирована</span></p>
                    @endif
                    <dl class="dl">
                        <dt>Капитан</dt><dd>{{ $team->captain->name }}</dd>
                        <dt>Участников</dt><dd>{{ $team->members_count }} из {{ config('ecocity.max_team_size') }}</dd>
                        <dt>Мероприятий</dt><dd>{{ $team->confirmed_count }}</dd>
                    </dl>
                </article>
            @endforeach
        </div>
        {{ $teams->links() }}
    @endif
</section>
@endsection
