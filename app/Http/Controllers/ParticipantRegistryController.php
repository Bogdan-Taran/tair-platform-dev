<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Child;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ParticipantRegistryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', Rule::in(['representative', 'adult', 'minor'])],
            'status' => ['nullable', Rule::in(['active', 'pending', 'archived', 'blocked'])],
            'sort' => ['nullable', Rule::in(['name', 'birthdate', 'created_at'])],
        ]);
        $q = trim($filters['q'] ?? '');
        $type = $filters['type'] ?? null;
        $status = $filters['status'] ?? null;

        $athletes = Child::query()->selectRaw("'athlete' AS entity, id, lastname, firstname, birthdate, created_at");
        $representatives = User::whereHas('children', fn (Builder $children) => $children->whereNull('athlete_user_id'))
            ->selectRaw("'representative' AS entity, id, lastname, firstname, birthdate, created_at");
        if ($q !== '') {
            $contacts = fn (Builder $people) => $people->whereLike('email', '%'.$q.'%')->orWhereLike('phone', '%'.$q.'%');
            $name = function (Builder $people) use ($q): void {
                foreach (preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) as $term) {
                    $people->where(fn (Builder $row) => $row->whereLike('firstname', '%'.$term.'%')
                        ->orWhereLike('lastname', '%'.$term.'%')->orWhereLike('patronymic', '%'.$term.'%'));
                }
            };
            $athletes->where(fn (Builder $rows) => $rows->where($name)->orWhereHas('user', $contacts));
            $representatives->where(fn (Builder $rows) => $rows->where($name)->orWhere($contacts));
        }

        if ($type === 'representative') {
            $athletes->whereRaw('1 = 0');
        } elseif ($type) {
            $athletes->where('birthdate', $type === 'adult' ? '<=' : '>', Child::majorityCutoff());
            $representatives->whereRaw('1 = 0');
        }

        match ($status) {
            'active' => $athletes->whereNotNull('user_id')->whereNull('archived_at')->whereHas('user', fn (Builder $user) => $user->whereNull('blocked_at')),
            'pending' => $athletes->whereNull('user_id')->whereNull('archived_at'),
            'archived' => $athletes->whereNotNull('archived_at'),
            'blocked' => $athletes->whereNull('archived_at')->whereHas('user', fn (Builder $user) => $user->whereNotNull('blocked_at')),
            default => null,
        };
        match ($status) {
            'active' => $representatives->whereNull('blocked_at'),
            'blocked' => $representatives->whereNotNull('blocked_at'),
            'pending', 'archived' => $representatives->whereRaw('1 = 0'),
            default => null,
        };

        $rows = DB::query()->fromSub($athletes->toBase()->unionAll($representatives->toBase()), 'participants');
        $sort = $filters['sort'] ?? 'created_at';
        if ($sort === 'name') {
            $rows->orderBy('lastname')->orderBy('firstname');
        } else {
            $rows->orderBy($sort, $sort === 'created_at' ? 'desc' : 'asc');
        }
        $people = $rows->orderBy('entity')->orderBy('id')->paginate(25)->withQueryString();
        $athleteCards = Child::with(['user', 'branch'])->whereKey($people->getCollection()->where('entity', 'athlete')->pluck('id')->all())->get()->keyBy('id');
        $accounts = User::whereKey($people->getCollection()->where('entity', 'representative')->pluck('id')->all())->get()->keyBy('id');

        return view('admin.participants.index', compact('people', 'athleteCards', 'accounts', 'filters'));
    }

    public function create(): View
    {
        return view('admin.participants.edit', ['child' => new Child, 'branches' => Branch::orderBy('branch_name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->cardData($request);
        $child = DB::transaction(function () use ($data): Child {
            $child = Child::create($data);
            AuditLog::record('athlete.created_unclaimed', 'child', $child->id);

            return $child;
        });

        return redirect()->route('admin.participants.edit', $child)->with('status', 'Карточка создана. Отправьте владельцу приглашение.');
    }

    public function edit(Child $child): View
    {
        $child->load(['user', 'currentEnrollment.trainingGroup.lessons']);
        $measurements = $child->measurements()->paginate(10);

        return view('admin.participants.edit', [
            'child' => $child, 'branches' => Branch::orderBy('branch_name')->get(), 'measurements' => $measurements,
            'canMeasure' => ! $child->archived_at,
        ]);
    }

    public function update(Request $request, Child $child): RedirectResponse
    {
        $data = $this->cardData($request);
        $data += $request->validate(['archived' => ['required', 'boolean']]);

        DB::transaction(function () use ($child, $data, $request): void {
            $child = Child::lockForUpdate()->findOrFail($child->id);
            if ($child->currentEnrollment()->exists()) {
                unset($data['branch_id']);
            }
            $wasArchived = $child->archived_at !== null;
            $child->fill($data);
            $child->forceFill(['archived_at' => $request->boolean('archived') ? ($child->archived_at ?? now()) : null])->save();
            if (! $wasArchived && $child->archived_at) {
                $child->invitations()->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }
            AuditLog::record('athlete.updated', 'child', $child->id, ['archived' => $child->archived_at !== null]);
        });

        return back()->with('status', 'Карточка сохранена.');
    }

    private function cardData(Request $request): array
    {
        return $request->validate([
            'firstname' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'patronymic' => ['nullable', 'string', 'max:255'],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before:today'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);
    }
}
