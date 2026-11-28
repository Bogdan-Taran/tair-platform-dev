@extends('layouts.auth')
@section('title', 'Регистрация — ТАИР')
@section('auth-content')
@include('components.auth-panel', ['mode' => 'register', 'modal' => false])
<p><a href="{{ route('email-code.create') }}">Зарегистрироваться по коду на email</a></p>
@endsection
