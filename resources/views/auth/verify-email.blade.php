<x-guest-layout>
    <h1 class="mb-4 text-xl font-semibold">Подтвердите электронную почту</h1>
    <p class="mb-4 text-sm text-gray-600">
        Перейдите по ссылке из письма, чтобы открыть личный кабинет. Если письма нет, запросите новую ссылку.
        Если в адресе опечатка, <a href="{{ route('profile.edit') }}" class="underline">исправьте его в профиле</a>.
    </p>

    @if (session('verification-delivery-failed'))
        <p role="alert" class="mb-4 text-sm text-red-600">
            Не удалось отправить письмо. Попробуйте отправить его ещё раз.
        </p>
    @elseif (session('status') === 'verification-link-sent')
        <p role="status" class="mb-4 text-sm text-green-600">
            Новая ссылка отправлена на вашу почту.
        </p>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button>
                    Отправить письмо ещё раз
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                Выйти
            </button>
        </form>
    </div>
</x-guest-layout>
