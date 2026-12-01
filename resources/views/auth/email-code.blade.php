@extends('layouts.auth')

@section('title', 'Вход по email — ТАИР')

@section('auth-content')
    <section class="account-form contracts-auth">
        <h1>Вход по email</h1>
        @include('components.form-feedback')
        @if($pending)
            <p>Введите шестизначный код из письма. Он действует 10 минут.</p>
            <form method="post" action="{{ route('email-code.verify') }}">
                @csrf
                <label for="code">Код подтверждения</label>
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
                <button>Подтвердить код</button>
            </form>
        @endif
        <form method="post" action="{{ route('email-code.send') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="255" required>
            <button>{{ $pending ? 'Отправить новый код' : 'Отправить код' }}</button>
        </form>
        <p><a href="{{ route('login') }}">Вернуться ко входу</a></p>
    </section>
@endsection
