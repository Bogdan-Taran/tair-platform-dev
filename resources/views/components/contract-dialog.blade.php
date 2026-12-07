@props(['title', 'id', 'open' => false, 'back' => null])
<dialog class="ct-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if($open) data-open open @endif>
    @if($back)
        <a class="ct-close" href="{{ $back }}" aria-label="Закрыть">×</a>
    @else
        <form method="dialog" class="ct-close"><button type="submit" class="ct-link" aria-label="Закрыть">×</button></form>
    @endif
    <h2 id="{{ $id }}-title">{{ $title }}</h2>
    {{ $slot }}
</dialog>
