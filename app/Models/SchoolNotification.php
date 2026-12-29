<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SchoolNotification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'title', 'message', 'audience_type', 'class_id', 'target_role', 'send_email', 'emailed_count', 'created_by',
    ];

    protected $casts = [
        'send_email' => 'boolean',
    ];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('notifications.manage')) {
            return $query;
        }

        $roles    = $user->getRoleNames()->values()->all();
        $classIds = $user->activeEnrollments()->pluck('class_id')->filter()->map(fn ($v) => (int) $v)->all();

        return $query->where(function (Builder $q) use ($roles, $classIds) {
            $q->where('audience_type', 'everyone');

            if (in_array('Student', $roles, true)) {
                $q->orWhere('audience_type', 'students');
            }
            if (in_array('Parent', $roles, true)) {
                $q->orWhereIn('audience_type', ['students', 'parents']);
            }
            if (in_array('Instructor', $roles, true)) {
                $q->orWhere('audience_type', 'teachers');
            }
            if (!empty($roles)) {
                $q->orWhere(function (Builder $rq) use ($roles) {
                    $rq->where('audience_type', 'specific_role')
                       ->whereIn('target_role', $roles);
                });
            }
            if (!empty($classIds)) {
                $q->orWhere(function (Builder $cq) use ($classIds) {
                    $cq->where('audience_type', 'class')
                       ->whereIn('class_id', $classIds);
                });
            }
        });
    }
}
