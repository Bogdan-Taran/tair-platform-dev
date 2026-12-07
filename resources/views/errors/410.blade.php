@extends('layouts.contracts')
@section('title', 'Договор недоступен')
@section('content')
<section class="ct-panel">
    <p>Договор по этой ссылке недоступен для подписания. Попросите администратора клуба прислать актуальную ссылку.</p>
    <div><a class="ct-btn" href="{{ auth()->check() ? route('documents') : route('index') }}">Вернуться</a></div>
</section>
@endsection
