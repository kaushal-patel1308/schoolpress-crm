<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = ['title', 'description', 'start_at', 'end_at', 'color', 'is_public', 'created_by'];

    protected $casts = [
        'is_public' => 'boolean',
        'start_at'  => 'datetime:Y-m-d\TH:i:s',
        'end_at'    => 'datetime:Y-m-d\TH:i:s',
    ];

    public function audiences()
    {
        return $this->hasMany(EventAudience::class, 'event_id');
    }
}
