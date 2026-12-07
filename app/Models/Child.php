<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Child extends Model
{
    public $timestamps = false;

    protected $dateFormat = 'Y-m-d';

    protected $fillable = ['firstname', 'lastname', 'patronymic', 'birth_date'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function fullName(): string
    {
        return trim("$this->lastname $this->firstname $this->patronymic");
    }
}
