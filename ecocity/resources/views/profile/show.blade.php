@extends('layouts.app')
@section('title', 'Профиль — EcoCity')
@section('description', 'Ваш профиль в EcoCity: личные данные, команда и участие в мероприятиях.')
@section('content')
@php
    use App\Support\Dt;
    $team = $user->membership?->team;
    $app = $user->volunteerApplication;
@endphp
<section class="container page">
    <h1>Профиль</h1>

    <div class="grid-2">
        <div class="card">
            <h2>Мои данные</h2>
            <dl class="dl">
                <dt>Имя</dt><dd>{{ $user->name }}</dd>
                <dt>Телефон</dt><dd>{{ $user->phone_formatted }}</dd>
                <dt>Электронная почта</dt><dd>{{ $user->email }}</dd>
                <dt>Дата регистрации</dt><dd>{{ Dt::show($user->created_at) }}</dd>
                <dt>Команда</dt>
                <dd>
                    @if ($team)
                        <a href="{{ url('/teams/'.$team->id) }}">{{ $team->name }}</a>
                        @if ($team->captain_id === $user->id) <strong>(Капитан)</strong> @endif
                    @else
                        не состоите в команде
                    @endif
                </dd>
                @if ($app)
                    <dt>Предпочтения</dt>
                    <dd>{{ $app->direction->name }}; {{ implode(', ', $app->convenient_times_labels) }}</dd>
                @endif
            </dl>
            <p><a href="{{ route('profile.password') }}">Сменить пароль</a></p>
        </div>

        <div class="card">
            <h2>Редактировать данные</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="form">
                @csrf
                @method('PUT')
                <x-field name="name" label="Имя" :value="$user->name" autocomplete="name" />
                <x-field name="phone" label="Номер телефона" type="tel" :value="$user->phone_formatted" autocomplete="tel" />
                <x-field name="email" label="Электронная почта" type="email" :value="$user->email" autocomplete="email" />
                <button type="submit" class="btn">Сохранить</button>
            </form>
        </div>
    </div>

    <div class="card">
        <h2>Мои мероприятия</h2>
        <p>Раздел появится после реализации регистрации команд.</p>
    </div>
</section>
@endsection