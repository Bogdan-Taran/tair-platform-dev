@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>Роли и области доступа</h1>
        @include('components.form-feedback')
        <form method="get">
            <label>Фамилия или email <input name="q" value="{{ $q }}" maxlength="150"></label>
            <button>Найти</button>
        </form>
        @forelse($people as $person)
            <article class="account-record">
                <h2>{{ $person->lastname }} {{ $person->firstname }}</h2>
                <p>{{ $person->email }}</p>
                <form method="post" action="{{ route('admin.access.role', $person) }}">
                    @csrf @method('PATCH')
                    <label>Роль <select name="role" required>
                        @foreach(\App\Http\Controllers\StaffAccessController::ROLES as $value => $label)
                            <option value="{{ $value }}" @selected($person->hasRole($value))>{{ $label }}</option>
                        @endforeach
                    </select></label>
                    <button>Сохранить роль</button>
                </form>
                @if($person->hasRole('trainer'))
                    <h3>Области доступа</h3>
                    @foreach($person->coachAssignments as $assignment)
                        <form method="post" action="{{ route('admin.access.revoke', [$person, $assignment]) }}">
                            @csrf @method('DELETE')
                            <p>{{ $assignment->branch?->branch_name ?? $assignment->sportSection?->name ?? $assignment->trainingGroup?->name }}
                                <button>Отозвать</button></p>
                        </form>
                    @endforeach
                    @foreach([
                        'branch_id' => ['Филиал', $branches, 'branch_name'],
                        'sport_section_id' => ['Секция', $sections, 'name'],
                        'training_group_id' => ['Группа', $groups, 'name'],
                    ] as $type => [$title, $scopes, $display])
                        @if($scopes->isNotEmpty())
                            <form method="post" action="{{ route('admin.access.grant', $person) }}">
                                @csrf
                                <input type="hidden" name="scope_type" value="{{ $type }}">
                                <label>{{ $title }} <select name="scope_id" required>
                                    @foreach($scopes as $scope)
                                        <option value="{{ $scope->id }}">{{ $scope->$display }}@if($type === 'training_group_id') · {{ $scope->branch->branch_name }}@endif</option>
                                    @endforeach
                                </select></label>
                                <button>Добавить</button>
                            </form>
                        @endif
                    @endforeach
                @endif
            </article>
        @empty
            <p>Пользователи не найдены.</p>
        @endforelse
        {{ $people->links() }}
        <a href="{{ route('admin.dashboard') }}">В кабинет администратора</a>
    </main>
@endsection
