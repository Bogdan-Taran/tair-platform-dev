@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>{{ $child->exists ? 'Карточка спортсмена' : 'Создание карточки спортсмена' }}</h1>
        @include('components.form-feedback')
        <form method="post"
              action="{{ $child->exists ? route('admin.participants.update', $child) : route('admin.participants.store') }}">
            @csrf
            @if($child->exists)
                @method('PATCH')
            @endif
            @foreach(['lastname' => 'Фамилия', 'firstname' => 'Имя', 'patronymic' => 'Отчество'] as $field => $label)
                <label>{{ $label }} <input name="{{ $field }}" value="{{ old($field, $child->$field) }}"
                                           maxlength="255" @required($field !== 'patronymic')></label>
            @endforeach
            <label>Дата рождения <input name="birthdate" type="date" value="{{ old('birthdate', $child->birthdate) }}"
                                        required></label>
            <label>Филиал <select name="branch_id" @disabled($child->currentEnrollment)>
                    <option value="">Без филиала</option>
                    @foreach($branches as $branch)
                        <option
                            value="{{ $branch->id }}" @selected(old('branch_id', $child->branch_id) == $branch->id)>{{ $branch->branch_name }}</option>
                    @endforeach
                </select></label>
            @if($child->exists)
                <input type="hidden" name="archived" value="0">
                <label><input type="checkbox" name="archived"
                              value="1" @checked(old('archived', $child->archived_at !== null))> В архиве</label>
            @endif
            <button>{{ $child->exists ? 'Сохранить' : 'Создать карточку' }}</button>
        </form>
        @if($child->exists && !$child->user_id && !$child->archived_at)
            <form method="post" action="{{ route('athlete-invitation.store', $child) }}">
                @csrf
                <label>{{ $child->isAdult() ? 'Email спортсмена' : 'Email законного представителя' }}
                    <input name="email" type="email" value="{{ old('email') }}" maxlength="255" required>
                </label>
                <button>Отправить приглашение</button>
            </form>
        @endif
        @if($child->user?->passportDetail)
            <p><a href="{{ route('admin.users.passport', $child->user) }}">Паспортные реквизиты заказчика</a></p>
        @endif
        @isset($measurements)
            @include('components.athlete-measurements')
        @endisset
        <a href="{{ route('admin.participants') }}">К реестру участников</a>
    </main>
@endsection
