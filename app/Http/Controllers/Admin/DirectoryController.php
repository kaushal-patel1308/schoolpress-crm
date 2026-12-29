<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UserPasswordResetMail;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamCoefficient;
use App\Models\Mark;
use App\Models\PaymentBox;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Services\BulkImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DirectoryController extends Controller
{
    public function students(Request $request)
    {
        $classFilter = $request->integer('class_id');
        $search      = trim((string) $request->input('search', ''));

        $query = User::role('Student')
            ->with([
                'studentProfile',
                'enrollments' => fn ($q) => $q->where('status', 'active')->with(['schoolClass:id,name', 'subject:id,name']),
                'parents:id,name,email',
            ])
            ->withCount('pastEnrollments')
            ->orderBy('name');

        if ($classFilter > 0) {
            $query->whereHas('activeEnrollments', fn ($q) => $q->where('class_id', $classFilter));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('studentProfile', fn ($sp) => $sp->where('roll_no', 'like', "%{$search}%"));
            });
        }

        return Inertia::render('Admin/Directory/Students', [
            'students' => $query->get(),
            'classes'  => SchoolClass::orderBy('name')->get(['id', 'name']),
            'subjects' => Subject::orderBy('name')->get(['id', 'name']),
            'parents'  => User::role('Parent')->orderBy('name')->get(['id', 'name', 'email']),
            'filters'  => ['class_id' => $classFilter, 'search' => $search],
        ]);
    }

    public function storeStudent(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name'  => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'unique:users,email'],
            'username'   => ['nullable', 'string', 'max:100', 'unique:users,username'],
            'phone'      => ['nullable', 'string', 'max:40'],
            'password'   => ['required', 'string', 'min:6'],
            'roll_no'    => ['nullable', 'string', 'max:50'],
            'gender'     => ['nullable', 'string', 'max:20'],
            'city'       => ['nullable', 'string', 'max:80'],
            'country'    => ['nullable', 'string', 'max:80'],
            'class_ids'  => ['array'],
            'subject_ids'=> ['array'],
            'parent_id'  => ['nullable', 'exists:users,id'],
        ]);

        $user = User::create([
            'name'       => trim($data['first_name'] . ' ' . $data['last_name']),
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'username'   => !empty($data['username']) ? $data['username'] : strstr($data['email'], '@', true) . '_' . rand(10, 99),
            'phone'      => $data['phone'] ?? null,
            'password'   => Hash::make($data['password']),
            'is_active'  => true,
        ]);
        $user->assignRole('Student');

        StudentProfile::create([
            'user_id' => $user->id,
            'roll_no' => $data['roll_no'] ?? null,
            'gender'  => $data['gender'] ?? null,
            'city'    => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
        ]);

        $this->syncStudentEnrollments($user, $data['class_ids'] ?? [], $data['subject_ids'] ?? [], $data['roll_no'] ?? null);

        if (!empty($data['parent_id'])) {
            $user->parents()->sync([$data['parent_id'] => ['relationship' => 'parent']]);
        }

        for ($i = 1; $i <= 10; $i++) {
            PaymentBox::firstOrCreate(
                ['student_id' => $user->id, 'box_number' => $i],
                ['box_label' => 'Payment ' . $i, 'is_custom' => false]
            );
        }

        return back()->with('success', "Student \"{$user->name}\" created with 10 payment boxes.");
    }

    public function updateStudent(Request $request, User $user)
    {
        $data = $request->validate([
            'first_name'  => ['required', 'string', 'max:100'],
            'last_name'   => ['required', 'string', 'max:100'],
            'email'       => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone'       => ['nullable', 'string', 'max:40'],
            'roll_no'     => ['nullable', 'string', 'max:50'],
            'gender'      => ['nullable', 'string', 'max:20'],
            'city'        => ['nullable', 'string', 'max:80'],
            'country'     => ['nullable', 'string', 'max:80'],
            'class_ids'   => ['array'],
            'subject_ids' => ['array'],
            'parent_id'   => ['nullable', 'exists:users,id'],
        ]);

        $user->update([
            'name'       => trim($data['first_name'] . ' ' . $data['last_name']),
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'] ?? null,
        ]);

        $user->studentProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'roll_no' => $data['roll_no'] ?? null,
                'gender'  => $data['gender'] ?? null,
                'city'    => $data['city'] ?? null,
                'country' => $data['country'] ?? null,
            ]
        );

        $this->syncStudentEnrollments($user, $data['class_ids'] ?? [], $data['subject_ids'] ?? [], $data['roll_no'] ?? null);

        if (isset($data['parent_id'])) {
            $user->parents()->sync($data['parent_id'] ? [$data['parent_id'] => ['relationship' => 'parent']] : []);
        }

        return back()->with('success', "Student \"{$user->name}\" updated.");
    }

    public function destroyStudent(User $user)
    {
        $user->delete();
        return back()->with('success', 'Student deleted.');
    }

    private function syncStudentEnrollments(User $student, array $classIds, array $subjectIds, ?string $rollNo): void
    {
        $cleanClasses  = array_values(array_unique(array_filter(array_map('intval', $classIds))));
        $cleanSubjects = array_values(array_unique(array_filter(array_map('intval', $subjectIds))));
        $today         = now()->toDateString();

        // Archive removed class enrollments rather than deleting historical records
        Enrollment::where('student_id', $student->id)
            ->whereNotNull('class_id')
            ->where('status', 'active')
            ->when(!empty($cleanClasses), fn ($q) => $q->whereNotIn('class_id', $cleanClasses))
            ->update([
                'status'   => 'completed',
                'ended_at' => $today,
            ]);

        // Archive removed standalone course/subject enrollments
        Enrollment::where('student_id', $student->id)
            ->whereNull('class_id')
            ->whereNotNull('subject_id')
            ->where('status', 'active')
            ->when(!empty($cleanSubjects), fn ($q) => $q->whereNotIn('subject_id', $cleanSubjects))
            ->update([
                'status'   => 'completed',
                'ended_at' => $today,
            ]);

        $classYears = !empty($cleanClasses)
            ? SchoolClass::whereIn('id', $cleanClasses)->pluck('academic_year', 'id')->all()
            : [];

        foreach ($cleanClasses as $cid) {
            $existingActive = Enrollment::where('student_id', $student->id)
                ->where('class_id', $cid)
                ->whereNull('subject_id')
                ->where('status', 'active')
                ->first();

            if ($existingActive) {
                $existingActive->update([
                    'roll_no'       => $rollNo,
                    'academic_year' => $existingActive->academic_year ?? ($classYears[$cid] ?? null),
                ]);
            } else {
                Enrollment::create([
                    'student_id'    => $student->id,
                    'class_id'      => $cid,
                    'subject_id'    => null,
                    'roll_no'       => $rollNo,
                    'enrolled_at'   => $today,
                    'ended_at'      => null,
                    'academic_year' => $classYears[$cid] ?? null,
                    'status'        => 'active',
                ]);
            }
        }

        foreach ($cleanSubjects as $sid) {
            $existingActive = Enrollment::where('student_id', $student->id)
                ->whereNull('class_id')
                ->where('subject_id', $sid)
                ->where('status', 'active')
                ->first();

            if ($existingActive) {
                $existingActive->update(['roll_no' => $rollNo]);
            } else {
                Enrollment::create([
                    'student_id'    => $student->id,
                    'class_id'      => null,
                    'subject_id'    => $sid,
                    'roll_no'       => $rollNo,
                    'enrolled_at'   => $today,
                    'ended_at'      => null,
                    'academic_year' => null,
                    'status'        => 'active',
                ]);
            }
        }
    }

    public function studentHistory(Request $request, User $user)
    {
        $actor = $request->user();
        $allowed = $actor->can('students.view')
            || $actor->id === $user->id
            || $actor->children()->where('users.id', $user->id)->exists();

        if (!$allowed) {
            abort(403);
        }

        $user->load([
            'studentProfile',
            'parents:id,name,email',
            'enrollments' => fn ($q) => $q->with(['schoolClass:id,name,academic_year', 'subject:id,name,code,max_mark,pass_mark'])
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('enrolled_at')
                ->orderByDesc('id'),
        ]);

        $sections = [];

        foreach ($user->enrollments as $enr) {
            $classId   = $enr->class_id ? (int) $enr->class_id : null;
            $subjectId = $enr->subject_id ? (int) $enr->subject_id : null;

            $subjectIds = [];
            if ($classId) {
                $linkedIds = DB::table('class_subject')->where('class_id', $classId)->pluck('subject_id')->all();
                $markedIds = Mark::where('student_id', $user->id)->where('class_id', $classId)->pluck('subject_id')->filter()->all();
                $subjectIds = array_values(array_unique(array_merge($linkedIds, $markedIds)));
            } elseif ($subjectId) {
                $subjectIds = [$subjectId];
            }

            $subjects = !empty($subjectIds)
                ? Subject::whereIn('id', $subjectIds)->orderBy('name')->get(['id', 'name', 'code', 'max_mark', 'pass_mark'])
                : collect();

            $subjectReports = [];
            foreach ($subjects as $sub) {
                $markRows = Mark::where('student_id', $user->id)
                    ->when($classId, fn ($q) => $q->where('class_id', $classId), fn ($q) => $q->whereNull('class_id'))
                    ->where('subject_id', $sub->id)
                    ->get()
                    ->keyBy('exam_id');

                $exams = Exam::query()
                    ->where(function ($q) use ($classId, $sub, $markRows) {
                        $q->when($classId, fn ($cq) => $cq->where('class_id', $classId), fn ($cq) => $cq->whereNull('class_id'))
                            ->whereHas('subjects', fn ($sq) => $sq->where('subjects.id', $sub->id));
                        if ($markRows->isNotEmpty()) {
                            $q->orWhereIn('id', $markRows->keys()->all());
                        }
                    })
                    ->orderBy('id')
                    ->get();

                $coeffs = ExamCoefficient::query()
                    ->when($classId, fn ($q) => $q->where('class_id', $classId), fn ($q) => $q->whereNull('class_id'))
                    ->where('subject_id', $sub->id)
                    ->pluck('weight', 'exam_id')
                    ->toArray();

                $finalGrade = 0.0;
                $breakdown  = [];
                foreach ($exams as $ex) {
                    $w        = (float) ($coeffs[$ex->id] ?? 0);
                    $markRow  = $markRows->get($ex->id);
                    $hasMark  = $markRow && $markRow->mark !== null && $markRow->mark !== '';
                    $raw      = $hasMark ? (float) $markRow->mark : null;
                    $weighted = $hasMark ? round($raw * ($w / 100.0), 2) : 0.0;
                    $finalGrade += $weighted;

                    $breakdown[] = [
                        'exam_id'      => $ex->id,
                        'exam_name'    => $ex->name,
                        'weight'       => $w,
                        'has_mark'     => $hasMark,
                        'mark'         => $raw,
                        'weighted_val' => $weighted,
                        'remarks'      => $markRow?->remarks,
                    ];
                }

                $subjectReports[] = [
                    'subject_id'   => $sub->id,
                    'subject_name' => $sub->name,
                    'subject_code' => $sub->code,
                    'max_mark'     => (float) $sub->max_mark,
                    'pass_mark'    => (float) $sub->pass_mark,
                    'final_grade'  => round($finalGrade, 2),
                    'breakdown'    => $breakdown,
                ];
            }

            $attendanceRecords = Attendance::with('subject:id,name')
                ->where('attendable_type', 'student')
                ->where('user_id', $user->id)
                ->when($classId, fn ($q) => $q->where('class_id', $classId), fn ($q) => $q->whereNull('class_id')->where('subject_id', $subjectId))
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            $totalAtt   = $attendanceRecords->count();
            $presentAtt = $attendanceRecords->where('status', 'present')->count();
            $absentAtt  = $attendanceRecords->where('status', 'absent')->count();
            $lateAtt    = $attendanceRecords->where('status', 'late')->count();
            $excusedAtt = $attendanceRecords->where('status', 'excused')->count();

            $sections[] = [
                'enrollment_id' => $enr->id,
                'title'         => $enr->schoolClass?->name ?? $enr->subject?->name ?? 'Course',
                'type'          => $classId ? 'Class' : 'Standalone Subject',
                'status'        => $enr->status ?: 'active',
                'academic_year' => $enr->academic_year ?? $enr->schoolClass?->academic_year,
                'roll_no'       => $enr->roll_no ?? $user->studentProfile?->roll_no,
                'enrolled_at'   => $enr->enrolled_at,
                'ended_at'      => $enr->ended_at,
                'subjects'      => $subjectReports,
                'attendance'    => [
                    'summary' => [
                        'total'   => $totalAtt,
                        'present' => $presentAtt,
                        'absent'  => $absentAtt,
                        'late'    => $lateAtt,
                        'excused' => $excusedAtt,
                        'rate'    => $totalAtt > 0 ? round((($presentAtt + $lateAtt) / $totalAtt) * 100, 1) : null,
                    ],
                    'records' => $attendanceRecords->map(fn ($a) => [
                        'id'         => $a->id,
                        'date'       => $a->date,
                        'subject'    => $a->subject?->name,
                        'start_time' => $a->start_time,
                        'end_time'   => $a->end_time,
                        'status'     => $a->status,
                        'reason'     => $a->reason,
                    ])->values(),
                ],
            ];
        }

        return Inertia::render('Admin/Directory/StudentHistory', [
            'student'  => [
                'id'      => $user->id,
                'name'    => $user->name,
                'email'   => $user->email,
                'phone'   => $user->phone,
                'roll_no' => $user->studentProfile?->roll_no,
                'parents' => $user->parents->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'email' => $p->email])->values(),
            ],
            'sections' => $sections,
        ]);
    }

    public function teachers()
    {
        $staffRoles = Role::whereNotIn('name', ['Student', 'Parent'])->pluck('name')->all();

        $teachers = User::role($staffRoles)
            ->with(['teacherProfile', 'roles:id,name'])
            ->orderBy('name')
            ->get()
            ->map(function (User $u) {
                $arr = $u->toArray();
                $arr['direct_permissions'] = $u->getDirectPermissions()->pluck('name')->values()->all();
                $arr['role_permissions']   = $u->getPermissionsViaRoles()->pluck('name')->values()->all();
                return $arr;
            });

        return Inertia::render('Admin/Directory/Teachers', [
            'teachers'       => $teachers,
            'roles'          => Role::whereNotIn('name', ['Student', 'Parent'])->orderBy('id')->pluck('name'),
            'allPermissions' => Permission::orderBy('name')->pluck('name')->values()->all(),
        ]);
    }

    public function updateUserPermissions(Request $request, User $user)
    {
        if ($user->hasRole('Super Admin')) {
            return back()->with('error', 'Super Admin capabilities are permanently locked.');
        }

        $validPermissions = Permission::pluck('name')->all();
        $data = $request->validate([
            'permissions'   => ['present', 'array'],
            'permissions.*' => ['string', Rule::in($validPermissions)],
        ]);

        $rolePerms   = $user->getPermissionsViaRoles()->pluck('name')->all();
        $directPerms = array_values(array_diff(array_unique($data['permissions']), $rolePerms));

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $user->syncPermissions($directPerms);

        return back()->with('success', "Extra user capabilities updated for \"{$user->name}\".");
    }

    public function storeTeacher(Request $request)
    {
        $allowedRoles = Role::whereNotIn('name', ['Student', 'Parent'])->pluck('name')->all();

        $data = $request->validate([
            'first_name'    => ['required', 'string', 'max:100'],
            'last_name'     => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'unique:users,email'],
            'phone'         => ['nullable', 'string', 'max:40'],
            'password'      => ['required', 'string', 'min:6'],
            'role'          => ['nullable', 'string', Rule::in($allowedRoles)],
            'roles'         => ['nullable', 'array', 'min:1'],
            'roles.*'       => ['string', Rule::in($allowedRoles)],
            'emp_code'      => ['nullable', 'string', 'max:50'],
            'position'      => ['nullable', 'string', 'max:120'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'working_hours' => ['nullable', 'string', 'max:60'],
        ]);

        $rolesToSync = !empty($data['roles'])
            ? array_values(array_unique($data['roles']))
            : (!empty($data['role']) ? [$data['role']] : []);

        if (empty($rolesToSync)) {
            return back()->withErrors(['roles' => 'Please select at least one staff role.']);
        }

        $user = User::create([
            'name'       => trim($data['first_name'] . ' ' . $data['last_name']),
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'username'   => strstr($data['email'], '@', true) . '_' . rand(10, 99),
            'phone'      => $data['phone'] ?? null,
            'password'   => Hash::make($data['password']),
            'is_active'  => true,
        ]);
        $user->syncRoles($rolesToSync);

        TeacherProfile::create([
            'user_id'       => $user->id,
            'emp_code'      => $data['emp_code'] ?? null,
            'position'      => $data['position'] ?? null,
            'qualification' => $data['qualification'] ?? null,
            'working_hours' => $data['working_hours'] ?? null,
        ]);

        return back()->with('success', "Staff member \"{$user->name}\" added with role(s): " . implode(', ', $rolesToSync) . '.');
    }

    public function updateTeacher(Request $request, User $user)
    {
        $allowedRoles = Role::whereNotIn('name', ['Student', 'Parent'])->pluck('name')->all();

        $data = $request->validate([
            'first_name'    => ['required', 'string', 'max:100'],
            'last_name'     => ['required', 'string', 'max:100'],
            'email'         => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone'         => ['nullable', 'string', 'max:40'],
            'role'          => ['nullable', 'string', Rule::in($allowedRoles)],
            'roles'         => ['nullable', 'array', 'min:1'],
            'roles.*'       => ['string', Rule::in($allowedRoles)],
            'emp_code'      => ['nullable', 'string', 'max:50'],
            'position'      => ['nullable', 'string', 'max:120'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'working_hours' => ['nullable', 'string', 'max:60'],
        ]);

        $rolesToSync = !empty($data['roles'])
            ? array_values(array_unique($data['roles']))
            : (!empty($data['role']) ? [$data['role']] : []);

        if (empty($rolesToSync)) {
            return back()->withErrors(['roles' => 'Please select at least one staff role.']);
        }

        $user->update([
            'name'       => trim($data['first_name'] . ' ' . $data['last_name']),
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'] ?? null,
        ]);
        $user->syncRoles($rolesToSync);

        $user->teacherProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'emp_code'      => $data['emp_code'] ?? null,
                'position'      => $data['position'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'working_hours' => $data['working_hours'] ?? null,
            ]
        );

        return back()->with('success', "Profile updated for \"{$user->name}\".");
    }

    public function destroyTeacher(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        $user->delete();
        return back()->with('success', 'User removed.');
    }

    public function parents()
    {
        $parents = User::role('Parent')
            ->with(['children:id,name,email'])
            ->orderBy('name')
            ->get();

        $students = User::role('Student')->orderBy('name')->get(['id', 'name', 'email']);

        return Inertia::render('Admin/Directory/Parents', [
            'parents'  => $parents,
            'students' => $students,
        ]);
    }

    public function storeParent(Request $request)
    {
        $data = $request->validate([
            'first_name'  => ['required', 'string', 'max:100'],
            'last_name'   => ['required', 'string', 'max:100'],
            'email'       => ['required', 'email', 'unique:users,email'],
            'phone'       => ['nullable', 'string', 'max:40'],
            'password'    => ['required', 'string', 'min:6'],
            'student_ids' => ['array'],
        ]);

        $user = User::create([
            'name'       => trim($data['first_name'] . ' ' . $data['last_name']),
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => $data['email'],
            'username'   => strstr($data['email'], '@', true) . '_' . rand(10, 99),
            'phone'      => $data['phone'] ?? null,
            'password'   => Hash::make($data['password']),
            'is_active'  => true,
        ]);
        $user->assignRole('Parent');

        if (!empty($data['student_ids'])) {
            $sync = [];
            foreach ($data['student_ids'] as $sid) {
                $sync[$sid] = ['relationship' => 'parent'];
            }
            $user->children()->sync($sync);
        }

        return back()->with('success', "Parent \"{$user->name}\" added.");
    }

    public function importStudents(Request $request, BulkImportService $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls,ods', 'max:10240'],
        ]);

        $res = $importer->importStudents($request->file('file'));
        return $this->importResponse('Students', $res);
    }

    public function importTeachers(Request $request, BulkImportService $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls,ods', 'max:10240'],
        ]);

        $res = $importer->importTeachers($request->file('file'));
        return $this->importResponse('Staff / Instructors', $res);
    }

    public function downloadImportSample(string $type, BulkImportService $importer)
    {
        $rows = $importer->sampleRows($type);
        if (empty($rows)) {
            abort(404);
        }

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, "sample-{$type}-import.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function changeUserPassword(Request $request, User $user)
    {
        $this->authorizePasswordManagement($request->user(), $user);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user->update(['password' => Hash::make($data['password'])]);

        return back()->with('success', "Password updated for \"{$user->name}\".");
    }

    public function sendPasswordResetLink(Request $request, User $user)
    {
        $this->authorizePasswordManagement($request->user(), $user);

        if (empty($user->email)) {
            return back()->with('error', 'User does not have an email address.');
        }

        $token = Password::broker()->createToken($user);

        try {
            Mail::to($user->email)->send(new UserPasswordResetMail($user, $token));
            return back()->with('success', "Password reset link sent to {$user->email}.");
        } catch (\Throwable $e) {
            Log::warning('Password reset email failed: ' . $e->getMessage(), ['email' => $user->email]);
            return back()->with('error', 'Could not send reset email — verify SMTP settings.');
        }
    }

    private function authorizePasswordManagement(User $actor, User $target): void
    {
        if ($target->hasRole('Super Admin') && !$actor->hasRole('Super Admin')) {
            abort(403);
        }
        if ($target->hasRole('Student')) {
            if (!$actor->can('students.edit')) {
                abort(403);
            }
            return;
        }
        if ($target->hasRole('Parent')) {
            if (!$actor->can('parents.edit') && !$actor->can('students.edit')) {
                abort(403);
            }
            return;
        }
        if (!$actor->can('teachers.edit')) {
            abort(403);
        }
    }

    private function importResponse(string $label, array $res)
    {
        $msg = "{$label} import complete: {$res['created']} created, {$res['updated']} updated.";
        if (!empty($res['errors'])) {
            $msg .= ' Skipped ' . count($res['errors']) . ' row(s): ' . implode(' | ', array_slice($res['errors'], 0, 3));
        }

        if ($res['created'] === 0 && $res['updated'] === 0 && !empty($res['errors'])) {
            return back()->with('error', $msg);
        }

        return back()->with('success', $msg);
    }
}
