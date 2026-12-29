<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkingHour extends Model
{
    protected $fillable = ['label', 'begin_time', 'end_time', 'type', 'sort_order'];
}
