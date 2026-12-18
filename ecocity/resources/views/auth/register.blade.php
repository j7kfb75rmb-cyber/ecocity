@extends('layouts.app')
@section('title', 'Регистрация — EcoCity')
@section('description', 'Создайте учётную запись EcoCity, чтобы вступить в команду волонтёров и участвовать в экологических мероприятиях.')
@section('content')
<section class="container narrow page">
    <h1>Регистрация</h1>
    <form method="POST" action="{{ route('register') }}" class="form">
        @csrf
        <x-field name="name" label="Имя" autocomplete="name" />
        <x-field name="phone" label="Номер телефона" type="tel" autocomplete="tel" hint="Например: +7 (701) 123-45-67 или 87011234567" />
        <x-field name="email" label="Электронная почта" type="email" autocomplete="email" />
        <x-field name="password" label="Пароль" type="password" autocomplete="new-password" hint="Не менее 8 символов, минимум одна буква и одна цифра" />
        <x-field name="password_confirmation" label="Подтверждение пароля" type="password" autocomplete="new-password" />
        <button type="submit" class="btn">Зарегистрироваться</button>
    </form>
    <p>Уже есть учётная запись? <a href="{{ route('login') }}">Войти</a></p>
</section>
@endsection