<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkField extends Model
{
    protected $fillable = ['subject_id', 'label'];

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
