<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['kind', 'version', 'title', 'body', 'valid_days', 'validity_mode'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function expiresAt(CarbonInterface $signedAt): ?CarbonInterface
    {
        return match ($this->validity_mode) {
            'calendar_year' => $signedAt->avoidMutation()->setTimezone(config('documents.club_timezone'))
                ->startOfDay()->addYearNoOverflow()->setTimezone(config('app.timezone')),
            'month_end' => $signedAt->avoidMutation()->endOfMonth(),
            'days' => $this->valid_days ? $signedAt->avoidMutation()->addDays($this->valid_days) : null,
            default => null,
        };
    }
}
