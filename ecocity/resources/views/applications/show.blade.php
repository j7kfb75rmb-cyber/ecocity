@extends('layouts.app')
@section('title', 'Заявка №'.$application->id.' — EcoCity')
@section('description', 'Рассмотрение заявки волонтёра EcoCity.')
@section('content')
@php
    use App\Enums\VolunteerApplicationStatus;
    use App\Support\Dt;
    use App\Support\Phone;
@endphp
<section class="container narrow page">
    <div class="head-row">
        <h1>Заявка №{{ $application->id }}</h1>
        <span class="status status-{{ $application->status->value }}">{{ $application->status->label() }}</span>
    </div>
    <p><a href="{{ route('applications.index') }}">← Ко всем заявкам</a></p>

    <dl class="dl card">
        <dt>Имя</dt><dd>{{ $application->name }}</dd>
        <dt>Электронная почта</dt><dd>{{ $application->email }}</dd>
        <dt>Телефон</dt><dd>{{ Phone::format($application->phone) }}</dd>
        <dt>Формат участия</dt><dd>{{ $application->participation_format->label() }}</dd>
        @if ($application->team_name)
            <dt>Название команды</dt><dd>{{ $application->team_name }}</dd>
        @endif
        <dt>Направление</dt><dd>{{ $application->direction?->name }}</dd>
        <dt>Удобное время</dt><dd>{{ implode(', ', $application->convenient_times_labels) }}</dd>
        <dt>Комментарий</dt><dd class="pre">{{ $application->comment ?: '—' }}</dd>
        <dt>Подана</dt><dd>{{ Dt::show($application->created_at) }}</dd>
        @if ($application->reviewed_at)
            <dt>Рассмотрена</dt><dd>{{ Dt::show($application->reviewed_at) }}@if ($reviewer), {{ $reviewer->name }}@endif</dd>
        @endif
        @if ($application->reject_reason)
            <dt>Причина отклонения</dt><dd class="pre">{{ $application->reject_reason }}</dd>
        @endif
        @if ($createdUser)
            <dt>Учётная запись</dt><dd>{{ $createdUser->name }} ({{ $createdUser->email }})</dd>
        @endif
    </dl>

    @if ($application->status === VolunteerApplicationStatus::Pending)
        <div class="card">
            <h2>Одобрить</h2>
            <p>Будет создана учётная запись с временным паролем. Пароль появится на этой странице один раз.</p>
            <form method="POST" action="{{ route('applications.approve', $application) }}">
                @csrf
                <button type="submit" class="btn">Одобрить и создать учётную запись</button>
            </form>
        </div>

        <div class="card">
            <h2>Отклонить</h2>
            <form method="POST" action="{{ route('applications.reject', $application) }}" class="form">
                @csrf
                <div class="field">
                    <label for="reason">Причина отклонения (не менее 10 символов)</label>
                    <textarea id="reason" name="reason" rows="3" maxlength="1000" required>{{ old('reason') }}</textarea>
                </div>
                <button type="submit" class="btn btn-danger">Отклонить заявку</button>
            </form>
        </div>
    @endif
</section>
@endsection