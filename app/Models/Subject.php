<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $fillable = [
        'code', 'name', 'book_name', 'description', 'max_mark', 'pass_mark', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function classes()
    {
        return $this->belongsToMany(SchoolClass::class, 'class_subject', 'subject_id', 'class_id')
            ->withPivot('instructor_id')
            ->withTimestamps();
    }

    public function markFields()
    {
        return $this->hasMany(MarkField::class, 'subject_id');
    }
}
