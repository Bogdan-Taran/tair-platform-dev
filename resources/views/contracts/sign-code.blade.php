@extends('layouts.contracts')
@section('title', 'Подписание договора')
@section('content')
<section class="ct-panel">
    <p class="ct-muted">Проверьте заполненный договор перед подтверждением.</p>
    @include('contracts.paper', ['name' => $version->name, 'meta' => 'Версия '.$version->version_no, 'body' => $text])
    <div class="ct-actions"><button class="ct-btn ct-btn--primary" type="button" data-dialog="sign-code">Подтвердить подпись</button></div>
</section>
<x-contract-dialog id="sign-code" title="Подтверждение подписи" :open="true">
    <div class="ct-form">
        <p class="ct-muted">Мы отправили шестизначный код на вашу электронную почту.</p>
        @error('consent')<p class="ct-error">{{ $message }}</p>@enderror
        <form class="ct-form" method="post" action="{{ route('contracts.sign.confirm', $version->public_link_key) }}" novalidate>
            @csrf
            @include('contracts.code-input', ['id' => 'sign-confirm-code'])
            <div><button class="ct-link" type="submit" form="sign-resend">Отправить код ещё раз</button></div>
            <button class="ct-btn ct-btn--primary" type="submit">Подтвердить</button>
        </form>
        <form id="sign-resend" method="post" action="{{ route('contracts.sign.resend', $version->public_link_key) }}">@csrf</form>
        <a class="ct-link" href="{{ route('contracts.sign', $version->public_link_key) }}">Изменить данные</a>
    </div>
</x-contract-dialog>
@endsection
