@extends('layouts.app')
@section('title', $event->title.' — EcoCity')
@section('description', \Illuminate\Support\Str::limit(strip_tags($event->description), 155, '…'))
@section('og_image', $event->imageUrl(true))
@section('content')
@php
    use App\Enums\EventStatus;
    use App\Support\Dt;
    $user = auth()->user();
@endphp
<section class="container page">
    <div class="head-row">
        <h1>{{ $event->title }}</h1>
        <span class="status status-{{ $event->status->value }}">{{ $event->status->label() }}</span>
        @if ($user?->isAdmin())
            <a class="btn btn-light" href="{{ route('events.edit', $event) }}">Редактировать</a>
        @endif
    </div>

    @if ($event->status === EventStatus::Cancelled)
        <p class="flash flash-error" role="alert"><strong>Мероприятие отменено.</strong> Причина: {{ $event->cancel_reason }}</p>
    @endif

    <div class="grid-2">
        <img class="rounded" src="{{ $event->imageUrl(true) }}" alt="{{ $event->title }}" width="1200" height="675">
        <dl class="dl card">
            <dt>Направление</dt><dd>{{ $event->direction->name }}</dd>
            <dt>Начало</dt><dd>{{ Dt::show($event->starts_at) }}</dd>
            <dt>Окончание</dt><dd>{{ Dt::show($event->ends_at) }}</dd>
            <dt>Продолжительность</dt><dd>{{ $event->duration_label }}</dd>
            <dt>Адрес</dt><dd>{{ $event->address }}</dd>
            <dt>Регистрация</dt><dd>с {{ Dt::show($event->registration_starts_at) }} до {{ Dt::show($event->registration_ends_at) }}</dd>
            <dt>Места</dt><dd>всего {{ $event->max_participants }}, занято {{ (int) $event->occupied_seats }}, свободно {{ $event->free_seats }}</dd>
            <dt>Лист ожидания</dt><dd>{{ $waitlistCount }} {{ trans_choice('{1} команда|[2,4] команды|[5,*] команд', $waitlistCount) }}</dd>
        </dl>
    </div>

    <h2>Описание</h2>
    <p class="pre">{{ $event->description }}</p>

    @include('events.partials.registration')

    <h2>Команды с подтверждённой регистрацией</h2>
    @forelse ($confirmed as $reg)
        @if ($loop->first)
            <div class="table-wrap"><table>
                <thead><tr><th scope="col">Команда</th><th scope="col">Участников</th></tr></thead>
                <tbody>
        @endif
                <tr>
                    <td>@if ($user)<a href="{{ route('teams.show', $reg->team_id) }}">{{ $reg->team->name }}</a>@else{{ $reg->team->name }}@endif</td>
                    <td>{{ $reg->team_size }}</td>
                </tr>
        @if ($loop->last)
                </tbody></table></div>
        @endif
    @empty
        <p class="empty">Подтверждённых регистраций пока нет.</p>
    @endforelse

    @if ($user?->isAdmin())
        @include('events.partials.admin')
    @endif
</section>
@endsection