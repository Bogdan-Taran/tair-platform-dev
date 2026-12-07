@extends('layouts.contracts')
@section('title', 'Подписанный документ')
@section('content')
<section class="ct-panel">
    <div class="ct-actions"><x-contract-status :status="$status" /></div>
    @include('contracts.paper', ['name' => $title, 'meta' => implode(' / ', array_filter([$number ? '№ '.$number : null, 'Версия '.$versionNo, \App\Support\ContractText::date($signedAt)])), 'body' => $body])
    <dl class="ct-facts">
        <dt>Подписант</dt><dd>{{ $signer }}</dd>
        <dt>Спортсмен</dt><dd>{{ $athlete }}</dd>
        @if($expiresAt)<dt>Действует до</dt><dd>{{ \App\Support\ContractText::date($expiresAt) }}</dd>@endif
    </dl>
    <div class="ct-actions">
        <a class="ct-btn ct-btn--primary" href="{{ $download }}">Скачать PDF</a>
        <a class="ct-btn" href="{{ route(auth()->user()?->isAdmin() ? 'admin.documents' : (auth()->check() ? 'documents' : 'index')) }}">Назад</a>
    </div>
</section>
@endsection
