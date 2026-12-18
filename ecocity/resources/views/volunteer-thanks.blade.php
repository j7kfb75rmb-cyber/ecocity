@extends('layouts.app')
@section('title', 'Заявка принята — EcoCity')
@section('description', 'Ваша предварительная заявка волонтёра принята и будет рассмотрена администратором EcoCity.')
@section('content')
<section class="container narrow page">
    <h1>Спасибо! Заявка принята</h1>
    <p>Номер вашей заявки: <strong>№{{ $id }}</strong>. Администратор рассмотрит её, и мы сообщим о результате по электронной почте.</p>
    <a class="btn" href="{{ url('/') }}">На главную</a>
</section>
@endsection