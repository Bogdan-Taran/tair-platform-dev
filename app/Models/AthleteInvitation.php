<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AthleteInvitation extends Model
{
    protected $fillable = ['purpose', 'invited_by', 'email', 'token_hash', 'expires_at', 'accepted_at', 'revoked_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'accepted_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function canBeAccepted(): bool
    {
        return ! $this->accepted_at && ! $this->revoked_at && $this->expires_at->gt(now());
    }
}
