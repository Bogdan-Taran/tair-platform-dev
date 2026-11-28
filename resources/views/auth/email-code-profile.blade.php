@extends('layouts.auth')

@section('title', 'Создание аккаунта — ТАИР')

@section('auth-content')
    <section class="account-form contracts-auth">
        <h1>Создание аккаунта</h1>
        <p>Email {{ $email }} подтверждён.</p>
        @include('components.form-feedback')
        <form method="post" action="{{ route('email-code.register') }}">
            @csrf
            @foreach(['lastname' => 'Фамилия', 'firstname' => 'Имя', 'patronymic' => 'Отчество'] as $field => $label)
                <label for="{{ $field }}">{{ $label }}</label>
                <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" maxlength="255" @required($field !== 'patronymic')>
            @endforeach
            <label for="birthdate">Дата рождения</label>
            <input id="birthdate" type="date" name="birthdate" value="{{ old('birthdate') }}" max="{{ \App\Models\Child::majorityCutoff() }}" required>
            <label><input type="checkbox" name="personal_data_agreement" value="1" required> Согласен на обработку персональных данных для создания и обслуживания аккаунта</label>
            <button>Создать аккаунт</button>
        </form>
    </section>
@endsection
