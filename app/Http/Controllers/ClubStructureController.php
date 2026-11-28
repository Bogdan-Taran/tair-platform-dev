<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Child;
use App\Models\SportSection;
use App\Models\TrainingGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClubStructureController extends Controller
{
    public function index(): View
    {
        return view('admin.club', [
            'branches' => Branch::orderBy('branch_name')->get(),
            'sections' => SportSection::orderBy('name')->get(),
            'groups' => TrainingGroup::with(['branch', 'sportSection'])->orderBy('name')->get(),
            'athletes' => Child::whereNull('archived_at')->with('currentEnrollment.trainingGroup')
                ->orderBy('lastname')->orderBy('firstname')->paginate(25)->withQueryString(),
        ]);
    }

    public function branch(Request $request, ?Branch $branch = null): RedirectResponse
    {
        $data = $request->validate([
            'branch_name' => ['required', 'string', 'max:255'],
            'branch_address' => ['required', 'string', 'max:255'],
            'branch_photo_path' => ['nullable', 'url:https', 'max:255'],
        ]);
        ($branch ?? new Branch)->fill($data)->save();

        return back()->with('status', 'Филиал сохранён.');
    }

    public function section(Request $request, ?SportSection $sportSection = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('sport_sections')->ignore($sportSection?->id)],
        ]);
        ($sportSection ?? new SportSection)->fill($data)->save();

        return back()->with('status', 'Секция сохранена.');
    }

    public function group(Request $request, ?TrainingGroup $trainingGroup = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('training_groups')
                ->where('branch_id', $request->integer('branch_id'))
                ->where('sport_section_id', $request->integer('sport_section_id'))
                ->ignore($trainingGroup?->id)],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'sport_section_id' => ['required', 'integer', 'exists:sport_sections,id'],
        ]);
        $trainingGroup ??= new TrainingGroup;
        $trainingGroup->fill($data);
        if ($trainingGroup->exists && $trainingGroup->isDirty(['branch_id', 'sport_section_id'])) {
            return back()->withErrors(['name' => 'Для другого филиала или секции создайте группу и переведите спортсменов.']);
        }
        $trainingGroup->save();

        return back()->with('status', 'Группа сохранена.');
    }

    public function enroll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'child_id' => ['required', 'integer', 'exists:children,id'],
            'training_group_id' => ['required', 'integer', 'exists:training_groups,id'],
        ]);

        DB::transaction(function () use ($data): void {
            $athlete = Child::whereNull('archived_at')->lockForUpdate()->findOrFail($data['child_id']);
            $group = TrainingGroup::findOrFail($data['training_group_id']);
            $current = $athlete->currentEnrollment()->lockForUpdate()->first();
            if ($current?->training_group_id === $group->id) {
                return;
            }

            $effectiveAt = now();
            $current?->update(['ended_at' => $effectiveAt]);
            $athlete->enrollments()->create(['training_group_id' => $group->id, 'started_at' => $effectiveAt]);
            $athlete->update(['branch_id' => $group->branch_id]);
            AuditLog::record('group.enrolled', 'child', $athlete->id, [
                'previous_group_id' => $current?->training_group_id,
                'group_id' => $group->id,
            ]);
        });

        return back()->with('status', 'Зачисление сохранено.');
    }
}
