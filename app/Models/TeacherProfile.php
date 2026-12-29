<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherProfile extends Model
{
    protected $fillable = [
        'user_id', 'emp_code', 'qualification', 'position', 'working_hours',
        'gender', 'dob', 'doj', 'blood_group', 'address', 'city', 'country', 'zipcode',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
