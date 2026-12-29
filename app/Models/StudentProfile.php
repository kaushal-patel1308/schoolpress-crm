<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    protected $fillable = [
        'user_id', 'roll_no', 'gender', 'dob', 'doj', 'blood_group', 'address', 'city', 'country', 'zipcode',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
