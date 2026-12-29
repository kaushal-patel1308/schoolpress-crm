<?php

use App\Http\Controllers\Admin\AcademicController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DirectoryController;
use App\Http\Controllers\Admin\EventNotifyController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\PageBuilderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TimetableAttendanceController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

// Public School Website (or redirects to /admin/login if disabled in Settings)
Route::get('/', [WebsiteController::class, 'home'])->name('home');
Route::get('/page/{slug}', [WebsiteController::class, 'show'])->name('website.page');

// Convenience redirect from /login -> /admin/login
Route::redirect('/login', '/admin/login');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', fn () => redirect()->route('admin.dashboard'));

        // User Profile & Password Management (available to every signed-in user)
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // Dynamic Roles & Permissions Matrix
        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
            Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
            Route::put('/roles/{role}', [RoleController::class, 'updatePermissions'])->name('roles.update');
            Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        });

        // General Settings & Public Website CMS
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/demo-load', [SettingController::class, 'loadDemoData'])->name('settings.demo-load');
            Route::post('/settings/demo-reset', [SettingController::class, 'resetDemoData'])->name('settings.demo-reset');
        });

        // Visual Website Page Builder (GrapesJS)
        Route::middleware('permission:pages.manage')->group(function () {
            Route::get('/pages', [PageBuilderController::class, 'index'])->name('pages.index');
            Route::post('/pages', [PageBuilderController::class, 'store'])->name('pages.store');
            Route::get('/pages/{page}/edit', [PageBuilderController::class, 'edit'])->name('pages.edit');
            Route::put('/pages/{page}', [PageBuilderController::class, 'update'])->name('pages.update');
            Route::post('/pages/{page}/upload-asset', [PageBuilderController::class, 'uploadAsset'])->name('pages.upload');
            Route::delete('/pages/{page}', [PageBuilderController::class, 'destroy'])->name('pages.destroy');
        });

        // Bulk Import Sample CSV Templates + Password Actions
        Route::get('/import/sample/{type}', [DirectoryController::class, 'downloadImportSample'])->name('import.sample');
        Route::post('/users/{user}/password', [DirectoryController::class, 'changeUserPassword'])->name('users.password');
        Route::post('/users/{user}/reset-link', [DirectoryController::class, 'sendPasswordResetLink'])->name('users.reset-link');
        Route::put('/users/{user}/permissions', [DirectoryController::class, 'updateUserPermissions'])->middleware('permission:roles.manage')->name('users.permissions');

        // Students
        Route::get('/students', [DirectoryController::class, 'students'])->middleware('permission:students.view')->name('students.index');
        Route::get('/students/{user}/history', [DirectoryController::class, 'studentHistory'])->name('students.history');
        Route::post('/students', [DirectoryController::class, 'storeStudent'])->middleware('permission:students.create')->name('students.store');
        Route::post('/students/import', [DirectoryController::class, 'importStudents'])->middleware('permission:students.create')->name('students.import');
        Route::put('/students/{user}', [DirectoryController::class, 'updateStudent'])->middleware('permission:students.edit')->name('students.update');
        Route::delete('/students/{user}', [DirectoryController::class, 'destroyStudent'])->middleware('permission:students.delete')->name('students.destroy');

        // Instructors & Staff
        Route::get('/teachers', [DirectoryController::class, 'teachers'])->middleware('permission:teachers.view')->name('teachers.index');
        Route::post('/teachers', [DirectoryController::class, 'storeTeacher'])->middleware('permission:teachers.create')->name('teachers.store');
        Route::post('/teachers/import', [DirectoryController::class, 'importTeachers'])->middleware('permission:teachers.create')->name('teachers.import');
        Route::put('/teachers/{user}', [DirectoryController::class, 'updateTeacher'])->middleware('permission:teachers.edit')->name('teachers.update');
        Route::delete('/teachers/{user}', [DirectoryController::class, 'destroyTeacher'])->middleware('permission:teachers.delete')->name('teachers.destroy');

        // Parents
        Route::get('/parents', [DirectoryController::class, 'parents'])->middleware('permission:parents.view')->name('parents.index');
        Route::post('/parents', [DirectoryController::class, 'storeParent'])->middleware('permission:parents.create')->name('parents.store');

        // Classes & Subjects (Flexible Modes)
        Route::get('/classes', [AcademicController::class, 'classesIndex'])->middleware('permission:classes.view')->name('classes.index');
        Route::post('/classes', [AcademicController::class, 'storeClass'])->middleware('permission:classes.manage')->name('classes.store');
        Route::post('/classes/import', [AcademicController::class, 'importClasses'])->middleware('permission:classes.manage')->name('classes.import');
        Route::put('/classes/{schoolClass}', [AcademicController::class, 'updateClass'])->middleware('permission:classes.manage')->name('classes.update');
        Route::delete('/classes/{schoolClass}', [AcademicController::class, 'destroyClass'])->middleware('permission:classes.manage')->name('classes.destroy');

        Route::get('/subjects', [AcademicController::class, 'subjectsIndex'])->middleware('permission:subjects.view')->name('subjects.index');
        Route::post('/subjects', [AcademicController::class, 'storeSubject'])->middleware('permission:subjects.manage')->name('subjects.store');
        Route::post('/subjects/import', [AcademicController::class, 'importSubjects'])->middleware('permission:subjects.manage')->name('subjects.import');
        Route::put('/subjects/{subject}', [AcademicController::class, 'updateSubject'])->middleware('permission:subjects.manage')->name('subjects.update');
        Route::delete('/subjects/{subject}', [AcademicController::class, 'destroySubject'])->middleware('permission:subjects.manage')->name('subjects.destroy');

        // Exams, Coefficients, Marks & Final Weighted Grades
        Route::get('/exams', [ExamController::class, 'index'])->middleware('permission:exams.view')->name('exams.index');
        Route::post('/exams', [ExamController::class, 'store'])->middleware('permission:exams.manage')->name('exams.store');
        Route::put('/exams/{exam}', [ExamController::class, 'update'])->middleware('permission:exams.manage')->name('exams.update');
        Route::delete('/exams/{exam}', [ExamController::class, 'destroy'])->middleware('permission:exams.manage')->name('exams.destroy');

        Route::get('/exam-coefficients', [ExamController::class, 'coefficients'])->middleware('permission:exams.coefficients')->name('exams.coefficients');
        Route::post('/exam-coefficients', [ExamController::class, 'saveCoefficients'])->middleware('permission:exams.coefficients')->name('exams.coefficients.save');

        Route::get('/marks', [ExamController::class, 'marks'])->middleware('permission:marks.entry')->name('marks.index');
        Route::post('/marks', [ExamController::class, 'saveMarks'])->middleware('permission:marks.entry')->name('marks.save');
        Route::get('/marks/export', [ExamController::class, 'exportMarksCsv'])->middleware('permission:marks.view')->name('marks.export');

        Route::get('/final-grades', [ExamController::class, 'finalGrades'])->middleware('permission:grades.view')->name('grades.index');

        // Time Table & Attendance
        Route::get('/timetable', [TimetableAttendanceController::class, 'timetable'])->middleware('permission:timetable.view')->name('timetable.index');
        Route::post('/working-hours', [TimetableAttendanceController::class, 'storeWorkingHour'])->middleware('permission:timetable.manage')->name('working-hours.store');
        Route::post('/timetable/slot', [TimetableAttendanceController::class, 'saveTimetableSlot'])->middleware('permission:timetable.manage')->name('timetable.slot');

        Route::get('/attendance', [TimetableAttendanceController::class, 'attendance'])->middleware('permission:attendance.view')->name('attendance.index');
        Route::get('/attendance/export', [TimetableAttendanceController::class, 'exportAttendanceCsv'])->middleware('permission:attendance.view')->name('attendance.export');
        Route::post('/attendance', [TimetableAttendanceController::class, 'saveAttendance'])->middleware('permission:attendance.mark')->name('attendance.save');

        // Events & Notifications
        Route::get('/events', [EventNotifyController::class, 'events'])->middleware('permission:events.view')->name('events.index');
        Route::post('/events', [EventNotifyController::class, 'storeEvent'])->middleware('permission:events.manage')->name('events.store');
        Route::put('/events/{event}', [EventNotifyController::class, 'updateEvent'])->middleware('permission:events.manage')->name('events.update');
        Route::delete('/events/{event}', [EventNotifyController::class, 'destroyEvent'])->middleware('permission:events.manage')->name('events.destroy');

        Route::get('/notifications', [EventNotifyController::class, 'notifications'])->middleware('permission:notifications.view')->name('notifications.index');
        Route::post('/notifications', [EventNotifyController::class, 'storeNotification'])->middleware('permission:notifications.manage')->name('notifications.store');
        Route::delete('/notifications/{notification}', [EventNotifyController::class, 'destroyNotification'])->middleware('permission:notifications.manage')->name('notifications.destroy');

        // Student Payments Document Management
        Route::get('/payments', [PaymentController::class, 'index'])
            ->middleware('permission:payments.portal|payments.view_all')
            ->name('payments.index');
        Route::post('/payments/upload', [PaymentController::class, 'upload'])
            ->middleware('permission:payments.portal')
            ->name('payments.upload');
        Route::post('/payments/submit', [PaymentController::class, 'submit'])
            ->middleware('permission:payments.portal')
            ->name('payments.submit');
        Route::post('/payments/box/{box}/reupload', [PaymentController::class, 'toggleReupload'])
            ->middleware('permission:payments.allow_reupload')
            ->name('payments.reupload');
        Route::delete('/payments/file/{file}', [PaymentController::class, 'destroyFile'])
            ->middleware('permission:payments.delete')
            ->name('payments.file.delete');
        Route::post('/payments/box', [PaymentController::class, 'createBox'])
            ->middleware('permission:payments.create_box')
            ->name('payments.box.create');
        Route::get('/payments/file/{file}', [PaymentController::class, 'downloadFile'])
            ->middleware('permission:payments.portal|payments.download')
            ->name('payments.file.download');
        Route::get('/payments/zip', [PaymentController::class, 'downloadZip'])
            ->middleware('permission:payments.download')
            ->name('payments.zip');
    });
});
