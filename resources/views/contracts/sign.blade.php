@extends('layouts.contracts')
@section('title', 'Подписание договора')
@section('content')
@php
    $chosenChild = $children->firstWhere('id', (int) request('child'));
    $for = old('signs_for', $draftFor ?? ($chosenChild ? 'child' : 'self'));
@endphp
<section class="ct-panel">
    <p class="ct-muted">Прочтите текст договора и заполните данные ниже.</p>
    @include('contracts.paper', ['name' => $version->name, 'meta' => 'Спортивный клуб «ТАИР», версия '.$version->version_no, 'body' => \App\Support\ContractText::fill($version->body)])
    @if(!$consent)
        <p role="status">Подписание временно недоступно. Согласие на обработку персональных данных ещё не опубликовано.</p>
    @else
        <form class="ct-form" action="{{ route('contracts.sign.start', $version->public_link_key) }}" method="post" novalidate data-sign-form>
            @csrf
            <input type="hidden" name="consent_version_id" value="{{ $consent->id }}">
            <fieldset class="ct-switch">
                <legend>За кого вы подписываете договор?</legend>
                <div class="ct-actions">
                    <label><input type="radio" name="signs_for" value="self" @checked($for === 'self')><span class="ct-btn">За себя</span></label>
                    <label><input type="radio" name="signs_for" value="child" @checked($for === 'child')><span class="ct-btn">За ребёнка</span></label>
                </div>
                @error('signs_for')<span class="ct-error">{{ $message }}</span>@enderror
            </fieldset>
            <h2>Подписант</h2>
            <div class="ct-grid">
                <x-contract-field name="full_name" label="ФИО" :value="$draft ? \App\Support\ContractText::fullName($draft, 'signer_') : auth()->user()?->fullName()" placeholder="Фамилия Имя Отчество" autocomplete="name" />
                <x-contract-field name="birth_date" label="Дата рождения" :value="$draft ? \App\Support\ContractText::date($draft['signer_birthdate']) : auth()->user()?->birth_date?->format('d.m.Y')" placeholder="ДД.ММ.ГГГГ" inputmode="numeric" autocomplete="bday" data-date />
                @guest
                    <x-contract-field name="phone" label="Телефон" type="tel" :value="$draft['signer_phone'] ?? null" placeholder="+7 (900) 000-00-00" autocomplete="tel" />
                    <x-contract-field name="email" label="Электронная почта" type="email" :value="$draft['signer_email'] ?? null" placeholder="example@tair.test" autocomplete="email" hint="Указывайте действующий email, по нему вы сможете войти в личный кабинет." />
                @endguest
            </div>
            <h2>Паспортные данные</h2>
            <div class="ct-grid">
                <x-contract-field name="passport_series" label="Серия" :value="$passport['series'] ?? null" placeholder="00 00" maxlength="5" inputmode="numeric" />
                <x-contract-field name="passport_number" label="Номер" :value="$passport['number'] ?? null" placeholder="000000" maxlength="6" inputmode="numeric" />
                <x-contract-field name="passport_issued_by" label="Кем выдан" :value="$passport['issued_by'] ?? null" placeholder="Наименование органа" />
                <x-contract-field name="passport_issued_at" label="Дата выдачи" :value="isset($passport['issue_date']) ? \App\Support\ContractText::date($passport['issue_date']) : null" placeholder="ДД.ММ.ГГГГ" inputmode="numeric" data-date />
                <x-contract-field name="address" label="Адрес" :value="$passport['address'] ?? null" placeholder="Город, улица, дом, квартира" autocomplete="street-address" wide />
            </div>
            <section class="ct-stack" data-child-fields>
                <h2>Данные ребёнка</h2>
                @if($children->isNotEmpty())
                    <div class="ct-field">
                        <label for="child-picker">Выбрать карточку</label>
                        <select id="child-picker" data-child-picker>
                            <option value="">Ввести данные вручную</option>
                            @foreach($children as $child)
                                <option value="{{ $child->id }}" @selected($chosenChild?->id === $child->id) data-name="{{ $child->fullName() }}" data-birth="{{ $child->birth_date->format('d.m.Y') }}">{{ $child->fullName() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="ct-grid">
                    <x-contract-field name="child_name" label="ФИО ребёнка" :value="$draft ? \App\Support\ContractText::fullName($draft, 'child_') : $chosenChild?->fullName()" placeholder="Фамилия Имя Отчество" />
                    <x-contract-field name="child_birth_date" label="Дата рождения ребёнка" :value="!empty($draft['child_birthdate']) ? \App\Support\ContractText::date($draft['child_birthdate']) : $chosenChild?->birth_date->format('d.m.Y')" placeholder="ДД.ММ.ГГГГ" inputmode="numeric" data-date />
                </div>
            </section>
            <div class="ct-stack">
                <x-contract-check name="correct">Я подтверждаю, что все введённые данные верны</x-contract-check>
                <x-contract-check name="terms">Я согласен с условиями договора</x-contract-check>
                <x-contract-check name="consent">Даю согласие на обработку персональных данных. <a href="{{ route('contracts.consent', $consent->id) }}" target="_blank" rel="noopener">Читать согласие</a></x-contract-check>
            </div>
            @error('consent_version_id')<p class="ct-error">{{ $message }}</p>@enderror
            @error('code')<p class="ct-error">{{ $message }}</p>@enderror
            <div class="ct-actions"><button class="ct-btn ct-btn--primary ct-btn--wide">Подписать</button></div>
        </form>
    @endif
</section>
@endsection
