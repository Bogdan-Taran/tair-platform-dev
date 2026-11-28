<?php

namespace App\Models;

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
