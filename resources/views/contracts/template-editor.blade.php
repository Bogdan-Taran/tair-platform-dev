@extends('layouts.contracts')
@section('title', 'Редактор шаблона')
@section('content')
<section class="ct-panel">
    <form class="ct-form" method="post" action="{{ $version ? route('admin.templates.update', $version->id) : route('admin.templates.store') }}" novalidate>
        @csrf
        @if($version) @method('PATCH') @endif
        <x-contract-field name="name" label="Название договора" :value="$version?->name" placeholder="Договор на оказание платных услуг" />
        <div class="ct-grid ct-editor-grid">
            <x-contract-field name="version_no" label="Версия" type="number" :value="$version?->version_no ?? 1" min="1" :readonly="(bool) $version" />
            <x-contract-field name="numbering_rule" label="Правило нумерации" :value="$version?->numbering_rule ?? 'ТАИР-{год}-{номер}'" hint="Например, ТАИР-2026-0148. Укажите {номер} и при необходимости {год}." />
        </div>
        <x-contract-field name="validity_days" label="Срок действия в днях" type="number" :value="$version?->validity_days ?? 365" min="1" max="3650" />
        <x-contract-field name="body" label="Текст договора" type="textarea" :value="$version?->body" rows="7" />
        <div><button class="ct-btn" type="button" data-dialog="variables">Вставить переменную</button></div>
        <p class="ct-muted">После сохранения версия публикуется. При редактировании номер версии увеличивается автоматически.</p>
        <div class="ct-actions">
            <button class="ct-btn ct-btn--primary">Сохранить и опубликовать</button>
            <a class="ct-btn" href="{{ route('admin.templates.index') }}">Отмена</a>
        </div>
    </form>
</section>
<x-contract-dialog id="variables" title="Поля подстановки">
    <ul class="ct-variable-list">
        @foreach($variables as $key => $label)
            <li><button type="button" class="ct-btn" data-variable="{{ '{'.'{'.$key.'}'.'}' }}">{{ $label }}</button></li>
        @endforeach
    </ul>
</x-contract-dialog>
@endsection
