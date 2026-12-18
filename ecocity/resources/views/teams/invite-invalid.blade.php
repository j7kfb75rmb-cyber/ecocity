@extends('layouts.app')
@section('title', 'Приглашение недействительно — EcoCity')
@section('description', 'Ссылка-приглашение недействительна или срок её действия истёк.')
@section('content')
<section class="container narrow page error-page">
    <p class="error-code">404</p>
    <h1>Приглашение недействительно</h1>
    <p>{{ __('ecocity.invite_invalid') }}</p>
    <a class="btn" href="{{ url('/') }}">Вернуться на главную</a>
</section>
@endsection