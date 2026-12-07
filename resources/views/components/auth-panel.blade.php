@php
    $configured = isset($authConsent);
    $modePurpose = $authPurpose ?? null;
    $title = match($mode) {
        'register' => 'Регистрация', 'forgot' => 'Восстановление пароля', 'reset' => 'Новый пароль',
        'challenge' => match($modePurpose) {
            'register' => 'Подтверждение почты', 'password' => 'Код для восстановления', default => 'Подтверждение входа',
        },
        default => 'Вход',
    };
    $hasPhoto = in_array($mode, ['login', 'register', 'forgot']);
    $prefix = 'auth-'.$mode;
    $action = match($mode) {
        'register' => route('register.send'), 'forgot' => route('password.email'), 'reset' => route('password.store'),
        'challenge' => route('auth.confirm', $modePurpose), default => route('login.send'),
    };
    $fields = match($mode) {
        'register' => [
            'full_name' => ['ФИО', 'text', 'name', 'Фамилия Имя Отчество'],
            'email' => ['Электронная почта', 'email', 'email', 'example@tair.test'],
            'phone' => ['Телефон', 'tel', 'tel', '+7 (900) 000-00-00'],
        ],
        'login', 'forgot' => ['identifier' => ['Телефон или электронная почта', 'text', 'username', 'Введите телефон или почту']],
        default => [],
    };
    if (in_array($mode, ['register', 'reset'])) {
        $fields['password'] = ['Пароль', 'password', 'new-password', 'Введите пароль'];
        $fields['password_confirmation'] = ['Повторите пароль', 'password', 'new-password', 'Введите пароль ещё раз'];
    }
    $button = match($mode) {
        'register' => 'Зарегистрироваться', 'reset' => 'Сохранить пароль', 'challenge' => 'Подтвердить', default => 'Получить код',
    };
    $activeForm = ($authMode ?? null) === $mode;
@endphp
<section @class(['auth-panel', 'auth-panel--'.$mode, 'auth-panel--simple' => ! $hasPhoto]) aria-labelledby="{{ $prefix }}-title">
    @if($activeForm)
        <a class="auth-close" href="{{ route('index') }}" aria-label="Закрыть">×</a>
    @else
        <button class="auth-close" type="button" data-auth-close aria-label="Закрыть">×</button>
    @endif
    @if($hasPhoto)
        <div class="auth-photo">
            <img src="{{ asset('frontend/src/img/auth/'.($mode === 'register' ? 'register-modal-image.jpg' : 'login-modal-image.jpg')) }}" alt="">
        </div>
    @endif
    <div class="auth-content">
        @if($hasPhoto)<div class="auth-brand">ПЛАТФОРМА ТАИР</div>@endif
        <h1 id="{{ $prefix }}-title">{{ $title }}</h1>
        @if($activeForm && session('status'))
            <p class="auth-feedback" role="status">{{ session('status') }}</p>
        @endif
        @if($mode === 'challenge')
            <p>
                @if($authFlow['data']['by_phone'] ?? false)
                    Мы отправили шестизначный код на почту, привязанную к этому номеру телефона.
                @else
                    Мы отправили шестизначный код на вашу электронную почту.
                @endif
            </p>
        @elseif($mode === 'forgot')
            <p>Введите телефон или почту, указанные при регистрации. Код для восстановления придёт на электронную почту.</p>
        @endif
        <form method="post" action="{{ $action }}" @if($hasPhoto) data-auth-form @endif novalidate>
            @csrf
            <p class="auth-feedback" role="status" data-auth-feedback hidden></p>
            @foreach($fields as $name => [$label, $type, $autocomplete, $placeholder])
                <div class="auth-field">
                    <label for="{{ $prefix }}-{{ $name }}">{{ $label }}</label>
                    <input id="{{ $prefix }}-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
                           placeholder="{{ $placeholder }}" @if($type !== 'password') value="{{ $activeForm ? old($name) : '' }}" @endif
                           aria-describedby="{{ $prefix }}-error-{{ $name }}" @if($activeForm && $errors->has($name)) aria-invalid="true" @endif>
                    <span class="auth-field-error" id="{{ $prefix }}-error-{{ $name }}" data-error-for="{{ $name }}">{{ $activeForm ? $errors->first($name) : '' }}</span>
                </div>
            @endforeach
            @if($mode === 'challenge')
                @include('contracts.code-input', ['id' => $prefix.'-code'])
                @error('consent')<span class="auth-field-error">{{ $message }}</span>@enderror
                <div class="auth-options"><button type="submit" class="auth-link" form="auth-challenge-resend">Отправить код ещё раз</button></div>
            @else
                <span class="auth-field-error" data-error-for="code">{{ $activeForm ? $errors->first('code') : '' }}</span>
            @endif
            @if($mode === 'register' && $configured)
                <input type="hidden" name="consent_version_id" value="{{ $authConsent->id }}">
                <div class="auth-agreement">
                    <input id="{{ $prefix }}-consent" type="checkbox" name="consent" value="1" @checked(old('consent'))>
                    <label for="{{ $prefix }}-consent">Даю согласие на обработку персональных данных. <a href="{{ route('contracts.consent', $authConsent->id) }}" target="_blank" rel="noopener">Читать согласие</a></label>
                </div>
                <span class="auth-field-error" data-error-for="consent">{{ $errors->first('consent') ?: $errors->first('consent_version_id') }}</span>
            @elseif($mode === 'register')
                <p role="status">Регистрация временно недоступна. Согласие на обработку персональных данных ещё не опубликовано.</p>
            @endif
            @if(in_array($mode, ['register', 'reset']))
                <small>От 8 до 64 символов, хотя бы одна буква и одна цифра.</small>
            @endif
            <button type="submit" class="auth-submit" @disabled($mode === 'register' && ! $configured)>{{ $button }}</button>
        </form>
        @if($mode === 'challenge')
            <form id="auth-challenge-resend" method="post" action="{{ route('auth.resend', $modePurpose) }}">@csrf</form>
        @endif
        @if($mode === 'login')
            <div class="auth-options"><a href="{{ route('password.request') }}" data-auth-open="forgot">Забыли пароль?</a></div>
            <div class="auth-switch"><span>Нет аккаунта?</span> <a href="{{ route('register') }}">Зарегистрироваться</a></div>
        @elseif(in_array($mode, ['register', 'forgot']))
            <div class="auth-switch"><a href="{{ route('login') }}" @unless($activeForm) data-auth-open="login" @endunless>Войти</a></div>
        @elseif($mode === 'challenge')
            <div class="auth-switch">
                <a href="{{ route(match($modePurpose) {'register' => 'register', 'password' => 'password.request', default => 'login'}) }}">Изменить данные</a>
            </div>
        @endif
    </div>
</section>
