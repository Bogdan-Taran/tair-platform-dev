<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AthleteMeasurement extends Model
{
    protected $fillable = ['recorded_by', 'measured_on', 'height_cm', 'weight_kg', 'source'];

    protected function casts(): array
    {
        return ['measured_on' => 'date', 'height_cm' => 'decimal:1', 'weight_kg' => 'decimal:2'];
    }
}
