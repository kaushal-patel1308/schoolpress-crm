<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\BulkImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AcademicController extends Controller
{
    public function classesIndex()
    {
        $classes = SchoolClass::with(['inchargeTeacher:id,name', 'subjects:id,name,code'])
            ->withCount(['enrollments as enrollments_count' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get();

        $instructors = User::role(['Instructor', 'Super Admin', 'School Manager'])
            ->select('id', 'name', 'email')
            ->orderBy('name')
            ->get();

        $subjects = Subject::orderBy('name')->get(['id', 'name', 'code']);

        return Inertia::render('Admin/Academics/Classes', [
            'classes'     => $classes,
            'instructors' => $instructors,
            'subjects'    => $subjects,
        ]);
    }

    public function storeClass(Request $request)
    {
        $data = $request->validate([
            'name'                => ['required', 'string', 'max:150'],
            'code'                => ['nullable', 'string', 'max:50'],
            'capacity'            => ['nullable', 'integer', 'min:1'],
            'incharge_teacher_id' => ['nullable', 'exists:users,id'],
            'academic_year'       => ['nullable', 'string', 'max:40'],
            'subject_ids'         => ['array'],
        ]);

        $cls = SchoolClass::create(collect($data)->except('subject_ids')->toArray());

        if (!empty($data['subject_ids'])) {
            $cls->subjects()->sync($data['subject_ids']);
        }

        return back()->with('success', "Class \"{$cls->name}\" created.");
    }

    public function updateClass(Request $request, SchoolClass $schoolClass)
    {
        $data = $request->validate([
            'name'                => ['required', 'string', 'max:150'],
            'code'                => ['nullable', 'string', 'max:50'],
            'capacity'            => ['nullable', 'integer', 'min:1'],
            'incharge_teacher_id' => ['nullable', 'exists:users,id'],
            'academic_year'       => ['nullable', 'string', 'max:40'],
            'subject_ids'         => ['array'],
        ]);

        $schoolClass->update(collect($data)->except('subject_ids')->toArray());
        if ($request->has('subject_ids')) {
            $schoolClass->subjects()->sync($data['subject_ids'] ?? []);
        }

        return back()->with('success', "Class \"{$schoolClass->name}\" updated.");
    }

    public function destroyClass(SchoolClass $schoolClass)
    {
        $schoolClass->delete();
        return back()->with('success', 'Class deleted.');
    }

    public function subjectsIndex()
    {
        $subjects = Subject::with(['classes:id,name'])->orderBy('name')->get();
        $classes = SchoolClass::orderBy('name')->get(['id', 'name']);
        $instructors = User::role(['Instructor', 'Super Admin', 'School Manager'])
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $assignments = DB::table('class_subject')->get();

        return Inertia::render('Admin/Academics/Subjects', [
            'subjects'    => $subjects,
            'classes'     => $classes,
            'instructors' => $instructors,
            'assignments' => $assignments,
        ]);
    }

    public function storeSubject(Request $request)
    {
        $data = $request->validate([
            'code'          => ['nullable', 'string', 'max:50'],
            'name'          => ['required', 'string', 'max:255'],
            'book_name'     => ['nullable', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'max_mark'      => ['nullable', 'numeric', 'min:0'],
            'pass_mark'     => ['nullable', 'numeric', 'min:0'],
            'class_ids'     => ['array'],
            'instructor_id' => ['nullable', 'exists:users,id'],
        ]);

        $subject = Subject::create(collect($data)->except(['class_ids', 'instructor_id'])->toArray());

        if (!empty($data['class_ids'])) {
            $syncData = [];
            foreach ($data['class_ids'] as $cid) {
                $syncData[$cid] = ['instructor_id' => $data['instructor_id'] ?? null];
            }
            $subject->classes()->sync($syncData);
        }

        return back()->with('success', "Subject \"{$subject->name}\" created.");
    }

    public function updateSubject(Request $request, Subject $subject)
    {
        $data = $request->validate([
            'code'          => ['nullable', 'string', 'max:50'],
            'name'          => ['required', 'string', 'max:255'],
            'book_name'     => ['nullable', 'string', 'max:255'],
            'description'   => ['nullable', 'string'],
            'max_mark'      => ['nullable', 'numeric', 'min:0'],
            'pass_mark'     => ['nullable', 'numeric', 'min:0'],
            'class_ids'     => ['array'],
            'instructor_id' => ['nullable', 'exists:users,id'],
        ]);

        $subject->update(collect($data)->except(['class_ids', 'instructor_id'])->toArray());

        $syncData = [];
        foreach (($data['class_ids'] ?? []) as $cid) {
            $syncData[$cid] = ['instructor_id' => $data['instructor_id'] ?? null];
        }
        $subject->classes()->sync($syncData);

        return back()->with('success', "Subject \"{$subject->name}\" updated.");
    }

    public function destroySubject(Subject $subject)
    {
        $subject->delete();
        return back()->with('success', 'Subject deleted.');
    }

    public function importClasses(Request $request, BulkImportService $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls,ods', 'max:10240'],
        ]);

        $res = $importer->importClasses($request->file('file'));
        return $this->importNotice('Classes', $res);
    }

    public function importSubjects(Request $request, BulkImportService $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls,ods', 'max:10240'],
        ]);

        $res = $importer->importSubjects($request->file('file'));
        return $this->importNotice('Subjects', $res);
    }

    private function importNotice(string $label, array $res)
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
