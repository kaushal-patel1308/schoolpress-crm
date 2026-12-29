<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    protected $table = 'school_classes';

    protected $fillable = [
        'name', 'code', 'capacity', 'incharge_teacher_id', 'academic_year', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function inchargeTeacher()
    {
        return $this->belongsTo(User::class, 'incharge_teacher_id');
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'class_subject', 'class_id', 'subject_id')
            ->withPivot('instructor_id')
            ->withTimestamps();
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'class_id');
    }
}
