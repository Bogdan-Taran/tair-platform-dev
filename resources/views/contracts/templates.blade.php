@extends('layouts.contracts')
@section('title', 'Шаблоны договоров')
@section('content')
<section class="ct-panel">
    <div class="ct-actions">
        <a class="ct-btn ct-btn--primary ct-btn--wide" href="{{ route('admin.templates.create') }}">Создать шаблон</a>
        <button class="ct-btn" type="button" data-dialog="consent-editor">{{ $consent ? 'Обновить согласие на обработку ПДн' : 'Опубликовать согласие на обработку ПДн' }}</button>
    </div>
    @error('version')<p class="ct-error" role="alert">{{ $message }}</p>@enderror
    @forelse($versions as $version)
        <article class="ct-card">
            <div class="ct-card-heading">
                <div>
                    <h2>{{ $version->name }}</h2>
                    <p>Версия {{ $version->version_no }}</p>
                </div>
                <x-contract-status :status="$version->retired_at ? 'retired' : 'published'" />
            </div>
            @include('contracts.template-actions')
        </article>
    @empty
        <p class="ct-muted">Вы ещё не создали ни одного шаблона договора.</p>
    @endforelse
    @include('contracts.pages', ['items' => $versions])
</section>
<x-contract-dialog id="consent-editor" title="Согласие на обработку персональных данных" :open="$errors->has('body')">
    <form class="ct-form" method="post" action="{{ route('admin.templates.consent') }}" novalidate>
        @csrf
        <x-contract-field name="body" label="Текст согласия" type="textarea" :value="$consent?->body" rows="9" />
        @if($consent)<p class="ct-muted">Текущая версия {{ $consent->version_no }}. При сохранении будет опубликована новая версия.</p>@endif
        <div class="ct-actions">
            <button class="ct-btn ct-btn--primary">Опубликовать</button>
            <button class="ct-btn" type="button" data-close-dialog>Отмена</button>
        </div>
    </form>
</x-contract-dialog>
@endsection
