<section class="account-record">
    <h2>Измерения</h2>
    @if($canMeasure)
        <form method="post" action="{{ route('athlete-card.measurements', $child) }}">
            @csrf
            <label>Дата <input type="date" name="measured_on" value="{{ old('measured_on', now(config('documents.club_timezone'))->toDateString()) }}" required></label>
            <label>Рост, см <input type="number" name="height_cm" value="{{ old('height_cm') }}" min="20" max="300" step="0.1"></label>
            <label>Вес, кг <input type="number" name="weight_kg" value="{{ old('weight_kg') }}" min="1" max="700" step="0.01"></label>
            <button>Добавить измерение</button>
        </form>
    @endif
    @forelse($measurements as $measurement)
        <p>{{ $measurement->measured_on->format('d.m.Y') }}
            @if($measurement->height_cm !== null) · Рост {{ $measurement->height_cm }} см @endif
            @if($measurement->weight_kg !== null) · Вес {{ $measurement->weight_kg }} кг @endif
        </p>
    @empty
        <p>Измерений пока нет.</p>
    @endforelse
    {{ $measurements->links() }}
</section>
