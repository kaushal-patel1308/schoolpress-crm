<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentFile extends Model
{
    protected $fillable = [
        'box_id', 'student_id', 'file_name', 'stored_name', 'relative_path',
        'mime_type', 'file_size', 'status', 'uploaded_at', 'submitted_at',
    ];

    protected $casts = [
        'uploaded_at'  => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function box()
    {
        return $this->belongsTo(PaymentBox::class, 'box_id');
    }
}
