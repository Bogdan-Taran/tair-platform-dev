<?php

namespace App\Http\Controllers;

use App\Models\Child;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AthleteMeasurementController extends Controller
{
    public function store(Request $request, Child $child): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($child->user_id === $actor->id || $actor->hasRole('admin'), 404);
        $today = Carbon::now(config('documents.club_timezone'))->toDateString();
        $data = $request->validate([
            'measured_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'height_cm' => ['nullable', 'required_without:weight_kg', 'numeric', 'between:20,300', 'decimal:0,1'],
            'weight_kg' => ['nullable', 'required_without:height_cm', 'numeric', 'between:1,700', 'decimal:0,2'],
        ]);

        DB::transaction(function () use ($actor, $child, $data): void {
            $athlete = Child::lockForUpdate()->findOrFail($child->id);
            $admin = $actor->hasRole('admin');
            abort_unless($admin || $athlete->user_id === $actor->id, 404);
            abort_if($athlete->archived_at, 409);
            abort_if(! $admin && $athlete->isAdult() && $athlete->athlete_user_id !== $actor->id, 403);
            $athlete->measurements()->create($data + [
                'recorded_by' => $actor->id,
                'source' => $admin ? 'admin' : ($athlete->athlete_user_id === $actor->id ? 'athlete' : 'representative'),
            ]);
        });

        return back()->with('status', 'Измерение сохранено.');
    }
}
