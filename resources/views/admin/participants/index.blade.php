@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>Реестр участников</h1>
        <p><a href="{{ route('admin.participants.create') }}">Создать карточку спортсмена</a> · <a
                href="{{ route('admin.users.index') }}">Учётные записи и блокировки</a></p>
        <form method="get">
            <label>ФИО или контакт представителя <input name="q" maxlength="150"
                                                        value="{{ $filters['q'] ?? '' }}"></label>
            @foreach([
                'type' => ['Тип профиля', ['representative' => 'Представитель', 'adult' => 'Взрослый спортсмен', 'minor' => 'Несовершеннолетний']],
                'status' => ['Статус', ['active' => 'Активен', 'pending' => 'Ожидает активации', 'archived' => 'В архиве', 'blocked' => 'Заблокирован']],
                'sort' => ['Сортировка', ['created_at' => 'Дата создания', 'name' => 'ФИО', 'birthdate' => 'Дата рождения']],
            ] as $field => [$title, $options])
                <label>{{ $title }} <select name="{{ $field }}">
                        @if($field !== 'sort')
                            <option value="">Все</option>
                        @endif
                        @foreach($options as $value => $label)
                            <option
                                value="{{ $value }}" @selected(($filters[$field] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select></label>
            @endforeach
            <button>Найти</button>
        </form>
        @forelse($people as $row)
            <article class="account-record">
                @if($row->entity === 'athlete')
                    @php($card = $athleteCards[$row->id])
                    <h2>
                        <a href="{{ route('admin.participants.edit', $card) }}">{{ $card->lastname }} {{ $card->firstname }} {{ $card->patronymic }}</a>
                    </h2>
                    <p>{{ $card->isAdult() ? 'Взрослый спортсмен' : 'Несовершеннолетний' }} · {{ $card->birthdate }}</p>
                    <p>{{ $card->archived_at ? 'В архиве' : ($card->user ? ($card->user->blocked_at ? 'Заблокирован' : 'Активен') : 'Ожидает активации') }}</p>
                    @if($card->user && !$card->athlete_user_id)
                        <p>Представитель {{ $card->user->lastname }} {{ $card->user->firstname }}
                            · {{ $card->user->phone ?? $card->user->email }}</p>
                    @endif
                @else
                    @php($person = $accounts[$row->id])
                    <h2>{{ $person->lastname }} {{ $person->firstname }} {{ $person->patronymic }}</h2>
                    <p>Представитель · {{ $person->blocked_at ? 'Заблокирован' : 'Активен' }}</p>
                    <p>{{ $person->email }} {{ $person->phone }}</p>
                @endif
            </article>
        @empty
            <p>Участники не найдены.</p>
        @endforelse
        {{ $people->links() }}
        <a href="{{ route('admin.dashboard') }}">В кабинет администратора</a>
    </main>
@endsection
