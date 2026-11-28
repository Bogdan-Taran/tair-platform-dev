@extends('layouts.auth')
@section('title', 'Вход — ТАИР')
@section('auth-content')
@include('components.auth-panel', ['mode' => 'login', 'modal' => false])
<p><a href="{{ route('email-code.create') }}">Войти по коду на email</a></p>
@endsection
