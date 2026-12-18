@extends('layouts.app')
@section('title', ($team ? 'Редактирование команды' : 'Создание команды').' — EcoCity')
@section('description', 'Форма команды волонтёров EcoCity: название и описание.')
@section('content')
<section class="container narrow page">
    <h1>{{ $team ? 'Редактирование команды' : 'Создание команды' }}</h1>
    <form method="POST" action="{{ $team ? route('teams.update', $team) : route('teams.store') }}" class="form">
        @csrf
        @if ($team) @method('PUT') @endif

        <x-field name="name" label="Название *" :value="$team?->name" hint="От 3 до 50 символов. Название должно быть уникальным среди действующих команд." />

        <div class="field">
            <label for="description">Описание</label>
            <textarea id="description" name="description" rows="6" maxlength="2000"
                      @if ($errors->has('description')) aria-invalid="true" aria-describedby="description-error" @endif>{{ old('description', $team?->description) }}</textarea>
            <p class="hint">До 2000 символов.</p>
            @error('description')
                <p class="error" id="description-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="btn">{{ $team ? 'Сохранить' : 'Создать команду' }}</button>
    </form>
</section>
@endsection