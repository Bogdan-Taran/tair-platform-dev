@extends('layouts.contracts')
@section('title', 'Шаблон договора')
@section('content')
<section class="ct-panel">
    <x-contract-status :status="$version->retired_at ? 'retired' : 'published'" />
    @include('contracts.paper', ['name' => $version->name, 'meta' => 'Версия '.$version->version_no, 'body' => $version->body])
    <dl class="ct-facts">
        <dt>Правило нумерации</dt><dd>{{ $version->numbering_rule }}</dd>
        <dt>Срок действия</dt><dd>{{ $version->validity_days }} дн.</dd>
    </dl>
    @error('version')<p class="ct-error">{{ $message }}</p>@enderror
    @include('contracts.template-actions')
    <div><a class="ct-link" href="{{ route('admin.templates.index') }}">Назад к шаблонам</a></div>
</section>
@endsection
