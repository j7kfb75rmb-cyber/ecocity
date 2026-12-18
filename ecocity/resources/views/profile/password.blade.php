@extends('layouts.app')
@section('title', 'Смена пароля — EcoCity')
@section('description', 'Смена пароля учётной записи EcoCity.')
@section('content')
<section class="container narrow page">
    <h1>Смена пароля</h1>
    @if (auth()->user()->must_change_password)
        <p class="flash flash-ok" role="status">Вы вошли с временным паролем. Задайте новый пароль, чтобы продолжить.</p>
    @endif
    <form method="POST" action="{{ route('profile.password.update') }}" class="form">
        @csrf
        @method('PUT')
        <x-field name="current_password" label="Текущий пароль" type="password" autocomplete="current-password" />
        <x-field name="password" label="Новый пароль" type="password" autocomplete="new-password" hint="Не менее 8 символов, минимум одна буква и одна цифра" />
        <x-field name="password_confirmation" label="Подтверждение нового пароля" type="password" autocomplete="new-password" />
        <button type="submit" class="btn">Сменить пароль</button>
    </form>
</section>
@endsection