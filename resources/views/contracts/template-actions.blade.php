<div class="ct-actions">
    @unless(request()->routeIs('admin.templates.show'))
        <a class="ct-btn" href="{{ route('admin.templates.show', $version->id) }}">Открыть</a>
    @endunless
    @if(!$version->retired_at)
        <a class="ct-btn" href="{{ route('admin.templates.edit', $version->id) }}">Редактировать</a>
        <button class="ct-btn" type="button" data-dialog="share-{{ $version->id }}">Ссылка для подписания</button>
        <button class="ct-btn" type="button" data-dialog="retire-{{ $version->id }}">Вывести из эксплуатации</button>
    @endif
    @if(!$version->contract_count)
        <button class="ct-btn ct-btn--danger" type="button" data-dialog="delete-{{ $version->id }}">Удалить</button>
    @endif
</div>
@if(!$version->retired_at)
    <x-contract-dialog :id="'share-'.$version->id" title="Приглашение на подписание">
        <p class="ct-muted">Отправьте общую ссылку в чат. По ней смогут подписать договор несколько клиентов.</p>
        <label class="ct-copy-value"><span class="ct-muted">Общая ссылка</span>
            <input class="ct-copy-value" id="link-{{ $version->id }}" type="url" readonly value="{{ route('contracts.sign', $version->public_link_key) }}">
        </label>
        <div class="ct-actions">
            <button type="button" class="ct-btn ct-btn--primary" data-copy="link-{{ $version->id }}">Скопировать ссылку</button>
        </div>
        <p class="ct-muted" role="status" data-copy-status></p>
    </x-contract-dialog>
    <x-contract-dialog :id="'retire-'.$version->id" title="Вывести из эксплуатации?">
        <p class="ct-muted">По ссылке перестанет открываться форма подписания. Подписанные документы будут доступны в реестре.</p>
        <form method="post" action="{{ route('admin.templates.retire', $version->id) }}">
            @csrf @method('PATCH')
            <div class="ct-actions">
                <button class="ct-btn ct-btn--primary">Вывести из эксплуатации</button>
                <button type="button" class="ct-btn" data-close-dialog>Отмена</button>
            </div>
        </form>
    </x-contract-dialog>
@endif
@if(!$version->contract_count)
    <x-contract-dialog :id="'delete-'.$version->id" title="Удалить версию шаблона?">
        <p class="ct-muted">Удаление доступно для версий, с которыми не связаны договоры.</p>
        <form method="post" action="{{ route('admin.templates.delete', $version->id) }}">
            @csrf @method('DELETE')
            <div class="ct-actions">
                <button class="ct-btn ct-btn--danger">Удалить</button>
                <button type="button" class="ct-btn" data-close-dialog>Отмена</button>
            </div>
        </form>
    </x-contract-dialog>
@endif
