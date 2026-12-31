<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamCoefficient;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $exams = Exam::with([
            'schoolClass:id,name',
            'subjects:id,name',
            'coefficients.subject:id,name',
        ])->orderByDesc('id')->get();

        $coeffData = $this->buildCoefficientsContext($request);
        $activeTab = $request->input('tab') === 'weights' && $request->user()?->can('exams.coefficients')
            ? 'weights'
            : 'schedule';

        return Inertia::render('Admin/Exams/Index', [
            'activeTab'       => $activeTab,
            'exams'           => $exams,
            'classes'         => $coeffData['classes'],
            'subjects'        => $coeffData['subjects'],
            'selectedClass'   => $coeffData['selectedClass'],
            'selectedSubject' => $coeffData['selectedSubject'],
            'weightExams'     => $coeffData['exams'],
            'weights'         => $coeffData['weights'],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateExamRequest($request);

        $exam = Exam::create([
            'name'       => $data['name'],
            'class_id'   => $data['class_id'] ?: null,
            'start_date' => $data['start_date'] ?: null,
            'start_time' => $this->normalizeTime($data['start_time'] ?? null),
            'end_date'   => $data['end_date'] ?: null,
            'end_time'   => $this->normalizeTime($data['end_time'] ?? null),
            'created_by' => $request->user()->id,
        ]);

        $this->syncExamSubjects($exam, $data['subject_ids'] ?? [], $data['subject_schedules'] ?? []);

        return back()->with('success', "Exam \"{$exam->name}\" created.");
    }

    public function update(Request $request, Exam $exam)
    {
        $data = $this->validateExamRequest($request);

        $exam->update([
            'name'       => $data['name'],
            'class_id'   => $data['class_id'] ?: null,
            'start_date' => $data['start_date'] ?: null,
            'start_time' => $this->normalizeTime($data['start_time'] ?? null),
            'end_date'   => $data['end_date'] ?: null,
            'end_time'   => $this->normalizeTime($data['end_time'] ?? null),
        ]);

        $this->syncExamSubjects($exam, $data['subject_ids'] ?? [], $data['subject_schedules'] ?? []);

        return back()->with('success', "Exam \"{$exam->name}\" updated.");
    }

    private function validateExamRequest(Request $request): array
    {
        return $request->validate([
            'name'                           => ['required', 'string', 'max:200'],
            'class_id'                       => ['nullable', 'exists:school_classes,id'],
            'start_date'                     => ['nullable', 'date'],
            'start_time'                     => ['nullable', 'string', 'max:10'],
            'end_date'                       => ['nullable', 'date'],
            'end_time'                       => ['nullable', 'string', 'max:10'],
            'subject_ids'                    => ['array'],
            'subject_ids.*'                  => ['integer', 'exists:subjects,id'],
            'subject_schedules'              => ['nullable', 'array'],
            'subject_schedules.*.exam_date'  => ['nullable', 'date'],
            'subject_schedules.*.start_time' => ['nullable', 'string', 'max:10'],
            'subject_schedules.*.end_time'   => ['nullable', 'string', 'max:10'],
            'subject_schedules.*.room'       => ['nullable', 'string', 'max:80'],
        ]);
    }

    private function syncExamSubjects(Exam $exam, array $subjectIds, array $schedules): void
    {
        $syncData = [];
        foreach (array_unique(array_map('intval', $subjectIds)) as $sid) {
            if ($sid <= 0) {
                continue;
            }
            $row = $schedules[$sid] ?? $schedules[(string) $sid] ?? [];
            $syncData[$sid] = [
                'exam_date'  => !empty($row['exam_date']) ? $row['exam_date'] : null,
                'start_time' => $this->normalizeTime($row['start_time'] ?? null),
                'end_time'   => $this->normalizeTime($row['end_time'] ?? null),
                'room'       => !empty($row['room']) ? trim((string) $row['room']) : null,
            ];
        }

        $exam->subjects()->sync($syncData);
    }

    private function normalizeTime(?string $time): ?string
    {
        $raw = trim((string) $time);
        if ($raw === '') {
            return null;
        }
        $ts = strtotime($raw);
        return $ts !== false ? date('H:i:s', $ts) : null;
    }

    public function destroy(Exam $exam)
    {
        $exam->delete();
        return back()->with('success', 'Exam deleted.');
    }

    public function coefficients(Request $request)
    {
        $request->merge(['tab' => 'weights']);
        return $this->index($request);
    }

    private function buildCoefficientsContext(Request $request): array
    {
        $mode     = Setting::getValue('academic_mode', 'class_and_subject');
        $classes  = SchoolClass::orderBy('name')->get(['id', 'name']);
        $subjects = Subject::orderBy('name')->get(['id', 'name']);

        $selectedClass   = $request->integer('class_id') ?: ($mode !== 'subject_only' ? ($classes->first()?->id ?? 0) : 0);
        $selectedSubject = $request->integer('subject_id') ?: ($mode !== 'class_only' ? ($subjects->first()?->id ?? 0) : 0);

        $examsQuery = Exam::query()->orderBy('id');
        if ($selectedClass > 0 && $mode !== 'subject_only') {
            $examsQuery->where('class_id', $selectedClass);
        }
        if ($selectedSubject > 0 && $mode !== 'class_only') {
            $examsQuery->whereHas('subjects', fn ($q) => $q->where('subjects.id', $selectedSubject));
        }
        $exams = $examsQuery->get();

        $coeffs = ExamCoefficient::query()
            ->when($selectedClass > 0, fn ($q) => $q->where('class_id', $selectedClass), fn ($q) => $q->whereNull('class_id'))
            ->when($selectedSubject > 0, fn ($q) => $q->where('subject_id', $selectedSubject), fn ($q) => $q->whereNull('subject_id'))
            ->pluck('weight', 'exam_id')
            ->toArray();

        return [
            'classes'         => $classes,
            'subjects'        => $subjects,
            'selectedClass'   => $selectedClass,
            'selectedSubject' => $selectedSubject,
            'exams'           => $exams,
            'weights'         => $coeffs,
        ];
    }

    public function saveCoefficients(Request $request)
    {
        $data = $request->validate([
            'class_id'   => ['nullable', 'integer'],
            'subject_id' => ['nullable', 'integer'],
            'weights'    => ['required', 'array'],
        ]);

        $classId   = !empty($data['class_id']) ? (int) $data['class_id'] : null;
        $subjectId = !empty($data['subject_id']) ? (int) $data['subject_id'] : null;

        foreach ($data['weights'] as $examId => $weight) {
            ExamCoefficient::updateOrCreate(
                ['class_id' => $classId, 'subject_id' => $subjectId, 'exam_id' => (int) $examId],
                ['weight' => max(0, (float) $weight)]
            );
        }

        return back()->with('success', 'Exam coefficients saved successfully.');
    }

    public function marks(Request $request)
    {
        $classes  = SchoolClass::orderBy('name')->get(['id', 'name']);
        $subjects = Subject::orderBy('name')->get(['id', 'name']);
        $exams    = Exam::orderBy('id')->get(['id', 'name', 'class_id']);

        $selectedClass   = $request->integer('class_id') ?: ($classes->first()?->id ?? 0);
        $selectedSubject = $request->integer('subject_id') ?: ($subjects->first()?->id ?? 0);
        $selectedExam    = $request->integer('exam_id') ?: ($exams->first()?->id ?? 0);

        $students = $this->getEnrolledStudents($selectedClass, $selectedSubject);

        $existingMarks = Mark::query()
            ->where('exam_id', $selectedExam)
            ->when($selectedClass > 0, fn ($q) => $q->where('class_id', $selectedClass))
            ->when($selectedSubject > 0, fn ($q) => $q->where('subject_id', $selectedSubject))
            ->get()
            ->keyBy('student_id');

        return Inertia::render('Admin/Exams/Marks', [
            'classes'         => $classes,
            'subjects'        => $subjects,
            'exams'           => $exams,
            'selectedClass'   => $selectedClass,
            'selectedSubject' => $selectedSubject,
            'selectedExam'    => $selectedExam,
            'students'        => $students,
            'existingMarks'   => $existingMarks,
        ]);
    }

    public function saveMarks(Request $request)
    {
        $data = $request->validate([
            'exam_id'    => ['required', 'exists:exams,id'],
            'class_id'   => ['nullable', 'integer'],
            'subject_id' => ['nullable', 'integer'],
            'entries'    => ['required', 'array'],
        ]);

        $classId   = !empty($data['class_id']) ? (int) $data['class_id'] : null;
        $subjectId = !empty($data['subject_id']) ? (int) $data['subject_id'] : null;

        foreach ($data['entries'] as $studentId => $entry) {
            Mark::updateOrCreate(
                [
                    'exam_id'    => (int) $data['exam_id'],
                    'class_id'   => $classId,
                    'subject_id' => $subjectId,
                    'student_id' => (int) $studentId,
                ],
                [
                    'mark'       => $entry['mark'] ?? null,
                    'remarks'    => $entry['remarks'] ?? null,
                    'entered_by' => $request->user()->id,
                ]
            );
        }

        return back()->with('success', 'Marks saved successfully.');
    }

    public function exportMarksCsv(Request $request)
    {
        $classId   = $request->integer('class_id');
        $subjectId = $request->integer('subject_id');
        $examId    = $request->integer('exam_id');

        $students = $this->getEnrolledStudents($classId, $subjectId);
        $marks = Mark::where('exam_id', $examId)
            ->when($classId > 0, fn ($q) => $q->where('class_id', $classId))
            ->when($subjectId > 0, fn ($q) => $q->where('subject_id', $subjectId))
            ->get()
            ->keyBy('student_id');

        $filename = 'marks_export_' . date('Y-m-d') . '.csv';
        return response()->streamDownload(function () use ($students, $marks) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Sno', 'Rollno', 'Name', 'Mark', 'Remarks']);
            $sno = 1;
            foreach ($students as $st) {
                $m = $marks->get($st->id);
                fputcsv($out, [
                    $sno++,
                    $st->studentProfile?->roll_no ?? '-',
                    $st->name,
                    $m?->mark ?? '',
                    $m?->remarks ?? '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function finalGrades(Request $request)
    {
        $user  = $request->user();
        $roles = $user->getRoleNames();

        if ($roles->contains('Student') || $roles->contains('Parent')) {
            $targetStudent = $roles->contains('Parent') ? $user->children()->first() : $user;
            if (!$targetStudent) {
                return Inertia::render('Admin/Exams/FinalGrades', [
                    'isStudentOrParent' => true,
                    'studentReport'     => [],
                ]);
            }

            $enrollments = $targetStudent->enrollments()
                ->with(['schoolClass:id,name,academic_year', 'subject:id,name'])
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('enrolled_at')
                ->get();

            $report = [];
            foreach ($enrollments as $enr) {
                if ($enr->class_id) {
                    $subIds = DB::table('class_subject')->where('class_id', $enr->class_id)->pluck('subject_id')->all();
                    $markedIds = Mark::where('student_id', $targetStudent->id)->where('class_id', $enr->class_id)->pluck('subject_id')->filter()->all();
                    $allSubIds = array_values(array_unique(array_merge($subIds, $markedIds)));
                    $subs = Subject::whereIn('id', $allSubIds)->orderBy('name')->get();
                    foreach ($subs as $sub) {
                        $item = $this->calculateStudentSubjectGrade($targetStudent->id, (int) $enr->class_id, $sub);
                        $item['row_key']           = $enr->id . '_' . $sub->id;
                        $item['class_name']        = $enr->schoolClass?->name ?? 'Class';
                        $item['academic_year']     = $enr->academic_year ?? $enr->schoolClass?->academic_year;
                        $item['enrollment_status'] = $enr->status ?: 'active';
                        $report[] = $item;
                    }
                } elseif ($enr->subject) {
                    $item = $this->calculateStudentSubjectGrade($targetStudent->id, null, $enr->subject);
                    $item['row_key']           = $enr->id . '_' . $enr->subject->id;
                    $item['class_name']        = 'Standalone Course';
                    $item['academic_year']     = $enr->academic_year;
                    $item['enrollment_status'] = $enr->status ?: 'active';
                    $report[] = $item;
                }
            }

            return Inertia::render('Admin/Exams/FinalGrades', [
                'isStudentOrParent' => true,
                'studentId'         => $targetStudent->id,
                'studentName'       => $targetStudent->name,
                'studentReport'     => $report,
            ]);
        }

        $classes         = SchoolClass::orderBy('name')->get(['id', 'name']);
        $subjects        = Subject::orderBy('name')->get(['id', 'name']);
        $selectedClass   = $request->integer('class_id') ?: ($classes->first()?->id ?? 0);
        $selectedSubject = $request->integer('subject_id') ?: ($subjects->first()?->id ?? 0);
        $includeArchived = $request->boolean('include_archived');
        $subjectModel    = Subject::find($selectedSubject);

        $exams = Exam::query()
            ->when($selectedClass > 0, fn ($q) => $q->where('class_id', $selectedClass))
            ->when($selectedSubject > 0, fn ($q) => $q->whereHas('subjects', fn ($sq) => $sq->where('subjects.id', $selectedSubject)))
            ->orderBy('id')
            ->get();

        $coeffs = ExamCoefficient::query()
            ->when($selectedClass > 0, fn ($q) => $q->where('class_id', $selectedClass), fn ($q) => $q->whereNull('class_id'))
            ->when($selectedSubject > 0, fn ($q) => $q->where('subject_id', $selectedSubject), fn ($q) => $q->whereNull('subject_id'))
            ->pluck('weight', 'exam_id')
            ->toArray();

        $students = $this->getEnrolledStudents($selectedClass, $selectedSubject, $includeArchived);
        $statusByStudent = Enrollment::query()
            ->when($selectedClass > 0, fn ($q) => $q->where('class_id', $selectedClass))
            ->when($selectedClass === 0 && $selectedSubject > 0, fn ($q) => $q->where('subject_id', $selectedSubject))
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->get()
            ->unique('student_id')
            ->pluck('status', 'student_id');

        $rows = [];
        foreach ($students as $st) {
            $calc = $this->calculateStudentSubjectGrade($st->id, $selectedClass ?: null, $subjectModel);
            $rows[] = [
                'student_id'        => $st->id,
                'roll_no'           => $st->studentProfile?->roll_no ?? '-',
                'name'              => $st->name,
                'enrollment_status' => $statusByStudent->get($st->id, 'active'),
                'breakdown'         => $calc['breakdown'],
                'final_grade'       => $calc['final_grade'],
            ];
        }

        return Inertia::render('Admin/Exams/FinalGrades', [
            'isStudentOrParent' => false,
            'classes'           => $classes,
            'subjects'          => $subjects,
            'selectedClass'     => $selectedClass,
            'selectedSubject'   => $selectedSubject,
            'includeArchived'   => $includeArchived,
            'exams'             => $exams->map(fn ($e) => [
                'id' => $e->id, 'name' => $e->name, 'weight' => (float) ($coeffs[$e->id] ?? 0),
            ]),
            'rows'              => $rows,
        ]);
    }

    private function calculateStudentSubjectGrade(int $studentId, ?int $classId, ?Subject $subject): array
    {
        $subjectId = $subject?->id;
        $exams = Exam::query()
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($subjectId, fn ($q) => $q->whereHas('subjects', fn ($sq) => $sq->where('subjects.id', $subjectId)))
            ->orderBy('id')
            ->get();

        $coeffs = ExamCoefficient::query()
            ->when($classId, fn ($q) => $q->where('class_id', $classId), fn ($q) => $q->whereNull('class_id'))
            ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId), fn ($q) => $q->whereNull('subject_id'))
            ->pluck('weight', 'exam_id')
            ->toArray();

        $finalGrade = 0.0;
        $breakdown  = [];

        foreach ($exams as $ex) {
            $w = (float) ($coeffs[$ex->id] ?? 0);
            $markRow = Mark::where('exam_id', $ex->id)
                ->where('student_id', $studentId)
                ->when($subjectId, fn ($q) => $q->where('subject_id', $subjectId))
                ->first();

            $hasMark = $markRow && $markRow->mark !== null && $markRow->mark !== '';
            $raw     = $hasMark ? (float) $markRow->mark : null;
            $weighted = $hasMark ? round($raw * ($w / 100.0), 2) : 0.0;
            $finalGrade += $weighted;

            $breakdown[] = [
                'exam_id'      => $ex->id,
                'exam_name'    => $ex->name,
                'weight'       => $w,
                'has_mark'     => $hasMark,
                'mark'         => $raw,
                'weighted_val' => $weighted,
            ];
        }

        return [
            'subject_name' => $subject?->name ?? 'General',
            'breakdown'    => $breakdown,
            'final_grade'  => round($finalGrade, 2),
        ];
    }

    private function getEnrolledStudents(int $classId, int $subjectId, bool $includeArchived = false)
    {
        $studentIds = Enrollment::query()
            ->when(!$includeArchived, fn ($q) => $q->where('status', 'active'))
            ->when($classId > 0, fn ($q) => $q->where('class_id', $classId))
            ->when($classId === 0 && $subjectId > 0, fn ($q) => $q->where('subject_id', $subjectId))
            ->pluck('student_id')
            ->unique()
            ->all();

        if (empty($studentIds)) {
            return collect();
        }

        return User::role('Student')->with('studentProfile')->whereIn('id', $studentIds)->orderBy('name')->get();
    }
}
