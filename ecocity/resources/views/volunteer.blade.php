@extends('layouts.app')
@section('title', 'Как стать волонтёром — EcoCity')
@section('description', 'Пять шагов, чтобы присоединиться к волонтёрам EcoCity: подайте заявку, найдите команду и выберите экологическое мероприятие.')
@section('og_image', asset('media/images/volunteer.jpg'))
@section('content')
<section class="container page">
    <h1>Как стать волонтёром</h1>
    <p class="lead">Присоединиться к сообществу EcoCity просто — достаточно пяти шагов.</p>

    <h2>Инструкция для волонтёров</h2>
    <ol class="steps">
        <li><strong>Познакомьтесь с EcoCity</strong> — изучите наши направления деятельности и принципы.</li>
        <li><strong>Подайте предварительную заявку</strong> — заполните форму на этой странице (или сразу зарегистрируйтесь на платформе).</li>
        <li><strong>Создайте команду или вступите в существующую</strong> — вместе с друзьями, коллегами или однокурсниками.</li>
        <li><strong>Выберите подходящее мероприятие</strong> — в удобное время и в удобном районе.</li>
        <li><strong>Примите участие в составе команды</strong> — инвентарь и инструктаж по безопасности мы обеспечим.</li>
    </ol>

    @auth
        <div class="card">
            <h2>Вы уже участник сообщества</h2>
            <p>Подавать предварительную заявку не нужно. Найдите команду или создайте свою.</p>
            <a class="btn" href="{{ url('/teams') }}">Перейти к командам</a>
        </div>
    @else
        <h2 id="form-title">Предварительная регистрация волонтёра</h2>
        <p>Поля, отмеченные звёздочкой (*), обязательны для заполнения.</p>

        @if ($errors->first('email') === __('ecocity.volunteer_email_exists'))
            <p class="flash flash-error" role="alert">{{ __('ecocity.volunteer_email_exists') }} <a href="{{ route('login') }}">Перейти на страницу входа</a></p>
        @endif

        <form method="POST" action="{{ route('volunteer.store') }}" class="form card" aria-labelledby="form-title">
            @csrf

            <div class="hp" aria-hidden="true">
                <label for="website">Не заполняйте это поле</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <x-field name="name" label="Имя и фамилия *" autocomplete="name" hint="Например: Айгерим Садыкова" />
            <x-field name="email" label="Электронная почта *" type="email" autocomplete="email" hint="name@example.com" />
            <x-field name="phone" label="Номер телефона *" type="tel" autocomplete="tel" hint="+7 (700) 000-00-00" />

            <fieldset class="field choice-group">
                <legend>Формат участия *</legend>
                @foreach (\App\Enums\ParticipationFormat::cases() as $format)
                    <label class="choice">
                        <input type="radio" name="participation_format" value="{{ $format->value }}"
                               @checked(old('participation_format') === $format->value) required
                               @if ($errors->has('participation_format')) aria-describedby="participation_format-error" @endif>
                        <span>{{ $format->label() }}</span>
                    </label>
                @endforeach
                @error('participation_format')
                    <p class="error" id="participation_format-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <x-field name="team_name" label="Название команды" :required="false" hint="Заполните, если участвуете в составе команды (при таком формате поле обязательно)" />

            <div class="field">
                <label for="direction_id">Предпочтительное направление *</label>
                <select id="direction_id" name="direction_id" required
                        @if ($errors->has('direction_id')) aria-invalid="true" aria-describedby="direction_id-error" @endif>
                    <option value="">— выберите направление —</option>
                    @foreach ($directions as $direction)
                        <option value="{{ $direction->id }}" @selected((string) old('direction_id') === (string) $direction->id)>{{ $direction->name }}</option>
                    @endforeach
                </select>
                @error('direction_id')
                    <p class="error" id="direction_id-error">{{ $message }}</p>
                @enderror
            </div>

            <fieldset class="field choice-group">
                <legend>Удобное время для участия *</legend>
                @foreach ($times as $key => $label)
                    <label class="choice">
                        <input type="checkbox" name="convenient_times[]" value="{{ $key }}"
                               @checked(in_array($key, (array) old('convenient_times', [])))
                               @if ($errors->has('convenient_times')) aria-describedby="convenient_times-error" @endif>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
                @error('convenient_times')
                    <p class="error" id="convenient_times-error">{{ $message }}</p>
                @enderror
            </fieldset>

            <div class="field">
                <label for="comment">Комментарий</label>
                <textarea id="comment" name="comment" rows="4" maxlength="1000"
                          @if ($errors->has('comment')) aria-invalid="true" aria-describedby="comment-error" @endif>{{ old('comment') }}</textarea>
                @error('comment')
                    <p class="error" id="comment-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label class="choice">
                    <input type="checkbox" name="consent" value="1" @checked(old('consent')) required
                           @if ($errors->has('consent')) aria-describedby="consent-error" @endif>
                    <span>Я согласен(на) на обработку персональных данных *</span>
                </label>
                @error('consent')
                    <p class="error" id="consent-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="btn">Отправить заявку</button>
            <p class="hint">Это предварительная заявка. После её рассмотрения координатор EcoCity свяжется с вами по электронной почте.</p>
        </form>
    @endauth
</section>
@endsection