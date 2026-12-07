<article class="ct-paper">
    <h2>{{ $name }}</h2>
    @if($meta ?? null)<p>{{ $meta }}</p>@endif
    <div class="ct-paper__text">{{ $body }}</div>
</article>
