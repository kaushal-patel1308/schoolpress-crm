<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentBox;
use App\Models\PaymentFile;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use ZipArchive;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Student Upload Portal
        if ($user->can('payments.portal') && !$user->can('payments.view_all')) {
            $boxes = $this->ensureDefaultBoxesAndLoad($user->id);

            return Inertia::render('Admin/Payments/Index', [
                'isStudentPortal' => true,
                'boxes'           => $boxes,
            ]);
        }

        // School Manager & Admin View
        $selectedClass   = $request->integer('class_id');
        $selectedStudent = $request->integer('student_id');
        $search          = trim((string) $request->input('search', ''));

        if ($selectedStudent > 0) {
            $student = User::role('Student')->with('studentProfile')->findOrFail($selectedStudent);
            $boxes   = $this->ensureDefaultBoxesAndLoad($student->id);

            return Inertia::render('Admin/Payments/Index', [
                'isStudentPortal' => false,
                'studentDetail'   => $student,
                'boxes'           => $boxes,
                'selectedClass'   => $selectedClass,
            ]);
        }

        $query = User::role('Student')
            ->with(['studentProfile', 'paymentBoxes.file'])
            ->orderBy('name');

        if ($selectedClass > 0) {
            $query->whereHas('enrollments', fn ($q) => $q->where('class_id', $selectedClass));
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('studentProfile', fn ($sp) => $sp->where('roll_no', 'like', "%{$search}%"));
            });
        }

        $students = $query->get()->map(function ($st) {
            $files = $st->paymentBoxes->pluck('file')->filter();
            return [
                'id'           => $st->id,
                'name'         => $st->name,
                'roll_no'      => $st->studentProfile?->roll_no ?? '-',
                'boxes_count'  => max(10, $st->paymentBoxes->count()),
                'files_count'  => $files->count(),
                'submitted'    => $files->where('status', 'submitted')->count(),
                'last_upload'  => $files->max('uploaded_at')?->format('Y-m-d H:i') ?? '-',
            ];
        });

        return Inertia::render('Admin/Payments/Index', [
            'isStudentPortal' => false,
            'studentDetail'   => null,
            'students'        => $students,
            'classes'         => SchoolClass::orderBy('name')->get(['id', 'name']),
            'filters'         => ['class_id' => $selectedClass, 'search' => $search],
        ]);
    }

    public function upload(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'box_id'       => ['required', 'integer', 'exists:payment_boxes,id'],
            'payment_file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:10240'],
        ]);

        $box = PaymentBox::where('id', $request->integer('box_id'))
            ->where('student_id', $user->id)
            ->with('file')
            ->firstOrFail();

        if ($box->file && $box->file->status === 'submitted' && !$box->reupload_allowed) {
            return response()->json(['message' => 'This box is already submitted. Ask Admin or School Manager to allow re-upload.'], 422);
        }

        $uploadedFile = $request->file('payment_file');
        $ext          = strtolower($uploadedFile->getClientOriginalExtension() ?: 'jpg');
        $origName     = $uploadedFile->getClientOriginalName();
        $storedName   = 'box-' . $box->id . '-' . now()->format('YmdHis') . '-' . Str::random(6) . '.' . $ext;
        $relPath      = 'wpsp-payments/' . $user->id . '/' . $storedName;

        Storage::disk('local')->putFileAs('wpsp-payments/' . $user->id, $uploadedFile, $storedName);

        if ($box->file) {
            Storage::disk('local')->delete($box->file->relative_path);
            $box->file->update([
                'file_name'     => $origName,
                'stored_name'   => $storedName,
                'relative_path' => $relPath,
                'mime_type'     => $uploadedFile->getMimeType() ?: 'application/octet-stream',
                'file_size'     => $uploadedFile->getSize(),
                'status'        => 'draft',
                'uploaded_at'   => now(),
            ]);
            $fileModel = $box->file->fresh();
        } else {
            $fileModel = PaymentFile::create([
                'box_id'        => $box->id,
                'student_id'    => $user->id,
                'file_name'     => $origName,
                'stored_name'   => $storedName,
                'relative_path' => $relPath,
                'mime_type'     => $uploadedFile->getMimeType() ?: 'application/octet-stream',
                'file_size'     => $uploadedFile->getSize(),
                'status'        => 'draft',
                'uploaded_at'   => now(),
            ]);
        }

        return response()->json([
            'message'       => 'File added! Click "Submit Files" below when ready.',
            'file'          => $fileModel,
            'uploaded_date' => $fileModel->uploaded_at->format('Y-m-d H:i'),
        ]);
    }

    public function submit(Request $request)
    {
        $user = $request->user();

        $draftBoxIds = PaymentFile::where('student_id', $user->id)
            ->where('status', 'draft')
            ->pluck('box_id');

        if ($draftBoxIds->isEmpty()) {
            return back()->with('error', 'No pending files to submit.');
        }

        PaymentFile::where('student_id', $user->id)
            ->where('status', 'draft')
            ->update(['status' => 'submitted', 'submitted_at' => now()]);

        PaymentBox::where('student_id', $user->id)
            ->whereIn('id', $draftBoxIds)
            ->update(['reupload_allowed' => false]);

        return back()->with('success', $draftBoxIds->count() . ' payment file(s) submitted successfully.');
    }

    public function toggleReupload(PaymentBox $box, Request $request)
    {
        $allow = $request->boolean('allow', !$box->reupload_allowed);
        $box->update(['reupload_allowed' => $allow]);

        return back()->with('success', $allow ? 'Re-upload permission granted to student.' : 'Re-upload locked.');
    }

    public function destroyFile(PaymentFile $file)
    {
        Storage::disk('local')->delete($file->relative_path);
        $boxId = $file->box_id;
        $file->delete();
        PaymentBox::where('id', $boxId)->update(['reupload_allowed' => false]);

        return back()->with('success', 'Payment file deleted.');
    }

    public function createBox(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'box_label'  => ['nullable', 'string', 'max:120'],
        ]);

        $this->ensureDefaultBoxesAndLoad((int) $data['student_id']);
        $maxNum  = (int) PaymentBox::where('student_id', $data['student_id'])->max('box_number');
        $nextNum = max(11, $maxNum + 1);

        $box = PaymentBox::create([
            'student_id'       => $data['student_id'],
            'box_number'       => $nextNum,
            'box_label'        => trim((string) ($data['box_label'] ?? '')) ?: 'Payment ' . $nextNum,
            'is_custom'        => true,
            'reupload_allowed' => false,
            'created_by'       => $request->user()->id,
        ]);

        return back()->with('success', "Box \"{$box->box_label}\" created.");
    }

    public function downloadFile(PaymentFile $file, Request $request)
    {
        $user = $request->user();
        if (!$user->can('payments.download') && (int) $file->student_id !== $user->id) {
            abort(403);
        }

        if (!Storage::disk('local')->exists($file->relative_path)) {
            abort(404, 'File missing from storage.');
        }

        $fullPath = Storage::disk('local')->path($file->relative_path);
        $mode     = $request->input('mode') === 'attachment' ? 'attachment' : 'inline';

        return response()->file($fullPath, [
            'Content-Type'        => $file->mime_type,
            'Content-Disposition' => $mode . '; filename="' . str_replace('"', '', $file->file_name) . '"',
        ]);
    }

    public function downloadZip(Request $request)
    {
        $studentId = $request->integer('student_id');
        $classId   = $request->integer('class_id');

        $query = PaymentFile::with(['box', 'box.student.studentProfile']);
        if ($studentId > 0) {
            $query->where('student_id', $studentId);
        } elseif ($classId > 0) {
            $query->whereHas('box.student.enrollments', fn ($q) => $q->where('class_id', $classId));
        }
        $files = $query->get();

        if ($files->isEmpty()) {
            return back()->with('error', 'No payment files available to download.');
        }

        $tmpZip = tempnam(sys_get_temp_dir(), 'wpsp_zip_');
        $zip    = new ZipArchive();
        $zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $used = [];
        foreach ($files as $f) {
            if (!Storage::disk('local')->exists($f->relative_path)) {
                continue;
            }
            $prefix = Str::slug($f->box?->box_label ?? 'payment') . '_' . $f->file_name;
            if ($studentId === 0) {
                $st = $f->box?->student;
                $roll = $st?->studentProfile?->roll_no ? $st->studentProfile->roll_no . '_' : '';
                $folder = Str::slug($roll . ($st?->name ?? 'student-' . $f->student_id));
                $entry = $folder . '/' . $prefix;
            } else {
                $entry = $prefix;
            }
            if (isset($used[$entry])) {
                $used[$entry]++;
                $entry = pathinfo($entry, PATHINFO_DIRNAME) . '/' . pathinfo($entry, PATHINFO_FILENAME) . '_' . $used[$entry] . '.' . pathinfo($entry, PATHINFO_EXTENSION);
                $entry = ltrim($entry, './');
            } else {
                $used[$entry] = 1;
            }
            $zip->addFile(Storage::disk('local')->path($f->relative_path), $entry);
        }
        $zip->close();

        $zipName = $studentId > 0 ? "student-{$studentId}-payments.zip" : 'all-students-payments-' . date('Y-m-d') . '.zip';
        return response()->download($tmpZip, $zipName)->deleteFileAfterSend(true);
    }

    private function ensureDefaultBoxesAndLoad(int $studentId)
    {
        $existing = PaymentBox::where('student_id', $studentId)->pluck('box_number')->all();
        for ($i = 1; $i <= 10; $i++) {
            if (!in_array($i, $existing, true)) {
                PaymentBox::create([
                    'student_id' => $studentId,
                    'box_number' => $i,
                    'box_label'  => 'Payment ' . $i,
                ]);
            }
        }

        return PaymentBox::with('file')
            ->where('student_id', $studentId)
            ->orderBy('box_number')
            ->get();
    }
}
