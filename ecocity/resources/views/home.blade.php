@extends('layouts.app')
@section('title', 'EcoCity — Давайте сделаем наш город чище вместе')
@section('description', 'EcoCity объединяет неравнодушных жителей Астаны: уборка парков и берегов, озеленение, командные волонтёрские мероприятия.')
@section('og_image', asset('media/images/hero.jpg'))
@section('content')

<section class="hero">
    <div class="container hero-inner">
        <h1>Давайте сделаем наш город чище вместе</h1>
        <p class="lead">EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным. Присоединяйтесь к уборкам парков, скверов и берегов — каждый час вашего времени делает городскую среду лучше.</p>
        <div class="hero-actions">
            <a class="btn btn-sun" href="{{ $cta['url'] }}">{{ $cta['label'] }}</a>
            <a class="link-light" href="{{ url('/events') }}">Посмотреть мероприятия</a>
        </div>
    </div>
</section>

<section class="container page" aria-labelledby="mission">
    <h2 id="mission">Наша миссия</h2>
    <p>Мы строим сообщество людей, которым не всё равно. Наша миссия — сделать заботу об окружающей среде ежедневной привычкой каждого жителя и сделать участие в экоинициативах простым и доступным.</p>
    <ol class="goals">
        <li>Регулярно очищать парки, скверы, улицы и берега водоёмов от мусора.</li>
        <li>Вовлекать жителей всех возрастов в экологические инициативы.</li>
        <li>Увеличивать количество зелёных зон в городе.</li>
        <li>Формировать культуру раздельного сбора отходов.</li>
    </ol>
</section>

<section class="mint">
    <div class="container page" >
        <h2>Почему стоит присоединиться</h2>
        <ul class="grid-3 benefits">
            <li class="card"><img src="{{ asset('media/icons/check.svg') }}" alt="" width="40" height="40"><h3>Реальный результат</h3><p>После первой же уборки вы увидите, как меняется ваше любимое место в городе.</p></li>
            <li class="card"><img src="{{ asset('media/icons/team.svg') }}" alt="" width="40" height="40"><h3>Новые друзья</h3><p>Работайте в команде единомышленников и знакомьтесь с людьми со схожими интересами.</p></li>
            <li class="card"><img src="{{ asset('media/icons/clock.svg') }}" alt="" width="40" height="40"><h3>Гибкий график</h3><p>Выбирайте мероприятия в будни или выходные, утром или вечером.</p></li>
            <li class="card"><img src="{{ asset('media/icons/hand-heart.svg') }}" alt="" width="40" height="40"><h3>Опыт и сертификаты</h3><p>Получайте сертификат волонтёра и подтверждённые волонтёрские часы.</p></li>
            <li class="card"><img src="{{ asset('media/icons/broom.svg') }}" alt="" width="40" height="40"><h3>Всё предоставляется</h3><p>Перчатки, мешки, инвентарь и инструктаж по безопасности выдаются на месте.</p></li>
            <li class="card"><img src="{{ asset('media/icons/sprout.svg') }}" alt="" width="40" height="40"><h3>Забота о будущем</h3><p>Вы делаете город лучше для себя, близких и будущих поколений.</p></li>
        </ul>
    </div>
</section>

<section class="container page" aria-labelledby="upcoming">
    <h2 id="upcoming">Ближайшие мероприятия</h2>
    <p>Выберите мероприятие и примите участие вместе с командой EcoCity.</p>
    @if ($events->isEmpty())
        <p class="empty">Сейчас нет запланированных мероприятий. Загляните позже — мы скоро объявим новые.</p>
    @else
        <div class="grid-3">
            @foreach ($events as $event)
                <x-event-card :event="$event" />
            @endforeach
        </div>
    @endif
    <p><a class="btn" href="{{ url('/events') }}">Все мероприятия</a></p>
</section>

<x-stats />

@guest
<section class="cta-band">
    <div class="container">
        <h2>Готовы изменить свой город к лучшему?</h2>
        <p>Заполните короткую заявку, создайте команду или вступите в существующую — и отправляйтесь на первую уборку уже в эти выходные.</p>
        <a class="btn btn-sun" href="{{ url('/volunteer') }}">Подать заявку</a>
    </div>
</section>
@endguest
@endsection