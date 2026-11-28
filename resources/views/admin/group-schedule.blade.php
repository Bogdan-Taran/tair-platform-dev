@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>Расписание группы {{ $group->name }}</h1>
        <p>{{ $group->branch->branch_name }} · время Томска</p>
        @include('components.form-feedback')
        @forelse($group->lessons as $lesson)
            <form method="post" action="{{ route('admin.club.schedule.destroy', [$group, $lesson]) }}" class="account-record">
                @csrf @method('DELETE')
                @include('components.group-lessons', ['lessons' => [$lesson]])
                <button>Удалить занятие</button>
            </form>
        @empty
            <p>Занятий пока нет.</p>
        @endforelse
        <form method="post" action="{{ route('admin.club.schedule.store', $group) }}">
            @csrf
            <label>День недели <select name="weekday" required>
                @foreach(\App\Http\Controllers\GroupScheduleController::WEEKDAYS as $day => $label)
                    <option value="{{ $day }}" @selected(old('weekday') == $day)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>Начало <input type="time" name="starts_at" value="{{ old('starts_at') }}" required></label>
            <label>Окончание <input type="time" name="ends_at" value="{{ old('ends_at') }}" required></label>
            <button>Сохранить занятие</button>
        </form>
        <a href="{{ route('admin.club') }}">К группам</a>
    </main>
@endsection
