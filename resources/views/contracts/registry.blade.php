@extends('layouts.contracts')
@section('title', 'Реестр документов')
@section('content')
<section class="ct-panel">
    <form class="ct-filters" method="get" action="{{ route('admin.documents') }}" data-auto-filter novalidate>
        <x-contract-field name="q" label="Поиск по ФИО" :value="$filter['q'] ?? ''" :use-old="false" placeholder="ФИО спортсмена или подписанта" maxlength="182" />
        <div class="ct-field">
            <label for="status">Статус</label>
            <select id="status" name="status">
                <option value="">Все статусы</option>
                <option value="pending" @selected(($filter['status'] ?? '') === 'pending')>Ожидает подписания</option>
                <option value="active" @selected(($filter['status'] ?? '') === 'active')>Действует</option>
                <option value="expired" @selected(($filter['status'] ?? '') === 'expired')>Истёк</option>
            </select>
        </div>
        <div class="ct-field">
            <label for="sort">Сортировка</label>
            <select id="sort" name="sort">
                <option value="date">По дате подписания</option>
                <option value="name" @selected(($filter['sort'] ?? 'date') === 'name')>По ФИО спортсмена</option>
            </select>
        </div>
        <div class="ct-actions">
            <button type="submit" class="ct-btn">Найти</button>
            @if(!empty($filter['q']) || !empty($filter['status']) || ($filter['sort'] ?? 'date') !== 'date')
                <a class="ct-link" href="{{ route('admin.documents') }}">Сбросить</a>
            @endif
        </div>
    </form>
    @forelse($records as $record)
        <article class="ct-card ct-card--record">
            <div>
                <strong>{{ \App\Support\ContractText::fullName($record, 'athlete_') }}</strong>
                <p>Подписант — {{ \App\Support\ContractText::fullName($record, 'signer_') }}</p>
            </div>
            <div>
                <p>{{ $record->kind === 'contract' ? 'Договор' : 'Согласие на обработку ПДн' }}</p>
                <p>Дата подписания — {{ \App\Support\ContractText::date($record->signed_at) }}</p>
            </div>
            <x-contract-status :status="$record->status" />
            @if($record->signed_at)
                <a class="ct-btn" href="{{ route($record->kind === 'contract' ? 'documents.show' : 'consents.show', $record->id) }}">Открыть</a>
            @endif
        </article>
    @empty
        <p class="ct-muted">{{ !empty($filter['q']) || !empty($filter['status']) ? 'По заданным условиям ничего не найдено.' : 'В реестре ещё нет документов.' }}</p>
    @endforelse
    @include('contracts.pages', ['items' => $records])
</section>
@endsection
