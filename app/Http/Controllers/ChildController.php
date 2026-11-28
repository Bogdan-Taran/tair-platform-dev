<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChildRequest;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Child;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChildController extends Controller
{
    public function create(): View
    {
        return view('children.edit', ['child' => new Child, 'branches' => Branch::orderBy('branch_name')->get()]);
    }

    public function store(ChildRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $child = $request->user()->children()->make($request->safe()->except('representation_confirmed'));
            $child->forceFill(['representation_confirmed_at' => now()])->save();
            AuditLog::record('representation.confirmed', 'child', $child->id);
        });

        return redirect()->route('dashboard')->with('status', 'Ребёнок добавлен.');
    }

    public function edit(Request $request, Child $child): View
    {
        abort_unless($child->user_id === $request->user()->id, 404);

        $child->load(['branch', 'currentEnrollment.trainingGroup.lessons', 'currentEnrollment.trainingGroup.sportSection']);

        return view('children.edit', ['child' => $child, 'branches' => Branch::orderBy('branch_name')->get()]);
    }

    public function update(ChildRequest $request, Child $child): RedirectResponse
    {
        abort_unless($child->user_id === $request->user()->id, 404);
        DB::transaction(function () use ($request, $child): void {
            $child = $request->user()->children()->lockForUpdate()->findOrFail($child->id);
            abort_if($child->isAdult(), 403);
            abort_if($child->archived_at, 409, 'Сначала восстановите профиль ребёнка.');
            $data = $request->validated();
            if ($child->currentEnrollment()->exists()) {
                unset($data['branch_id']);
            }
            $child->update($data);
        });

        return redirect()->route('dashboard')->with('status', 'Данные ребёнка сохранены.');
    }

    public function archive(Request $request, Child $child): RedirectResponse
    {
        abort_unless($child->user_id === $request->user()->id, 404);
        $request->validate(['archived' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $child): void {
            $child = $request->user()->children()->lockForUpdate()->findOrFail($child->id);
            abort_if($child->isAdult(), 403);
            $child->forceFill(['archived_at' => $request->boolean('archived') ? now() : null])->save();
        });

        return redirect()->route('dashboard')->with('status', $request->boolean('archived') ? 'Профиль ребёнка в архиве.' : 'Профиль ребёнка восстановлен.');
    }
}
