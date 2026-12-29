<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\Timetable;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class TimetableAttendanceController extends Controller
{
    public function timetable(Request $request)
    {
        $classes     = SchoolClass::orderBy('name')->get(['id', 'name']);
        $subjects    = Subject::orderBy('name')->get(['id', 'name']);
        $instructors = User::role(['Instructor', 'Super Admin', 'School Manager'])->orderBy('name')->get(['id', 'name']);
        $hours       = WorkingHour::orderBy('sort_order')->orderBy('id')->get();

        $selectedClass = $request->integer('class_id') ?: ($classes->first()?->id ?? 0);

        $slots = Timetable::with(['subject:id,name', 'instructor:id,name'])
            ->when($selectedClass > 0, fn ($q) => $q->where('class_id', $selectedClass))
            ->get();

        return Inertia::render('Admin/Academics/Timetable', [
            'classes'       => $classes,
            'subjects'      => $subjects,
            'instructors'   => $instructors,
            'hours'         => $hours,
            'slots'         => $slots,
            'selectedClass' => $selectedClass,
        ]);
    }

    public function storeWorkingHour(Request $request)
    {
        $data = $request->validate([
            'label'      => ['required', 'string', 'max:100'],
            'begin_time' => ['required', 'string', 'max:20'],
            'end_time'   => ['required', 'string', 'max:20'],
            'type'       => ['required', 'in:teaching,break'],
        ]);

        WorkingHour::create($data + ['sort_order' => WorkingHour::count() + 1]);
        return back()->with('success', 'Time slot added.');
    }

    public function saveTimetableSlot(Request $request)
    {
        $data = $request->validate([
            'class_id'        => ['nullable', 'exists:school_classes,id'],
            'subject_id'      => ['nullable', 'exists:subjects,id'],
            'instructor_id'   => ['nullable', 'exists:users,id'],
            'working_hour_id' => ['required', 'exists:working_hours,id'],
            'day_of_week'     => ['required', 'integer', 'min:1', 'max:7'],
        ]);

        Timetable::updateOrCreate(
            [
                'class_id'        => $data['class_id'] ?: null,
                'working_hour_id' => $data['working_hour_id'],
                'day_of_week'     => $data['day_of_week'],
            ],
            [
                'subject_id'    => $data['subject_id'] ?: null,
                'instructor_id' => $data['instructor_id'] ?: null,
            ]
        );

        return back()->with('success', 'Timetable slot updated.');
    }

    public function attendance(Request $request)
    {
        $user  = $request->user();
        $roles = $user->getRoleNames();
        $isStudentOrParent = $roles->contains('Student') || $roles->contains('Parent');

        $reportContext = $this->buildAttendanceReportData($request, $user, $isStudentOrParent);

        if ($isStudentOrParent) {
            return Inertia::render('Admin/Academics/Attendance', [
                'isStudentView' => true,
                'records'       => $reportContext['records'],
                'reportSummary' => $reportContext['summary'],
                'reportFilters' => $reportContext['filters'],
                'classes'       => $reportContext['filterClasses'],
                'subjects'      => $reportContext['filterSubjects'],
                'reportStudents'=> $reportContext['filterStudents'],
            ]);
        }

        $attendanceMode = Setting::getValue('attendance_mode', 'both');
        $classes        = SchoolClass::orderBy('name')->get(['id', 'name']);

        // Instructors see only subjects assigned to them (via class_subject or timetable); admins/managers see all.
        $isRestrictedInstructor = $this->isRestrictedInstructor($user);

        $subjectQuery = Subject::orderBy('name');
        if ($isRestrictedInstructor) {
            $assignedSubjectIds = $this->instructorSubjectIds($user->id);
            $subjectQuery->whereIn('id', $assignedSubjectIds ?: [0]);
        }
        $subjects = $subjectQuery->get(['id', 'name']);

        $selectedClass   = $request->integer('class_id') ?: ($classes->first()?->id ?? 0);
        $selectedSubject = $request->integer('subject_id');
        $selectedDate    = $request->input('date', now()->toDateString());
        $startTime       = $request->input('start_time', '');
        $endTime         = $request->input('end_time', '');

        if ($attendanceMode === 'daily') {
            $selectedSubject = 0;
            $startTime = '';
            $endTime = '';
        } elseif ($attendanceMode === 'per_subject' && $selectedSubject === 0) {
            $selectedSubject = $subjects->first()?->id ?? 0;
        }

        $normStartTime = $startTime !== '' ? date('H:i:s', strtotime($startTime)) : null;

        $studentIds = Enrollment::active()
            ->when($selectedClass > 0, fn ($q) => $q->where('class_id', $selectedClass))
            ->when($selectedClass === 0 && $selectedSubject > 0, fn ($q) => $q->where('subject_id', $selectedSubject))
            ->pluck('student_id')
            ->unique()
            ->all();

        $students = User::role('Student')->with('studentProfile')->whereIn('id', $studentIds)->orderBy('name')->get();

        $existing = Attendance::query()
            ->where('attendable_type', 'student')
            ->where('date', $selectedDate)
            ->when($selectedClass > 0, fn ($q) => $q->where('class_id', $selectedClass), fn ($q) => $q->whereNull('class_id'))
            ->when($selectedSubject > 0, fn ($q) => $q->where('subject_id', $selectedSubject), fn ($q) => $q->whereNull('subject_id'))
            ->when($normStartTime !== null, fn ($q) => $q->where('start_time', $normStartTime), fn ($q) => $q->whereNull('start_time'))
            ->get()
            ->keyBy('user_id');

        $activeTab = $request->input('tab') === 'report' || !$user->can('attendance.mark') ? 'report' : 'mark';

        return Inertia::render('Admin/Academics/Attendance', [
            'isStudentView'   => false,
            'activeTab'       => $activeTab,
            'classes'         => $classes,
            'subjects'        => $subjects,
            'selectedClass'   => $selectedClass,
            'selectedSubject' => $selectedSubject,
            'selectedDate'    => $selectedDate,
            'startTime'       => $startTime,
            'endTime'         => $endTime,
            'students'        => $students,
            'existing'        => $existing,
            'reportRecords'   => $reportContext['records'],
            'reportSummary'   => $reportContext['summary'],
            'reportFilters'   => $reportContext['filters'],
            'reportStudents'  => $reportContext['filterStudents'],
        ]);
    }

    public function exportAttendanceCsv(Request $request)
    {
        $user  = $request->user();
        $roles = $user->getRoleNames();
        $isStudentOrParent = $roles->contains('Student') || $roles->contains('Parent');

        $reportContext = $this->buildAttendanceReportData($request, $user, $isStudentOrParent);
        $records = $reportContext['records'];

        $filename = 'attendance-report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for Excel French characters compatibility
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Roll No', 'Student Name', 'Class', 'Subject', 'Timeframe', 'Status', 'Reason', 'Marked By']);
            foreach ($records as $r) {
                $timeframe = $r->start_time ? trim($r->start_time . ($r->end_time ? ' - ' . $r->end_time : '')) : 'Full Day';
                fputcsv($out, [
                    $r->date,
                    $r->user?->studentProfile?->roll_no ?? '-',
                    $r->user?->name ?? '-',
                    $r->schoolClass?->name ?? '-',
                    $r->subject?->name ?? 'Daily (Full Day)',
                    $timeframe,
                    ucfirst((string) $r->status),
                    $r->reason ?? '',
                    $r->marker?->name ?? '-',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function isRestrictedInstructor(User $user): bool
    {
        return $user->hasRole('Instructor')
            && !$user->hasAnyRole(['Super Admin', 'School Manager', 'Supervisor']);
    }

    private function instructorSubjectIds(int $userId): array
    {
        return collect()
            ->merge(DB::table('class_subject')->where('instructor_id', $userId)->pluck('subject_id'))
            ->merge(Timetable::where('instructor_id', $userId)->pluck('subject_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function buildAttendanceReportData(Request $request, User $user, bool $isStudentOrParent): array
    {
        $filterClassId   = $request->integer('filter_class_id');
        $filterSubjectId = $request->integer('filter_subject_id');
        $filterStudentId = $request->integer('filter_student_id');
        $filterStatus    = (string) $request->input('filter_status', '');
        $dateFrom        = (string) $request->input('date_from', '');
        $dateTo          = (string) $request->input('date_to', '');

        $query = Attendance::with([
            'user:id,name',
            'user.studentProfile:id,user_id,roll_no',
            'schoolClass:id,name',
            'subject:id,name',
            'marker:id,name',
        ])->where('attendable_type', 'student');

        $filterClasses  = SchoolClass::orderBy('name')->get(['id', 'name']);
        $filterSubjects = Subject::orderBy('name')->get(['id', 'name']);
        $filterStudents = collect();

        if ($isStudentOrParent) {
            $roles = $user->getRoleNames();
            $allowedIds = $roles->contains('Parent')
                ? $user->children()->pluck('users.id')->all()
                : [$user->id];
            $query->whereIn('user_id', $allowedIds ?: [0]);

            if ($filterStudentId > 0 && in_array($filterStudentId, $allowedIds, true)) {
                $query->where('user_id', $filterStudentId);
            }
            $filterStudents = User::whereIn('id', $allowedIds ?: [0])->orderBy('name')->get(['id', 'name']);
        } else {
            if ($this->isRestrictedInstructor($user)) {
                $subIds = $this->instructorSubjectIds($user->id);
                $inchargeClassIds = SchoolClass::where('incharge_teacher_id', $user->id)->pluck('id')->all();
                $query->where(function ($q) use ($subIds, $inchargeClassIds) {
                    if (!empty($subIds)) {
                        $q->orWhereIn('subject_id', $subIds);
                    }
                    if (!empty($inchargeClassIds)) {
                        $q->orWhereIn('class_id', $inchargeClassIds);
                    }
                    if (empty($subIds) && empty($inchargeClassIds)) {
                        $q->whereRaw('1 = 0');
                    }
                });
                $filterSubjects = Subject::whereIn('id', $subIds ?: [0])->orderBy('name')->get(['id', 'name']);
            }

            if ($filterStudentId > 0) {
                $query->where('user_id', $filterStudentId);
            }
            $filterStudents = User::role('Student')->orderBy('name')->get(['id', 'name']);
        }

        if ($filterClassId > 0) {
            $query->where('class_id', $filterClassId);
        }
        if ($filterSubjectId === -1) {
            $query->whereNull('subject_id');
        } elseif ($filterSubjectId > 0) {
            $query->where('subject_id', $filterSubjectId);
        }
        if (in_array($filterStatus, ['present', 'absent', 'late'], true)) {
            $query->where('status', $filterStatus);
        }
        if ($dateFrom !== '') {
            $query->where('date', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->where('date', '<=', $dateTo);
        }

        $records = $query->orderByDesc('date')->orderByDesc('start_time')->orderByDesc('id')->get();

        $summary = [
            'total'   => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'absent'  => $records->where('status', 'absent')->count(),
            'late'    => $records->where('status', 'late')->count(),
        ];

        return [
            'records'        => $records,
            'summary'        => $summary,
            'filterClasses'  => $filterClasses,
            'filterSubjects' => $filterSubjects,
            'filterStudents' => $filterStudents,
            'filters'        => [
                'filter_class_id'   => $filterClassId,
                'filter_subject_id' => $filterSubjectId,
                'filter_student_id' => $filterStudentId,
                'filter_status'     => $filterStatus,
                'date_from'         => $dateFrom,
                'date_to'           => $dateTo,
            ],
        ];
    }

    public function saveAttendance(Request $request)
    {
        $attendanceMode = Setting::getValue('attendance_mode', 'both');

        $data = $request->validate([
            'date'       => ['required', 'date'],
            'class_id'   => ['nullable', 'integer'],
            'subject_id' => $attendanceMode === 'per_subject' ? ['required', 'integer', 'min:1', 'exists:subjects,id'] : ['nullable', 'integer'],
            'start_time' => ['nullable', 'string'],
            'end_time'   => ['nullable', 'string'],
            'entries'    => ['required', 'array'],
        ]);

        $subjectId = $attendanceMode === 'daily' ? null : (!empty($data['subject_id']) ? (int) $data['subject_id'] : null);
        $startTime = ($attendanceMode === 'daily' || !$subjectId || empty($data['start_time']))
            ? null
            : date('H:i:s', strtotime($data['start_time']));
        $endTime   = ($attendanceMode === 'daily' || !$subjectId || empty($data['end_time']))
            ? null
            : date('H:i:s', strtotime($data['end_time']));

        foreach ($data['entries'] as $studentId => $row) {
            Attendance::updateOrCreate(
                [
                    'attendable_type' => 'student',
                    'user_id'         => (int) $studentId,
                    'class_id'        => !empty($data['class_id']) ? (int) $data['class_id'] : null,
                    'subject_id'      => $subjectId,
                    'date'            => $data['date'],
                    'start_time'      => $startTime,
                ],
                [
                    'end_time'  => $endTime,
                    'status'    => $row['status'] ?? 'present',
                    'reason'    => $row['reason'] ?? null,
                    'marked_by' => $request->user()->id,
                ]
            );
        }

        return back()->with('success', 'Attendance saved successfully.');
    }
}
