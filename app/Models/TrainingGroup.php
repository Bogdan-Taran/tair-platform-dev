<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingGroup extends Model
{
    protected $fillable = ['name', 'branch_id', 'sport_section_id'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function sportSection(): BelongsTo
    {
        return $this->belongsTo(SportSection::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(GroupLesson::class)->orderBy('weekday')->orderBy('starts_at');
    }
}
