<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Contract extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['signed_at' => 'datetime', 'expires_at' => 'datetime', 'signed_text' => 'encrypted'];
    }

    public function status(): string
    {
        if (! $this->signed_at) {
            return 'pending';
        }

        return $this->expires_at?->isPast() ? 'expired' : 'active';
    }
}
