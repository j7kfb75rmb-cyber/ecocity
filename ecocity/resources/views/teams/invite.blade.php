@extends('layouts.app')
@section('title', 'Приглашение в команду «'.$team->name.'» — EcoCity')
@section('description', 'Приглашение вступить в команду волонтёров EcoCity.')
@section('content')
<section class="container narrow page">
    <h1>Приглашение в команду</h1>
    <div class="card">
        <h2>{{ $team->name }}</h2>
        <p class="pre">{{ $team->description ?: 'Описание не указано.' }}</p>
        <dl class="dl">
            <dt>Капитан</dt><dd>{{ $team->captain->name }}</dd>
            <dt>Участников</dt><dd>{{ $membersCount }} из {{ config('ecocity.max_team_size') }}</dd>
        </dl>
    </div>

    @guest
        <p>Чтобы принять приглашение, войдите или зарегистрируйтесь — после этого вы вернётесь на эту страницу.</p>
        <p>
            <a class="btn" href="{{ route('login') }}">Войти</a>
            <a class="btn btn-light" href="{{ route('register') }}">Зарегистрироваться</a>
        </p>
    @else
        @if (auth()->user()->isAdmin())
            <p class="empty">Администратор не может вступать в команды.</p>
        @else
            <form method="POST" action="{{ route('invite.join', $token) }}">
                @csrf
                <button type="submit" class="btn">Вступить в команду</button>
            </form>
        @endif
    @endguest
</section>
@endsection