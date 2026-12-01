<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\SportSection;
use App\Models\TrainingGroup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class StaffAccessController extends Controller
{
    public const ROLES = ['user' => 'Клиент', 'trainer' => 'Тренер', 'admin' => 'Администратор'];

    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $q = trim($filters['q'] ?? '');

        return view('admin.access', [
            'people' => User::with(['roles', 'coachAssignments.branch', 'coachAssignments.sportSection', 'coachAssignments.trainingGroup.branch'])
                ->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'superadmin'))
                ->when($q !== '', fn ($people) => $people->where(fn ($names) => $names->whereLike('lastname', '%'.$q.'%')
                    ->orWhereLike('email', '%'.$q.'%')))->orderBy('lastname')->paginate(20)->withQueryString(),
            'branches' => Branch::orderBy('branch_name')->get(),
            'sections' => SportSection::orderBy('name')->get(),
            'groups' => TrainingGroup::with('branch')->orderBy('name')->get(),
            'q' => $q,
        ]);
    }

    public function role(Request $request, User $user): RedirectResponse
    {
        $role = $request->validate(['role' => ['required', Rule::in(array_keys(self::ROLES))]])['role'];
        DB::transaction(function () use ($user, $role): void {
            $user = User::lockForUpdate()->findOrFail($user->id);
            abort_if($user->hasRole('superadmin'), 403);
            $old = $user->getRoleNames()->all();
            $new = Role::findOrCreate($role, 'web');
            $user->syncRoles([$new]);
            if ($role !== 'trainer') {
                $user->coachAssignments()->delete();
            }
            AuditLog::record('access.role_changed', 'user', $user->id, ['previous' => $old, 'role' => $role]);
        });

        return back()->with('status', 'Роль сохранена.');
    }

    public function grant(Request $request, User $user): RedirectResponse
    {
        $tables = ['branch_id' => 'branches', 'sport_section_id' => 'sport_sections', 'training_group_id' => 'training_groups'];
        $data = $request->validate(['scope_type' => ['required', Rule::in(array_keys($tables))], 'scope_id' => ['required', 'integer']]);
        $scope = $data['scope_type'];
        $request->validate(['scope_id' => ['exists:'.$tables[$scope].',id']]);

        DB::transaction(function () use ($user, $scope, $data): void {
            $user = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($user->hasRole('trainer'), 403);
            $assignment = $user->coachAssignments()->firstOrCreate([$scope => $data['scope_id']]);
            if ($assignment->wasRecentlyCreated) {
                AuditLog::record('access.scope_granted', 'coach_assignment', $assignment->id, [
                    'user_id' => $user->id, $scope => $data['scope_id'],
                ]);
            }
        });

        return back()->with('status', 'Область доступа добавлена.');
    }

    public function revoke(User $user, int $assignment): RedirectResponse
    {
        DB::transaction(function () use ($user, $assignment): void {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $scope = $user->coachAssignments()->findOrFail($assignment);
            $scope->delete();
            AuditLog::record('access.scope_revoked', 'coach_assignment', $assignment, ['user_id' => $user->id]);
        });

        return back()->with('status', 'Область доступа отозвана.');
    }
}
