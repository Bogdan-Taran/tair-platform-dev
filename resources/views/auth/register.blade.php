@extends('layouts.auth')
@section('title', 'Регистрация — ТАИР')
@section('auth-content')
@include('components.auth-panel', ['mode' => 'register', 'modal' => false])
@if(config('auth.email_verification_required'))
<p><a href="{{ route('email-code.create') }}">Зарегистрироваться по коду на email</a></p>
@endif
@endsection
