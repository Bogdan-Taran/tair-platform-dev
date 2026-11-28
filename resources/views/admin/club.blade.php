@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>Филиалы, группы и расписание</h1>
        @include('components.form-feedback')
        <section>
            <h2>Филиалы</h2>
            @foreach($branches->concat([new \App\Models\Branch]) as $branch)
                <form class="account-record" method="post" action="{{ route('admin.club.branches', $branch->exists ? $branch : []) }}">
                    @csrf
                    <label>Название <input name="branch_name" value="{{ $branch->branch_name }}" required maxlength="255"></label>
                    <label>Адрес <input name="branch_address" value="{{ $branch->branch_address }}" required maxlength="255"></label>
                    <button>{{ $branch->exists ? 'Сохранить филиал' : 'Добавить филиал' }}</button>
                </form>
            @endforeach
        </section>
        <section>
            <h2>Секции</h2>
            @foreach($sections->concat([new \App\Models\SportSection]) as $section)
                <form class="account-record" method="post" action="{{ route('admin.club.sections', $section->exists ? $section : []) }}">
                    @csrf
                    <label>Название секции <input name="name" value="{{ $section->name }}" required maxlength="255"></label>
                    <button>{{ $section->exists ? 'Сохранить секцию' : 'Добавить секцию' }}</button>
                </form>
            @endforeach
        </section>
        <section>
            <h2>Группы</h2>
            @foreach($groups as $group)
                <form class="account-record" method="post" action="{{ route('admin.club.groups', $group) }}">
                    @csrf
                    <label>Название группы <input name="name" value="{{ $group->name }}" required maxlength="255"></label>
                    <input type="hidden" name="branch_id" value="{{ $group->branch_id }}">
                    <input type="hidden" name="sport_section_id" value="{{ $group->sport_section_id }}">
                    <p>{{ $group->branch->branch_name }} · {{ $group->sportSection->name }}</p>
                    <button>Сохранить группу</button>
                    <a href="{{ route('admin.club.schedule', $group) }}">Расписание</a>
                </form>
            @endforeach
            @if($branches->isNotEmpty() && $sections->isNotEmpty())
                <form class="account-record" method="post" action="{{ route('admin.club.groups') }}">
                    @csrf
                    <label>Название группы <input name="name" required maxlength="255"></label>
                    <label>Филиал <select name="branch_id" required>
                        @foreach($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->branch_name }}</option>@endforeach
                    </select></label>
                    <label>Секция <select name="sport_section_id" required>
                        @foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->name }}</option>@endforeach
                    </select></label>
                    <button>Добавить группу</button>
                </form>
            @endif
        </section>
        <section>
            <h2>Зачисления</h2>
            @forelse($athletes as $athlete)
                <form class="account-record" method="post" action="{{ route('admin.club.enroll') }}">
                    @csrf
                    <input type="hidden" name="child_id" value="{{ $athlete->id }}">
                    <p>{{ $athlete->lastname }} {{ $athlete->firstname }} · {{ $athlete->currentEnrollment?->trainingGroup->name ?? 'Без группы' }}</p>
                    @if($groups->isNotEmpty())
                        <label>Группа <select name="training_group_id" required>
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}" @selected($athlete->currentEnrollment?->training_group_id === $group->id)>
                                    {{ $group->branch->branch_name }} · {{ $group->sportSection->name }} · {{ $group->name }}
                                </option>
                            @endforeach
                        </select></label>
                        <button>Зачислить или перевести</button>
                    @endif
                </form>
            @empty
                <p>Карточек спортсменов пока нет.</p>
            @endforelse
            {{ $athletes->links() }}
        </section>
        <a href="{{ route('admin.dashboard') }}">В кабинет администратора</a>
    </main>
@endsection
