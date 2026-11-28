@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>Паспортные реквизиты</h1>
        <p>{{ $person->lastname }} {{ $person->firstname }} {{ $person->patronymic }}</p>
        <dl class="account-record">
            @foreach(['series' => 'Серия', 'number' => 'Номер', 'issue_date' => 'Дата выдачи', 'issue_by' => 'Кем выдан', 'address' => 'Адрес'] as $field => $label)
                <dt>{{ $label }}</dt>
                <dd>{{ $passport->$field }}</dd>
            @endforeach
        </dl>
        <a href="{{ route('admin.users.index') }}">К списку пользователей</a>
    </main>
@endsection
