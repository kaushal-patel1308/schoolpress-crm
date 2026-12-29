<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AnnouncementMail;
use App\Models\Event;
use App\Models\EventAudience;
use App\Models\SchoolClass;
use App\Models\SchoolNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class EventNotifyController extends Controller
{
    public function events(Request $request)
    {
        $user   = $request->user();
        $roles  = $user->getRoleNames();
        $events = Event::with('audiences')->orderBy('start_at')->get();

        if (!$user->can('events.manage')) {
            $classIds = $user->activeEnrollments()->pluck('class_id')->filter()->map(fn ($v) => (int) $v)->all();
            $events = $events->filter(function ($ev) use ($user, $roles, $classIds) {
                if ($ev->audiences->isEmpty()) return true;
                foreach ($ev->audiences as $a) {
                    if ($a->audience_type === 'everyone') return true;
                    if ($a->audience_type === 'teachers' && $roles->contains('Instructor')) return true;
                    if ($a->audience_type === 'students' && ($roles->contains('Student') || $roles->contains('Parent'))) return true;
                    if ($a->audience_type === 'specific_students' && (int) $a->target_id === $user->id) return true;
                    if ($a->audience_type === 'specific_teachers' && (int) $a->target_id === $user->id) return true;
                    if ($a->audience_type === 'specific_classes' && in_array((int) $a->target_id, $classIds, true)) return true;
                    if ($a->audience_type === 'specific_roles' && $roles->contains($a->target_role)) return true;
                }
                return false;
            })->values();
        }

        return Inertia::render('Admin/Portal/Events', [
            'events'      => $events,
            'classes'     => SchoolClass::orderBy('name')->get(['id', 'name']),
            'students'    => User::role('Student')->orderBy('name')->get(['id', 'name']),
            'instructors' => User::role('Instructor')->orderBy('name')->get(['id', 'name']),
            'roles'       => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function storeEvent(Request $request)
    {
        $data = $request->validate([
            'title'          => ['required', 'string', 'max:200'],
            'description'    => ['nullable', 'string'],
            'start_at'       => ['required', 'date'],
            'end_at'         => ['required', 'date', 'after_or_equal:start_at'],
            'color'          => ['nullable', 'string', 'max:30'],
            'is_public'      => ['boolean'],
            'audience_types' => ['required', 'array', 'min:1'],
            'class_ids'      => ['array'],
            'student_ids'    => ['array'],
            'teacher_ids'    => ['array'],
            'role_names'     => ['array'],
        ]);

        $event = Event::create([
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'start_at'    => $data['start_at'],
            'end_at'      => $data['end_at'],
            'color'       => $data['color'] ?: '#1b84ff',
            'is_public'   => $data['is_public'] ?? false,
            'created_by'  => $request->user()->id,
        ]);

        $this->syncEventAudiences($event, $data);

        return back()->with('success', 'Event created with audience targeting.');
    }

    public function updateEvent(Request $request, Event $event)
    {
        $data = $request->validate([
            'title'          => ['required', 'string', 'max:200'],
            'description'    => ['nullable', 'string'],
            'start_at'       => ['required', 'date'],
            'end_at'         => ['required', 'date', 'after_or_equal:start_at'],
            'color'          => ['nullable', 'string', 'max:30'],
            'is_public'      => ['boolean'],
            'audience_types' => ['required', 'array', 'min:1'],
            'class_ids'      => ['array'],
            'student_ids'    => ['array'],
            'teacher_ids'    => ['array'],
            'role_names'     => ['array'],
        ]);

        $event->update([
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'start_at'    => $data['start_at'],
            'end_at'      => $data['end_at'],
            'color'       => $data['color'] ?: '#1b84ff',
            'is_public'   => $data['is_public'] ?? false,
        ]);

        $this->syncEventAudiences($event, $data);

        return back()->with('success', 'Event updated successfully.');
    }

    public function destroyEvent(Event $event)
    {
        $event->delete();
        return back()->with('success', 'Event deleted.');
    }

    private function syncEventAudiences(Event $event, array $data): void
    {
        $event->audiences()->delete();
        $types = $data['audience_types'];
        if (in_array('everyone', $types, true)) {
            EventAudience::create(['event_id' => $event->id, 'audience_type' => 'everyone']);
            return;
        }
        foreach (['teachers', 'students'] as $simple) {
            if (in_array($simple, $types, true)) {
                EventAudience::create(['event_id' => $event->id, 'audience_type' => $simple]);
            }
        }
        if (in_array('specific_classes', $types, true)) {
            foreach ($data['class_ids'] ?? [] as $cid) {
                EventAudience::create(['event_id' => $event->id, 'audience_type' => 'specific_classes', 'target_id' => (int) $cid]);
            }
        }
        if (in_array('specific_students', $types, true)) {
            foreach ($data['student_ids'] ?? [] as $sid) {
                EventAudience::create(['event_id' => $event->id, 'audience_type' => 'specific_students', 'target_id' => (int) $sid]);
            }
        }
        if (in_array('specific_teachers', $types, true)) {
            foreach ($data['teacher_ids'] ?? [] as $tid) {
                EventAudience::create(['event_id' => $event->id, 'audience_type' => 'specific_teachers', 'target_id' => (int) $tid]);
            }
        }
        if (in_array('specific_roles', $types, true)) {
            foreach ($data['role_names'] ?? [] as $rname) {
                EventAudience::create(['event_id' => $event->id, 'audience_type' => 'specific_roles', 'target_role' => $rname]);
            }
        }
    }

    public function notifications(Request $request)
    {
        $notifications = SchoolNotification::with('schoolClass:id,name')
            ->visibleTo($request->user())
            ->latest()
            ->get();

        return Inertia::render('Admin/Portal/Notifications', [
            'notifications' => $notifications,
            'classes'       => SchoolClass::orderBy('name')->get(['id', 'name']),
            'roles'         => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function storeNotification(Request $request)
    {
        $data = $request->validate([
            'title'         => ['required', 'string', 'max:200'],
            'message'       => ['required', 'string'],
            'audience_type' => ['required', 'in:everyone,students,teachers,parents,class,specific_role'],
            'class_id'      => ['nullable', 'required_if:audience_type,class', 'exists:school_classes,id'],
            'target_role'   => ['nullable', 'required_if:audience_type,specific_role', 'exists:roles,name'],
            'send_email'    => ['boolean'],
        ]);

        $sendEmail = $request->boolean('send_email', true);

        $notification = SchoolNotification::create([
            'title'         => $data['title'],
            'message'       => $data['message'],
            'audience_type' => $data['audience_type'],
            'class_id'      => $data['audience_type'] === 'class' ? ($data['class_id'] ?? null) : null,
            'target_role'   => $data['audience_type'] === 'specific_role' ? ($data['target_role'] ?? null) : null,
            'send_email'    => $sendEmail,
            'emailed_count' => 0,
            'created_by'    => $request->user()->id,
        ]);

        if ($sendEmail) {
            $recipients = $this->resolveAnnouncementRecipients(
                $notification->audience_type,
                $notification->class_id,
                $notification->target_role
            );

            $sentCount = 0;
            $failedCount = 0;
            $senderName = $request->user()->name;

            foreach ($recipients as $recipient) {
                try {
                    Mail::to($recipient->email)->send(new AnnouncementMail($notification, $senderName));
                    $sentCount++;
                } catch (\Throwable $e) {
                    $failedCount++;
                    Log::warning('Announcement email failed: ' . $e->getMessage(), [
                        'notification_id' => $notification->id,
                        'recipient_email' => $recipient->email,
                    ]);
                }
            }

            $notification->update(['emailed_count' => $sentCount]);

            $msg = "Announcement published and emailed to {$sentCount} recipient(s).";
            if ($failedCount > 0) {
                $msg .= " ({$failedCount} failed — check mail/SMTP config.)";
            }
            return back()->with('success', $msg);
        }

        return back()->with('success', 'Announcement published (portal only, no email sent).');
    }

    private function resolveAnnouncementRecipients(string $audienceType, ?int $classId, ?string $targetRole)
    {
        $query = User::query()->where('is_active', true)->whereNotNull('email')->where('email', '!=', '');

        if ($audienceType === 'students') {
            $query->role('Student');
        } elseif ($audienceType === 'teachers') {
            $query->role('Instructor');
        } elseif ($audienceType === 'parents') {
            $query->role('Parent');
        } elseif ($audienceType === 'class' && $classId) {
            $query->role('Student')->whereHas('enrollments', fn ($q) => $q->where('class_id', $classId));
        } elseif ($audienceType === 'specific_role' && $targetRole) {
            $query->role($targetRole);
        }

        return $query->get(['id', 'name', 'email'])->unique('email')->values();
    }

    public function destroyNotification(SchoolNotification $notification)
    {
        $notification->delete();
        return back()->with('success', 'Notification deleted.');
    }
}
