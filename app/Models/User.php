<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    public const CLIENT = 1;

    public const ADMIN = 2;

    public const UPDATED_AT = null;

    protected $fillable = ['email', 'phone', 'firstname', 'lastname', 'patronymic', 'birth_date', 'password_hash', 'email_verified_at'];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'email_verified_at' => 'datetime'];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function fullName(): string
    {
        return trim("$this->lastname $this->firstname $this->patronymic");
    }

    public function isAdmin(): bool
    {
        return (int) $this->role_id === self::ADMIN;
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'parent_id');
    }
}
