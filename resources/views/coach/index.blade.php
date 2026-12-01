@extends('layouts.app')

@section('main-content')
    <main class="main account-form">
        <h1>Спортсмены моих групп</h1>
        @forelse($athletes as $athlete)
            <article class="account-record">
                <h2><a href="{{ route('coach.show', $athlete) }}">{{ $athlete->lastname }} {{ $athlete->firstname }}</a></h2>
                <p>{{ $athlete->currentEnrollment?->trainingGroup->name }}</p>
            </article>
        @empty
            <p>В назначенных группах пока нет спортсменов.</p>
        @endforelse
        {{ $athletes->links() }}
    </main>
@endsection
