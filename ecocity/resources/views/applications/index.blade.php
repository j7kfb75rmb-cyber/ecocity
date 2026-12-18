@extends('layouts.app')
@section('title', 'Заявки волонтёров — EcoCity')
@section('description', 'Заявки волонтёров EcoCity: рассмотрение, фильтры и экспорт.')
@section('content')
@php use App\Support\Dt; use App\Support\Phone; @endphp
<section class="container page">
    <div class="head-row">
        <h1>Заявки волонтёров</h1>
        <a class="btn btn-light" href="{{ route('applications.export', request()->query()) }}">Экспорт в CSV</a>
    </div>

    <form method="GET" action="{{ route('applications.index') }}" class="filters card">
        <div class="field">
            <label for="q">Поиск по имени и e-mail</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}">
            @error('q') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="status">Статус</label>
            <select id="status" name="status">
                <option value="">Любой статус</option>
                @foreach (\App\Enums\VolunteerApplicationStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="format">Формат участия</label>
            <select id="format" name="format">
                <option value="">Любой формат</option>
                @foreach (\App\Enums\ParticipationFormat::cases() as $f)
                    <option value="{{ $f->value }}" @selected(request('format') === $f->value)>{{ $f->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn">Применить</button>
            <a href="{{ route('applications.index') }}">Сбросить</a>
        </div>
    </form>

    @if ($applications->isEmpty())
        <p class="empty">Заявок не найдено.</p>
    @else
        <p>Найдено: {{ $applications->total() }}</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">№</th><th scope="col">Подана</th><th scope="col">Заявитель</th>
                        <th scope="col">Формат</th><th scope="col">Направление</th><th scope="col">Статус</th><th scope="col"><span class="sr-only">Действие</span></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($applications as $a)
                    <tr>
                        <td>{{ $a->id }}</td>
                        <td>{{ Dt::show($a->created_at) }}</td>
                        <td>{{ $a->name }}<br><small>{{ $a->email }}, {{ Phone::format($a->phone) }}</small></td>
                        <td>{{ $a->participation_format->label() }}@if ($a->team_name)<br><small>«{{ $a->team_name }}»</small>@endif</td>
                        <td>{{ $a->direction?->name }}</td>
                        <td><span class="status status-{{ $a->status->value }}">{{ $a->status->label() }}</span></td>
                        <td><a href="{{ route('applications.show', $a) }}">Открыть<span class="sr-only"> заявку №{{ $a->id }}</span></a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $applications->links() }}
    @endif
</section>
@endsection