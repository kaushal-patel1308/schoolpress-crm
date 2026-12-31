<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $fillable = ['name', 'class_id', 'start_date', 'start_time', 'end_date', 'end_time', 'created_by'];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'exam_subject', 'exam_id', 'subject_id')
            ->withPivot(['exam_date', 'start_time', 'end_time', 'room']);
    }

    public function coefficients()
    {
        return $this->hasMany(ExamCoefficient::class, 'exam_id');
    }
}
