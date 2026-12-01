@forelse($lessons as $lesson)
    <p>{{ \App\Http\Controllers\GroupScheduleController::WEEKDAYS[$lesson->weekday] }}
        {{ substr($lesson->starts_at, 0, 5) }}–{{ substr($lesson->ends_at, 0, 5) }}</p>
@empty
    <p>Расписание группы пока не опубликовано.</p>
@endforelse
