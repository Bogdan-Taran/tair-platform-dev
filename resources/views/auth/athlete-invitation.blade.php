@extends('layouts.auth')

@section('title', 'Передача карточки — ТАИР')

@section('auth-content')
    <section class="account-form contracts-auth">
        <h1>Получение карточки спортсмена</h1>
        <p>Карточка будет доступна в вашем кабинете вместе с измерениями и расписанием.</p>
        @include('components.form-feedback')
        <form method="post" action="{{ route('athlete-invitation.accept', $token) }}">
            @csrf
            <label><input type="checkbox" name="agreement" value="1" required> {{ $representativeClaim ? 'Подтверждаю, что являюсь законным представителем ребёнка, и даю согласие на обработку его данных в карточке' : 'Подтверждаю получение доступа к своей карточке' }}</label>
            <button>Получить доступ</button>
        </form>
    </section>
@endsection
