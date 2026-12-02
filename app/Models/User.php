<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['firstname', 'lastname', 'patronymic', 'email', 'phone', 'birthdate', 'password', 'account_type'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'blocked_at' => 'datetime',
            'session_version' => 'integer',
        ];
    }

    public function children()
    {
        return $this->hasMany(Child::class);
    }

    public function canManageClub(): bool
    {
        return $this->hasAnyRole(['admin', 'superadmin']);
    }

    public function coachAssignments(): HasMany
    {
        return $this->hasMany(CoachAssignment::class);
    }

    public function athleteCard(): HasOne
    {
        return $this->hasOne(Child::class, 'athlete_user_id');
    }

    public function passportDetail()
    {
        return $this->hasOne(PassportDetail::class);
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }
}
