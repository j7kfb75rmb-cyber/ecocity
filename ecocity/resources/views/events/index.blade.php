@extends('layouts.app')
@section('title', 'Экологические мероприятия — EcoCity')
@section('description', 'Календарь экологических мероприятий EcoCity в Астане: уборка парков и берегов, озеленение. Фильтры по направлению, дате и свободным местам.')
@section('content')
<section class="container page">
    <div class="head-row">
        <h1>Экологические мероприятия</h1>
        @can('create', \App\Models\Event::class)
            <a class="btn" href="{{ route('events.create') }}">Создать мероприятие</a>
        @endcan
    </div>
    <p>Выберите мероприятие, соберите команду и примите участие в заботе о городе.</p>

    <form method="GET" action="{{ route('events.index') }}" class="filters card">
        <div class="field">
            <label for="q">Поиск по названию и адресу</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}">
            @error('q') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="direction">Направление</label>
            <select id="direction" name="direction">
                <option value="">Все направления</option>
                @foreach ($directions as $d)
                    <option value="{{ $d->id }}" @selected((string) request('direction') === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status">Статус</label>
            <select id="status" name="status">
                <option value="">Любой статус</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="from">Проведение с</label>
            <input id="from" type="date" name="from" value="{{ request('from') }}">
            @error('from') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="to">Проведение по</label>
            <input id="to" type="date" name="to" value="{{ request('to') }}">
            @error('to') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="sort">Сортировка</label>
            <select id="sort" name="sort">
                <option value="date" @selected(request('sort', 'date') === 'date')>По дате проведения</option>
                <option value="free" @selected(request('sort') === 'free')>По количеству свободных мест</option>
            </select>
        </div>
        <div class="check">
            <input type="checkbox" id="free" name="free" value="1" @checked(request()->boolean('free'))>
            <label for="free">Только со свободными местами</label>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn">Применить</button>
            <a href="{{ route('events.index') }}">Сбросить</a>
        </div>
    </form>

    @if ($events->isEmpty())
        <p class="empty">Мероприятия не найдены. Измените условия поиска.</p>
    @else
        <div class="grid-3">
            @foreach ($events as $event)
                <x-event-card :event="$event" :level="2" :registration="$teamStatuses[$event->id] ?? null" />
            @endforeach
        </div>
        {{ $events->links() }}
    @endif
</section>
@endsection