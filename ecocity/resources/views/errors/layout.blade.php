@extends('layouts.app')
@section('title', $code.' — '.$title.' — EcoCity')
@section('description', $text)
@section('content')
<section class="container narrow page error-page">
    <p class="error-code">{{ $code }}</p>
    <h1>{{ $title }}</h1>
    <p>{{ $text }}</p>
    <a class="btn" href="{{ url('/') }}">Вернуться на главную</a>
</section>
@endsection