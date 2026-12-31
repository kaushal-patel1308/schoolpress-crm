<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Exam;
use App\Models\PaymentFile;
use App\Models\SchoolClass;
use App\Models\SchoolNotification;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user  = $request->user();
        $roles = $user->getRoleNames();

        $stats = [
            'students' => User::role('Student')->count(),
            'teachers' => User::role('Instructor')->count(),
            'classes'  => SchoolClass::count(),
            'subjects' => Subject::count(),
            'exams'    => Exam::count(),
            'submitted_payments' => PaymentFile::where('status', 'submitted')->count(),
        ];

        $events = Event::with('audiences')
            ->orderBy('start_at')
            ->get()
            ->filter(fn ($ev) => $this->canViewEvent($ev, $user, $roles))
            ->values();

        $exams = Exam::with(['schoolClass:id,name', 'subjects:id,name'])
            ->where(function ($q) {
                $q->whereNotNull('start_date')
                    ->orWhereHas('subjects', fn ($sq) => $sq->whereNotNull('exam_subject.exam_date'));
            })
            ->orderBy('start_date')
            ->get();

        $notifications = SchoolNotification::with('schoolClass:id,name')
            ->visibleTo($user)
            ->latest()
            ->take(5)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats'         => $stats,
            'events'        => $events,
            'exams'         => $exams,
            'notifications' => $notifications,
        ]);
    }

    private function canViewEvent(Event $event, User $user, $roles): bool
    {
        if ($user->can('events.manage')) {
            return true;
        }
        if ($event->audiences->isEmpty()) {
            return true;
        }
        foreach ($event->audiences as $aud) {
            if ($aud->audience_type === 'everyone') {
                return true;
            }
            if ($aud->audience_type === 'teachers' && $roles->contains('Instructor')) {
                return true;
            }
            if ($aud->audience_type === 'students' && ($roles->contains('Student') || $roles->contains('Parent'))) {
                return true;
            }
            if ($aud->audience_type === 'specific_students' && (int) $aud->target_id === $user->id) {
                return true;
            }
            if ($aud->audience_type === 'specific_teachers' && (int) $aud->target_id === $user->id) {
                return true;
            }
            if ($aud->audience_type === 'specific_roles' && $roles->contains($aud->target_role)) {
                return true;
            }
            if ($aud->audience_type === 'specific_classes') {
                $classIds = $user->activeEnrollments()->pluck('class_id')->filter()->all();
                if (in_array((int) $aud->target_id, array_map('intval', $classIds), true)) {
                    return true;
                }
            }
        }
        return false;
    }
}
