@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>{{ $child->lastname }} {{ $child->firstname }} {{ $child->patronymic }}</h1>
        @include('components.form-feedback')
        <p>Дата рождения {{ \Illuminate\Support\Carbon::parse($child->birthdate)->format('d.m.Y') }}</p>
        <h2>Расписание</h2>
        @include('components.group-lessons', ['lessons' => $child->currentEnrollment?->trainingGroup->lessons ?? []])
        @include('components.athlete-measurements')
        <a href="{{ route('coach.athletes') }}">К списку спортсменов</a>
    </main>
@endsection
