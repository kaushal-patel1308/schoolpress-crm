<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveDay extends Model
{
    protected $fillable = ['class_id', 'leave_date', 'description'];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
