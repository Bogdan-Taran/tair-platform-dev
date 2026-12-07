<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — ТАИР.Договоры</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('frontend/css/contracts-app.css') }}">
    <script src="{{ asset('frontend/js/contracts-ui.js') }}" defer></script>
</head>
<body class="ct">
@php
    $menu = auth()->user()?->isAdmin() ? [
        ['admin.documents', 'Реестр документов', ['admin.documents', 'documents.show', 'consents.show']],
        ['admin.templates.index', 'Шаблоны договоров', ['admin.templates.*']],
    ] : [
        ['profile.edit', 'Профиль', ['profile.*']],
        ['children.index', 'Дети', ['children.*']],
        ['documents', 'Документы', ['documents', 'documents.*', 'contracts.sign*', 'contracts.signed', 'consents.show']],
    ];
@endphp
<header class="ct-header">
    <a class="ct-brand" href="{{ auth()->check() ? route('dashboard') : route('index') }}">
        <img src="{{ asset('frontend/src/assets/tair_logo.png') }}" width="66" height="62" alt="">
        <span>ТАИР.Договоры</span>
    </a>
    <nav class="ct-club-nav" aria-label="Сайт клуба">
        <a href="{{ route('our-team') }}">Наша команда</a>
        <a href="{{ route('our-branches') }}">Филиалы</a>
        <a href="{{ route('index') }}#contacts">Контакты</a>
        <a href="{{ route('about-club') }}">О клубе</a>
        <a class="ct-icon" href="{{ auth()->check() ? route('dashboard') : route('login') }}" aria-label="{{ auth()->check() ? 'Личный кабинет' : 'Войти' }}">
            <img src="{{ asset('frontend/src/assets/icons/profile-icon.svg') }}" alt="">
        </a>
        @auth
            <form method="post" action="{{ route('logout') }}">@csrf
                <button type="submit" class="ct-icon" aria-label="Выйти">
                    <img src="{{ asset('frontend/src/assets/icons/logout-icon.svg') }}" alt="">
                </button>
            </form>
        @endauth
    </nav>
    <details class="ct-mobile-menu">
        <summary aria-label="Меню клуба">≡</summary>
        <nav aria-label="Сайт клуба">
            <a href="{{ route('our-team') }}">Наша команда</a>
            <a href="{{ route('our-branches') }}">Филиалы</a>
            <a href="{{ route('index') }}#contacts">Контакты</a>
            <a href="{{ route('about-club') }}">О клубе</a>
            @guest <a href="{{ route('login') }}">Войти</a> @endguest
            @auth
                <form method="post" action="{{ route('logout') }}">@csrf
                    <button class="ct-link">Выйти из кабинета</button>
                </form>
            @endauth
        </nav>
    </details>
</header>
<div @class(['ct-shell', 'ct-shell--guest' => auth()->guest()])>
    @auth
        <nav class="ct-tabs" aria-label="Разделы кабинета">
            @foreach($menu as [$route, $label, $patterns])
                <a href="{{ route($route) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    @endauth
    <main class="ct-main" id="main">
        <div class="ct-content">
            <h1>@yield('title')</h1>
            @if(session('status'))<div class="ct-notice" role="status">{{ session('status') }}</div>@endif
            @yield('content')
        </div>
    </main>
</div>
<footer class="ct-footer">
    <div class="ct-footer-main">
        <h2>Главная</h2>
        <a href="{{ route('index') }}#directions">Наши направления</a>
        <a href="{{ route('our-branches') }}">Наши филиалы</a>
        <a href="{{ route('index') }}#competitions">Наши мероприятия</a>
        <a href="{{ route('summer-camp-2026') }}">Летний лагерь</a>
        <a href="{{ url('/summer-camp-beret') }}">Сдача на берет</a>
    </div>
    <div>
        <h2>О клубе</h2>
        <a href="{{ route('about-club') }}">О клубе ТАИР</a>
        <a href="{{ route('our-team') }}">Наша команда</a>
        <a class="ct-footer-branch" href="{{ route('our-branches') }}">Филиалы</a>
        <a href="{{ route('index') }}#contacts">Контакты</a>
    </div>
    <div>
        <h2>Наши соцсети</h2>
        <div class="ct-social">
            <a href="https://t.me/tair_70" aria-label="Telegram"><img src="{{ asset('frontend/src/assets/telegram-icon-black.png') }}" alt=""><span>Telegram</span></a>
            <a href="https://vk.ru/tairtomsk" aria-label="ВКонтакте"><img src="{{ asset('frontend/src/assets/VK-icon-black.png') }}" alt=""><span>VK</span></a>
        </div>
        @auth
            <form class="ct-footer-exit" method="post" action="{{ route('logout') }}">@csrf
                <button class="ct-link">Выйти из кабинета</button>
            </form>
        @endauth
    </div>
</footer>
</body>
</html>
