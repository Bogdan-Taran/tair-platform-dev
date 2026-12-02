@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>Реестр документов</h1>
        <form method="get" class="contracts-filters">
            <div class="contracts-filter-search">
                <label for="doc-q">ФИО субъекта или телефон подписанта</label>
                <input id="doc-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150">
            </div>
            @foreach([
                'kind' => ['Тип', ['contract' => 'Договор', 'consent' => 'Согласие на ПДн']],
                'status' => ['Статус', ['active' => 'Действует', 'expired' => 'Истёк', 'revoked' => 'Прекращён или отозван']],
                'method' => ['Способ подтверждения', \App\Models\SignedDocument::CONFIRMATION_METHODS],
                'sort' => ['Сортировка', ['signed' => 'По дате подтверждения', 'updated' => 'По дате обновления', 'status' => 'По статусу']],
            ] as $field => [$label, $options])
                <div>
                    <label for="doc-{{ $field }}">{{ $label }}</label>
                    <select id="doc-{{ $field }}" name="{{ $field }}">
                        @if($field !== 'sort')
                            <option value="">Все</option>
                        @endif
                        @foreach($options as $value => $title)
                            <option
                                value="{{ $value }}" @selected(($filters[$field] ?? '') === $value)>{{ $title }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div>
                <label for="doc-from">Подтверждён с</label>
                <input id="doc-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div>
                <label for="doc-to">Подтверждён по</label>
                <input id="doc-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>
            <button>Найти</button>
        </form>
        <p><a href="{{ route('admin.documents.export', array_filter($filters)) }}">Выгрузить результаты CSV</a></p>
        @forelse($documents as $document)
            <article class="account-record">
                <h2><a href="{{ route('documents.show', $document) }}">{{ $document->title }}
                        № {{ $document->snapshot['number'] ?? $document->id }}</a></h2>
                <p>{{ $document->athleteName() }} · <span class="contract-status"
                                                          data-status="{{ $document->statusKey() }}">{{ $document->statusLabel() }}</span>
                </p>
                <p>Подписант {{ $document->signerName() }}
                    · {{ $document->signed_at->copy()->setTimezone(config('documents.club_timezone'))->format('d.m.Y H:i') }}
                    · {{ $document->confirmationMethodLabel() }}</p>
                <p>IP {{ $document->ip_address }}</p>
            </article>
        @empty
            <p>Документы не найдены.</p>
        @endforelse
        {{ $documents->links() }}
        <a href="{{ route('admin.dashboard') }}">В кабинет администратора</a>
    </main>
@endsection
