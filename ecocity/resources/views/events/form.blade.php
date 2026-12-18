@extends('layouts.app')
@section('title', ($event ? 'Редактирование мероприятия' : 'Новое мероприятие').' — EcoCity')
@section('description', 'Форма создания и редактирования экологического мероприятия EcoCity.')
@section('content')
@php
    use App\Enums\EventStatus;
    use App\Support\Dt;
    $locked = $event && in_array($event->status, [EventStatus::RegistrationClosed, EventStatus::Completed, EventStatus::Cancelled], true);
@endphp
<section class="container narrow page">
    <h1>{{ $event ? 'Редактирование мероприятия' : 'Новое мероприятие' }}</h1>

    @if ($locked)
        <p class="flash flash-ok" role="status">В текущем статусе нельзя изменить дату, время проведения и лимит участников.</p>
    @endif

    <form method="POST" enctype="multipart/form-data" class="form"
          action="{{ $event ? route('events.update', $event) : route('events.store') }}">
        @csrf
        @if ($event)
            @method('PUT')
            <input type="hidden" name="version" value="{{ $event->version }}">
        @endif

        <x-field name="title" label="Название *" :value="$event?->title" hint="От 5 до 150 символов" />

        <div class="field">
            <label for="direction_id">Направление деятельности *</label>
            <select id="direction_id" name="direction_id" required @if ($errors->has('direction_id')) aria-invalid="true" aria-describedby="direction_id-error" @endif>
                <option value="">— выберите направление —</option>
                @foreach ($directions as $d)
                    <option value="{{ $d->id }}" @selected((string) old('direction_id', $event?->direction_id) === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
            @error('direction_id') <p class="error" id="direction_id-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="description">Описание *</label>
            <textarea id="description" name="description" rows="8" required
                      @if ($errors->has('description')) aria-invalid="true" aria-describedby="description-error" @endif>{{ old('description', $event?->description) }}</textarea>
            <p class="hint">От 50 до 10000 символов.</p>
            @error('description') <p class="error" id="description-error">{{ $message }}</p> @enderror
        </div>

        <x-field name="starts_at" type="datetime-local" label="Дата и время начала *" :value="Dt::toInput($event?->starts_at)" :readonly="$locked" />
        <x-field name="ends_at" type="datetime-local" label="Дата и время окончания *" :value="Dt::toInput($event?->ends_at)" :readonly="$locked" hint="Позже начала, не более 12 часов" />
        <x-field name="address" label="Адрес места проведения *" :value="$event?->address" />
        <x-field name="max_participants" type="number" label="Максимальное количество участников *" :value="$event?->max_participants"
                 :readonly="$locked" min="{{ config('ecocity.min_team_size') }}" max="1000" />
        <x-field name="registration_starts_at" type="datetime-local" label="Начало регистрации *" :value="Dt::toInput($event?->registration_starts_at)" />
        <x-field name="registration_ends_at" type="datetime-local" label="Окончание регистрации *" :value="Dt::toInput($event?->registration_ends_at)" hint="Не раньше начала регистрации и не позже начала мероприятия" />

        <div class="field">
            <label for="image">Изображение</label>
            @if ($event?->image_path)
                <img class="rounded" src="{{ $event->imageUrl() }}" alt="Текущее изображение мероприятия" width="400" height="225">
            @endif
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                   @if ($errors->has('image')) aria-invalid="true" aria-describedby="image-error" @endif>
            <p class="hint">JPEG, PNG или WebP, не более 2 МБ, не менее 800×450 пикселей. Изображение будет обрезано до формата 16:9.</p>
            @error('image') <p class="error" id="image-error">{{ $message }}</p> @enderror
        </div>

        @if ($event?->image_path)
            <div class="check">
                <input type="checkbox" id="remove_image" name="remove_image" value="1" @checked(old('remove_image'))>
                <label for="remove_image">Удалить изображение</label>
            </div>
        @endif

        <button type="submit" class="btn">{{ $event ? 'Сохранить' : 'Создать мероприятие' }}</button>
    </form>
</section>
@endsection