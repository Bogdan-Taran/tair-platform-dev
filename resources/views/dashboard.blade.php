@extends('layouts.app')

@section('main-content')

    <main class="main">

        @include('components.form-feedback')
        <div class="all-blocks">
            <div class="three-blocks">
                <div class="profile-blocks-info">
                    <div class="profile-info-block">
                        <a href="{{ route('profile.edit') }}"><img src="{{ url('frontend/src/assets/icons/edit-icon.svg')}}" alt="Изменить иконка"
                                                                   class="edit-icon"></a>
                        <div class="profile-photo"><img src="{{ $current_user->avatar_path ? route('avatar.show') : url('frontend/src/img/about-club-image.png') }}"
                                                        alt="Боец ТАИР в клетке на ММА"></div>
                        <div class="profile-info-details">
                            <h3 class="block-header">{{ $current_user->firstname }} {{ $current_user->lastname }} {{ $current_user->patronymic }} </h3>
                            <div class="property-info-block">
                                <p class="property-text">Дата регистрации</p>
                                <p class="info-text">{{ \Carbon\Carbon::parse($current_user->created_at)->format('d.m.Y')}}</p>
                            </div>
                            <div class="property-info-block">
                                <p class="property-text">Дата рождения</p>
                                <p class="info-text">{{ \Carbon\Carbon::parse($current_user->birthdate)->format('d.m.Y') }}</p>
                            </div>
                            <div class="property-info-block">
                                <p class="property-text">E-mail</p>
                                <p class="info-text">{{$current_user->email}}</p>
                            </div>
                            <div class="property-info-block">
                                <p class="property-text">Телефон</p>
                                <p class="info-text">{{$current_user->phone}}</p>
                            </div>
                        </div>
                    </div>
                    <div class="children-info">
                        @if($athleteCard)
                            <p><a href="{{ route('children.edit', $athleteCard) }}">Моя карточка спортсмена</a></p>
                        @else
                            <form method="post" action="{{ route('athlete-card.store') }}">
                                @csrf
                                <button class="add-child-btn">Я спортсмен</button>
                            </form>
                        @endif
                        <h3 class="block-header">Дети</h3>
                        @forelse($user_children as $child)
                        <div class="child-item">
                            <a href="{{ route('children.edit',$child) }}">{{ $child->isAdult() ? 'Просмотреть карточку' : ($child->archived_at ? 'Архив — восстановить' : 'Редактировать') }}</a><h4 class="child-fio">{{ $child->firstname }} {{ $child->lastname }} {{ $child->patronymic }}</h4>
                            <div class="property-info-block">
                                <p class="property-text">Дата рождения</p>
                                <p class="info-text">{{ \Carbon\Carbon::parse($child->birthdate)->format('d.m.Y') }}г.</p>
                            </div>
                        </div>
                        @empty
                        <p>Вы еще не добавили ни одного ребенка.</p>
                        @endforelse
                        <a class="add-child-btn" href="{{ route('add-child') }}">Добавить ребёнка</a>

                    </div>
                </div>
            </div>
            <section class="schedule-block account-form">
                <h2 class="block-header">Расписание</h2>
                @if($athleteCard?->currentEnrollment)
                    @php($group = $athleteCard->currentEnrollment->trainingGroup)
                    <p>{{ $group->name }}</p>
                    @include('components.group-lessons', ['lessons' => $group->lessons])
                @elseif($athleteCard)
                    <p>Администратор ещё не назначил вам группу.</p>
                @endif
                @if($user_children->isNotEmpty())
                    <p>Расписание детей доступно в их карточках.</p>
                @endif
            </section>
        </div>

    </main>

@endsection


