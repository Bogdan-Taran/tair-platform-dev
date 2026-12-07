<form class="ct-form" method="post" action="{{ $child ? route('children.update', $child) : route('children.store') }}" novalidate>
    @csrf
    @if($child) @method('PATCH') @endif
    <x-contract-field :id="$prefix.'-child-name'" name="child_name" label="ФИО ребёнка" :value="$child?->fullName()" placeholder="Фамилия Имя Отчество" />
    <x-contract-field :id="$prefix.'-birth-date'" name="child_birth_date" label="Дата рождения" :value="$child?->birth_date->format('d.m.Y')" placeholder="ДД.ММ.ГГГГ" inputmode="numeric" data-date />
    <div class="ct-actions">
        <button class="ct-btn ct-btn--primary" type="submit">{{ $child ? 'Сохранить' : 'Добавить' }}</button>
        @if($child)
            <a class="ct-btn" href="{{ route('children.index') }}">Отмена</a>
        @else
            <button class="ct-btn" type="button" data-close-dialog>Отмена</button>
        @endif
    </div>
</form>
