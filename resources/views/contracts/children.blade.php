@extends('layouts.contracts')
@section('title', 'Дети')
@section('content')
<section class="ct-panel">
    @forelse($children as $child)
        <article class="ct-card">
            <div class="ct-card-heading">
                <h2>{{ $child->fullName() }}</h2>
                @if($child->birth_date->age < 18)
                    <a class="ct-icon" href="{{ route('children.edit', $child) }}" aria-label="Редактировать карточку {{ $child->fullName() }}">
                        <img src="{{ asset('frontend/src/assets/icons/edit-icon.svg') }}" alt="">
                    </a>
                @endif
            </div>
            <p>Дата рождения <strong>{{ $child->birth_date->translatedFormat('j F Y') }} г.</strong></p>
        </article>
    @empty
        <p class="ct-muted">Вы пока не добавили ни одного ребёнка.</p>
    @endforelse
    <div class="ct-actions"><button class="ct-btn ct-btn--primary ct-btn--wide" type="button" data-dialog="child-create">Добавить ребёнка</button></div>
</section>
<x-contract-dialog id="child-create" title="Добавить ребёнка" :open="!$editing && $errors->any()" :back="$editing ? route('children.index') : null">
    @include('contracts.child-form', ['child' => null, 'prefix' => 'add'])
</x-contract-dialog>
@if($editing)
    @if($editing->birth_date->age < 18)
        <x-contract-dialog id="child-edit" title="Редактирование карточки" :open="true" :back="route('children.index')">
            @include('contracts.child-form', ['child' => $editing, 'prefix' => 'edit'])
        </x-contract-dialog>
    @else
        <p class="ct-notice">Редактирование карточки совершеннолетнего спортсмена недоступно.</p>
    @endif
@endif
@endsection
