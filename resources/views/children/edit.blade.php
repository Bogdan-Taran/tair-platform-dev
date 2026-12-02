@extends('layouts.app')
@section('main-content')
    <main class="main account-form">
        <h1>{{ $ownCard ?? false ? 'Моя карточка спортсмена' : ($child->exists ? 'Профиль ребёнка' : 'Добавление ребёнка') }}</h1>
        @include('components.form-feedback')
        @if($child->exists && $child->isAdult() && ! ($ownCard ?? false))
            <p>Спортсмен достиг совершеннолетия. Карточка доступна для просмотра.</p>
            <p>{{ $child->lastname }} {{ $child->firstname }} {{ $child->patronymic }} · {{ $child->birthdate }}</p>
            <p>{{ $child->branch?->branch_name }}</p>
            @if(!$child->archived_at)
                <form method="post" action="{{ route('athlete-invitation.store', $child) }}">
                    @csrf
                    <label>Почта спортсмена <input type="email" name="email" value="{{ old('email') }}"
                                                   required></label>
                    <button>Передать доступ спортсмену</button>
                </form>
            @endif
            <a href="{{ route('dashboard') }}">Вернуться в кабинет</a>
        @else
            <form method="post" action="{{ $child->exists ? route('children.update',$child) : route('store-child') }}">
                @csrf @if($child->exists)
                    @method('patch')
                @endif
                @foreach(['firstname'=>'Имя','lastname'=>'Фамилия','patronymic'=>'Отчество'] as $name=>$label)
                    <label for="child-{{ $name }}">{{ $label }}</label><input id="child-{{ $name }}" name="{{ $name }}"
                                                                              value="{{ old($name,$child->$name) }}"
                                                                              @required($name !== 'patronymic') maxlength="255">
                @endforeach
                <label for="child-birthdate">Дата рождения</label><input id="child-birthdate" type="date"
                                                                         name="birthdate"
                                                                         value="{{ old('birthdate',$child->birthdate) }}"
                                                                         max="{{ now()->subDay()->toDateString() }}"
                                                                         required>
                @if($child->currentEnrollment)
                    <p>Филиал {{ $child->branch?->branch_name }}</p>
                    <input type="hidden" name="branch_id" value="{{ $child->branch_id }}">
                @else
                    <label for="child-branch">Филиал</label><select id="child-branch"
                                                                    name="branch_id" @required(! ($ownCard ?? false))>
                        <option value="">Выберите филиал</option>
                        @foreach($branches as $branch)
                            <option
                                value="{{ $branch->id }}" @selected(old('branch_id',$child->branch_id)==$branch->id)>{{ $branch->branch_name }}</option>
                        @endforeach</select>
                @endif
                @unless($child->exists)
                    <label><input type="checkbox" name="representation_confirmed" value="1"
                                  @checked(old('representation_confirmed')) required> Подтверждаю, что являюсь законным
                        представителем ребёнка</label>
                @endunless
                @if(!$child->archived_at)
                    <button type="submit">Сохранить</button>
                @endif <a href="{{ route('dashboard') }}">Вернуться в кабинет</a>
            </form>
            @if($child->exists)
                <form method="post" action="{{ route('children.archive',$child) }}">@csrf @method('patch')<input
                        type="hidden" name="archived" value="{{ $child->archived_at ? 0 : 1 }}">
                    <button>{{ $child->archived_at ? 'Восстановить профиль' : 'Переместить в архив' }}</button>
                </form>
            @endif
        @endif
        @isset($child->currentEnrollment)
            @php($group = $child->currentEnrollment->trainingGroup)
            <section class="account-record">
                <h2>Расписание</h2>
                <p>{{ $group->name }} · {{ $group->sportSection->name }}</p>
                @include('components.group-lessons', ['lessons' => $group->lessons])
            </section>
        @endisset
        @isset($measurements)
            @include('components.athlete-measurements')
        @endisset
</main>@endsection
