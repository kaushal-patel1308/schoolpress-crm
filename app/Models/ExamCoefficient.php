<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamCoefficient extends Model
{
    protected $fillable = ['class_id', 'subject_id', 'exam_id', 'weight'];

    public function exam()
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
