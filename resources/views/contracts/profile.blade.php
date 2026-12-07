@extends('layouts.contracts')
@section('title', 'Мой профиль')
@section('content')
<section class="ct-panel ct-panel--profile">
    <div class="ct-card-heading">
        <h2>{{ $user->fullName() }}</h2>
        <button type="button" class="ct-icon ct-edit-desktop" data-dialog="profile-edit" aria-label="Редактировать профиль">
            <img src="{{ asset('frontend/src/assets/icons/edit-icon.svg') }}" alt="">
        </button>
    </div>
    <dl class="ct-facts">
        <dt>Дата регистрации</dt><dd>{{ $user->created_at->translatedFormat('j F Y') }} г.</dd>
        <dt>Дата рождения</dt><dd>{{ $user->birth_date ? $user->birth_date->translatedFormat('j F Y').' г.' : 'Не указана' }}</dd>
        <dt>Электронная почта</dt><dd>{{ $user->email ?: 'Не указана' }}</dd>
        <dt>Телефон</dt><dd>{{ $user->phone ?: 'Не указан' }}</dd>
    </dl>
    <div class="ct-actions ct-edit-mobile">
        <button type="button" class="ct-btn" data-dialog="profile-edit">Редактировать</button>
    </div>
    @if($emailFlow)
        <div class="ct-actions"><button type="button" class="ct-btn ct-btn--primary" data-dialog="profile-email">Подтвердить почту</button></div>
    @endif
</section>
<x-contract-dialog id="profile-edit" title="Редактирование профиля" :open="!$emailFlow && $errors->any()">
    <form class="ct-form" method="post" action="{{ route('profile.update') }}" novalidate>
        @csrf @method('PATCH')
        <x-contract-field name="full_name" label="ФИО" :value="$user->fullName()" autocomplete="name" />
        <x-contract-field name="birth_date" label="Дата рождения" :value="$user->birth_date?->format('d.m.Y')" placeholder="ДД.ММ.ГГГГ" inputmode="numeric" data-date />
        <x-contract-field name="email" label="Электронная почта" type="email" :value="$user->email" autocomplete="email" />
        <x-contract-field name="phone" label="Телефон" type="tel" :value="$user->phone" autocomplete="tel" />
        @error('code')<span class="ct-error">{{ $message }}</span>@enderror
        <div class="ct-actions">
            <button type="submit" class="ct-btn ct-btn--primary">Сохранить</button>
            <button type="button" class="ct-btn" data-close-dialog>Отмена</button>
        </div>
    </form>
</x-contract-dialog>
@if($emailFlow)
    <x-contract-dialog id="profile-email" title="Подтверждение электронной почты" :open="true">
        <div class="ct-stack">
            <p class="ct-muted">Введите код, который мы отправили на {{ $emailFlow['email'] }}.</p>
            <form class="ct-form" method="post" action="{{ route('profile.email.confirm') }}" novalidate>
                @csrf
                @include('contracts.code-input', ['id' => 'profile-code'])
                <div class="ct-actions"><button class="ct-btn ct-btn--primary">Подтвердить</button></div>
            </form>
            <form method="post" action="{{ route('profile.email.resend') }}">@csrf <button class="ct-link">Отправить код ещё раз</button></form>
            <form method="post" action="{{ route('profile.email.cancel') }}">@csrf @method('DELETE') <button class="ct-link">Отменить смену почты</button></form>
        </div>
    </x-contract-dialog>
@endif
@endsection
