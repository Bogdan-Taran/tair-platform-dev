<?php

namespace App\Http\Controllers;

use App\Models\TrainingGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GroupScheduleController extends Controller
{
    public const WEEKDAYS = [1 => 'Понедельник', 2 => 'Вторник', 3 => 'Среда', 4 => 'Четверг',
        5 => 'Пятница', 6 => 'Суббота', 7 => 'Воскресенье'];

    public function edit(TrainingGroup $trainingGroup): View
    {
        return view('admin.group-schedule', ['group' => $trainingGroup->load(['branch', 'lessons'])]);
    }

    public function store(Request $request, TrainingGroup $trainingGroup): RedirectResponse
    {
        $data = $request->validate([
            'weekday' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
        ]);

        DB::transaction(function () use ($trainingGroup, $data): void {
            $group = TrainingGroup::lockForUpdate()->findOrFail($trainingGroup->id);
            $group->lessons()->updateOrCreate(
                ['weekday' => $data['weekday'], 'starts_at' => $data['starts_at'].':00'],
                ['ends_at' => $data['ends_at'].':00'],
            );
        });

        return back()->with('status', 'Занятие сохранено.');
    }

    public function destroy(TrainingGroup $trainingGroup, int $lesson): RedirectResponse
    {
        $trainingGroup->lessons()->findOrFail($lesson)->delete();

        return back()->with('status', 'Занятие удалено.');
    }
}
