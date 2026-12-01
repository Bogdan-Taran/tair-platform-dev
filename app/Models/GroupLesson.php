<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupLesson extends Model
{
    protected $fillable = ['weekday', 'starts_at', 'ends_at'];
}
