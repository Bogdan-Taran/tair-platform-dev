@extends('layouts.contracts')
@section('title', 'Документы')
@section('content')
<section class="ct-panel">
    @foreach($available as $pending)
        <article class="ct-card ct-card--record">
            <div>
                <strong>{{ $pending['version']->name }}</strong>
                <p>Спортсмен — {{ $pending['name'] }}</p>
            </div>
            <p>Требует подписи</p>
            <x-contract-status status="pending" />
            <a class="ct-btn ct-btn--primary" href="{{ route('contracts.sign', ['key' => $pending['version']->public_link_key, 'child' => $pending['child'] ?: null]) }}">Подписать</a>
        </article>
    @endforeach
    @if($available->isEmpty())
        <p class="ct-muted">Сейчас нет договоров, требующих подписания.</p>
    @endif
    <h2>Подписанные договоры</h2>
    @forelse($signed as $record)
        <article class="ct-card ct-card--record">
            <div>
                <strong>{{ $record->name }}</strong>
                <p>Спортсмен — {{ \App\Support\ContractText::fullName($record, 'child_') ?: \App\Support\ContractText::fullName($record, 'signer_') }}</p>
            </div>
            <p>{{ \App\Support\ContractText::date($record->signed_at) }}</p>
            <x-contract-status :status="\Illuminate\Support\Carbon::parse($record->expires_at)->isPast() ? 'expired' : 'active'" />
            <a class="ct-btn" href="{{ route('documents.show', $record->id) }}">Открыть</a>
        </article>
    @empty
        <p class="ct-muted">Вы ещё не подписали ни одного договора.</p>
    @endforelse
    @if($consents->isNotEmpty())
        <h2>Согласия на обработку персональных данных</h2>
        @foreach($consents as $consent)
            <article class="ct-card ct-card--record">
                <strong>Согласие на обработку ПДн</strong>
                <p>{{ \App\Support\ContractText::date($consent->accepted_at) }}</p>
                <x-contract-status status="active" />
                <a class="ct-btn" href="{{ route('consents.show', $consent->id) }}">Открыть</a>
            </article>
        @endforeach
    @endif
</section>
@endsection
