<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Child extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'firstname',
        'lastname',
        'patronymic',
        'birthdate',
        'branch_id',
    ];

    protected function casts(): array
    {
        return ['representation_confirmed_at' => 'datetime'];
    }

    public static function majorityCutoff(): string
    {
        return Carbon::now(config('documents.club_timezone'))->subYearsNoOverflow(18)->toDateString();
    }

    public function isAdult(): bool
    {
        return $this->birthdate <= self::majorityCutoff();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    #[Scope]
    protected function visibleToCoach(Builder $query, User $coach): Builder
    {
        $query->whereNull('archived_at');
        if ($coach->hasRole('superadmin')) {
            return $query;
        }

        $scopes = $coach->coachAssignments()->get();

        return $query->whereHas('currentEnrollment.trainingGroup', function (Builder $group) use ($scopes): void {
            $group->where(fn (Builder $scope) => $scope
                ->whereIn('training_groups.id', $scopes->pluck('training_group_id')->filter())
                ->orWhereIn('training_groups.branch_id', $scopes->pluck('branch_id')->filter())
                ->orWhereIn('training_groups.sport_section_id', $scopes->pluck('sport_section_id')->filter()));
        });
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(AthleteInvitation::class);
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(AthleteMeasurement::class)->latest('measured_on')->latest('id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(GroupEnrollment::class);
    }

    public function currentEnrollment(): HasOne
    {
        return $this->hasOne(GroupEnrollment::class)->whereNull('ended_at');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
