<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'EcoCity')</title>
    <meta name="description" content="@yield('description', 'EcoCity — волонтёрские экологические мероприятия в Астане. Объединяйтесь в команды и делайте город чище.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'EcoCity')">
    <meta property="og:description" content="@yield('description', 'EcoCity — волонтёрские экологические мероприятия в Астане.')">
    <meta property="og:image" content="@yield('og_image', asset('media/images/hero.jpg'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="icon" href="{{ asset('media/logo/ecocity-emblem.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    $is = fn (string $pattern) => request()->is($pattern);
    $nav = [['Главная', '/', $is('/'), null], ['О компании', '/about', $is('about'), null], ['Мероприятия', '/events', $is('events*'), null]];

    if (! auth()->check()) {
        $nav[] = ['Как стать волонтёром', '/volunteer', $is('volunteer*'), null];
        $nav[] = ['Вход', '/login', $is('login'), null];
        $nav[] = ['Регистрация', '/register', $is('register'), null];
    } elseif (auth()->user()->isAdmin()) {
        $nav[] = ['Команды', '/teams', $is('teams*'), null];
        $nav[] = ['Пользователи', '/users', $is('users*'), null];
        $nav[] = ['Заявки волонтёров', '/applications', $is('applications*'), $navPending];
        $nav[] = ['Отчёты', '/reports', $is('reports*'), null];
        $nav[] = ['Журнал', '/audit', $is('audit*'), null];
        $nav[] = ['Уведомления', '/notifications', $is('notifications*'), $navUnread];
        $nav[] = ['Профиль', '/profile', $is('profile*'), null];
    } else {
        $nav[] = ['Команды', '/teams', $is('teams*') && ! ($navTeamId && $is('teams/'.$navTeamId)), null];
        if ($navTeamId) {
            $nav[] = ['Моя команда', '/teams/'.$navTeamId, $is('teams/'.$navTeamId.'*'), null];
        }
        $nav[] = ['Уведомления', '/notifications', $is('notifications*'), $navUnread];
        $nav[] = ['Профиль', '/profile', $is('profile*'), null];
    }
@endphp

<a class="skip-link" href="#content">Перейти к содержимому</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ url('/') }}">
            <img src="{{ asset('media/logo/ecocity-logo.svg') }}" alt="EcoCity — главная страница" width="160" height="48">
        </a>

        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="burger">Меню</label>

        <nav class="nav" aria-label="Основная навигация">
            <ul>
                @foreach ($nav as [$label, $path, $active, $badge])
                    <li>
                        <a href="{{ url($path) }}" @if ($active) aria-current="page" class="is-active" @endif>
                            {{ $label }}@if ($badge) <span class="badge" aria-label="{{ $badge }}">{{ $badge }}</span>@endif
                        </a>
                    </li>
                @endforeach
                @auth
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-button">Выход</button>
                        </form>
                    </li>
                @endauth
            </ul>
        </nav>
    </div>
</header>

<main id="content" tabindex="-1">
    <div class="container">
        @if (session('status'))
            <p class="flash flash-ok" role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="flash flash-error" role="alert">{{ session('error') }}</p>
        @endif
        @error('action')
            <p class="flash flash-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h2>EcoCity</h2>
            <p>Чистый город начинается с тебя</p>
            <address>
                г. Астана, ул. Кенесары, 40, офис 12<br>
                <a href="tel:+77172551234">+7 (7172) 55-12-34</a><br>
                <a href="mailto:info@ecocity.kz">info@ecocity.kz</a>
            </address>
        </div>
        <div>
            <h2>Разделы</h2>
            <ul>
                <li><a href="{{ url('/about') }}">О компании</a></li>
                <li><a href="{{ url('/events') }}">Мероприятия</a></li>
                <li><a href="{{ url('/volunteer') }}">Как стать волонтёром</a></li>
            </ul>
        </div>
        <div>
            <h2>Мы в соцсетях</h2>
            <ul>
                <li><a href="#">Instagram</a></li>
                <li><a href="#">Telegram</a></li>
                <li><a href="#">YouTube</a></li>
            </ul>
        </div>
    </div>
    <p class="container copyright">© {{ now()->year }} EcoCity. Все права защищены.</p>
</footer>
</body>
</html>