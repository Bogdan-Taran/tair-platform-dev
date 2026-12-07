@extends('layouts.contracts')
@section('title', 'Подписание договора')
@section('content')
<section class="ct-panel">
    <p>Договор № {{ $contract->contract_no }} подписан {{ $contract->signed_at->format('d.m.Y') }}.</p>
    <div><a class="ct-btn" href="{{ route('documents.show', $contract) }}">Открыть договор</a></div>
</section>
<x-contract-dialog id="sign-success" title="Договор успешно подписан" :open="true" :back="route('documents.show', $contract)">
    <p class="ct-muted">Вы можете скачать договор в личном кабинете «ТАИР.Договоры», в разделе «Документы».
        @guest Вы можете войти в личный кабинет по телефону или почте. @endguest
    </p>
    <div class="ct-actions">
        <a class="ct-btn ct-btn--primary" href="{{ route('documents.pdf', $contract) }}">Скачать</a>
        <a class="ct-btn" href="{{ auth()->check() ? route('documents') : route('login') }}">{{ auth()->check() ? 'Документы' : 'Войти в кабинет' }}</a>
    </div>
</x-contract-dialog>
@endsection
