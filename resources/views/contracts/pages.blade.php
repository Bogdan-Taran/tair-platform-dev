@if($items->hasPages())
    <nav class="ct-pages" aria-label="Страницы">
        @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}" class="ct-btn">Назад</a>@endif
        <p>Страница {{ $items->currentPage() }} из {{ $items->lastPage() }}</p>
        @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}" class="ct-btn">Далее</a>@endif
    </nav>
@endif
