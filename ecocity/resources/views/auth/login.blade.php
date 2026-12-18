@extends('layouts.app')
@section('title', 'Вход — EcoCity')
@section('description', 'Вход в личный кабинет EcoCity: управляйте командой и участием в экологических мероприятиях.')
@section('content')
<section class="container narrow page">
    <h1>Вход</h1>
    <form method="POST" action="{{ route('login') }}" class="form">
        @csrf
        <x-field name="email" label="Электронная почта" type="email" autocomplete="email" />
        <x-field name="password" label="Пароль" type="password" autocomplete="current-password" />
        <div class="check">
            <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
            <label for="remember">Запомнить меня</label>
        </div>
        <button type="submit" class="btn">Войти</button>
    </form>
    <p>Нет учётной записи? <a href="{{ route('register') }}">Зарегистрироваться</a></p>
</section>
@endsection