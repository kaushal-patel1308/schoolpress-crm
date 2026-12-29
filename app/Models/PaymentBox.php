<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentBox extends Model
{
    protected $fillable = ['student_id', 'box_number', 'box_label', 'is_custom', 'reupload_allowed', 'created_by'];

    protected $casts = [
        'is_custom'        => 'boolean',
        'reupload_allowed' => 'boolean',
    ];

    public function file()
    {
        return $this->hasOne(PaymentFile::class, 'box_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
