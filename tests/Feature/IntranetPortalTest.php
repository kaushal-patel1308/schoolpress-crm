<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\PaymentBox;
use App\Models\PaymentFile;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntranetPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_homepage_renders_and_guest_admin_redirects_to_login(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Intranet SAME-PARIS');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertStatus(200);
    }

    public function test_super_admin_can_login_and_access_all_modules_and_final_weighted_grades(): void
    {
        $admin = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/dashboard')->assertStatus(200);

        foreach ([
            '/admin/roles',
            '/admin/settings',
            '/admin/students',
            '/admin/teachers',
            '/admin/parents',
            '/admin/classes',
            '/admin/subjects',
            '/admin/exams',
            '/admin/exam-coefficients',
            '/admin/marks',
            '/admin/final-grades',
            '/admin/timetable',
            '/admin/attendance',
            '/admin/events',
            '/admin/notifications',
            '/admin/payments',
        ] as $route) {
            $this->actingAs($admin)->get($route)->assertStatus(200);
        }

        // Verify seeded weighted final grade (15 * 40% + 12 * 60% = 13.20)
        $this->actingAs($admin)->get('/admin/exams?tab=weights')
            ->assertStatus(200)
            ->assertSee('"activeTab":"weights"', false);

        $response = $this->actingAs($admin)->get('/admin/final-grades');
        $response->assertStatus(200);
        $response->assertSee('"final_grade":13.2', false);

        // Verify Marks CSV export
        $class   = SchoolClass::firstOrFail();
        $subject = Subject::firstOrFail();
        $exam    = Exam::firstOrFail();
        $csv = $this->actingAs($admin)->get("/admin/marks/export?class_id={$class->id}&subject_id={$subject->id}&exam_id={$exam->id}");
        $csv->assertStatus(200);
        $this->assertStringContainsString('Sno,Rollno,Name,Mark,Remarks', $csv->streamedContent());
        $this->assertStringContainsString('Cheyma Abass', $csv->streamedContent());
    }

    public function test_dynamic_custom_role_and_role_boundaries_work_strictly(): void
    {
        $admin      = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $instructor = User::where('email', 'instructor@intranetsameparis.fr')->firstOrFail();
        $manager    = User::where('email', 'manager@intranetsameparis.fr')->firstOrFail();
        $student    = User::where('email', 'student@intranetsameparis.fr')->firstOrFail();

        // Create Student without username field (tests safe username generation)
        $class = SchoolClass::firstOrFail();
        $this->actingAs($admin)->post('/admin/students', [
            'first_name' => 'Lucas',
            'last_name'  => 'Martin',
            'email'      => 'lucas.test@intranetsameparis.fr',
            'password'   => 'password',
            'roll_no'    => 'T999',
            'class_ids'  => [$class->id],
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'lucas.test@intranetsameparis.fr']);

        // Create a brand new dynamic role from UI endpoint without code edits
        $this->actingAs($admin)->post('/admin/roles', [
            'name'        => 'Coordinator',
            'permissions' => ['dashboard.view', 'students.view', 'attendance.view'],
        ])->assertRedirect();

        $this->assertDatabaseHas('roles', ['name' => 'Coordinator']);

        // Instructor cannot access roles, settings, student edit, or payments
        $this->actingAs($instructor)->get('/admin/roles')->assertStatus(403);
        $this->actingAs($instructor)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($instructor)->get('/admin/payments')->assertStatus(403);
        $this->actingAs($instructor)->put("/admin/students/{$student->id}", [
            'name'  => 'Hacked Name',
            'email' => $student->email,
        ])->assertStatus(403);

        // School manager can view payments, cannot delete payment files or create boxes
        $this->actingAs($manager)->get('/admin/payments')->assertStatus(200);
        $this->actingAs($manager)->post('/admin/payments/box', [
            'student_id' => $student->id,
            'box_label'  => 'Payment 11',
        ])->assertStatus(403);

        // Student can access payments and final-grades, blocked from roles/students/zip
        $this->actingAs($student)->get('/admin/payments')->assertStatus(200);
        $this->actingAs($student)->get('/admin/final-grades')->assertStatus(200);
        $this->actingAs($student)->get('/admin/roles')->assertStatus(403);
        $this->actingAs($student)->get('/admin/students')->assertStatus(403);
        $this->actingAs($student)->get('/admin/payments/zip')->assertStatus(403);
    }

    public function test_student_payments_upload_submit_reupload_and_admin_controls(): void
    {
        Storage::fake('local');

        $admin   = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $manager = User::where('email', 'manager@intranetsameparis.fr')->firstOrFail();
        $student = User::where('email', 'student@intranetsameparis.fr')->firstOrFail();

        // Visiting payments auto-provisions 10 default boxes for the student
        $this->actingAs($student)->get('/admin/payments')->assertStatus(200);
        $this->assertEquals(10, PaymentBox::where('student_id', $student->id)->count());

        $box1 = PaymentBox::where('student_id', $student->id)->where('box_number', 1)->firstOrFail();

        // Upload draft PDF
        $file1 = UploadedFile::fake()->create('receipt1.pdf', 120, 'application/pdf');
        $this->actingAs($student)->post('/admin/payments/upload', [
            'box_id'       => $box1->id,
            'payment_file' => $file1,
        ])->assertStatus(200)->assertJsonFragment(['file_name' => 'receipt1.pdf']);

        $this->assertDatabaseHas('payment_files', [
            'box_id'     => $box1->id,
            'student_id' => $student->id,
            'file_name'  => 'receipt1.pdf',
            'status'     => 'draft',
        ]);

        // Replace draft before submitting (mistake correction)
        $file2 = UploadedFile::fake()->create('receipt_fixed.png', 100, 'image/png');
        $this->actingAs($student)->post('/admin/payments/upload', [
            'box_id'       => $box1->id,
            'payment_file' => $file2,
        ])->assertStatus(200)->assertJsonFragment(['file_name' => 'receipt_fixed.png']);

        $this->assertDatabaseHas('payment_files', [
            'box_id'    => $box1->id,
            'file_name' => 'receipt_fixed.png',
            'status'    => 'draft',
        ]);

        // Single Submit action locks submitted file
        $this->actingAs($student)->post('/admin/payments/submit')->assertRedirect();
        $this->assertDatabaseHas('payment_files', [
            'box_id' => $box1->id,
            'status' => 'submitted',
        ]);

        // Locked submitted file cannot be replaced until manager/admin allows re-upload
        $file3 = UploadedFile::fake()->create('blocked.pdf', 50, 'application/pdf');
        $this->actingAs($student)->post('/admin/payments/upload', [
            'box_id'       => $box1->id,
            'payment_file' => $file3,
        ])->assertStatus(422);

        // School Manager grants re-upload
        $this->actingAs($manager)->post("/admin/payments/box/{$box1->id}/reupload", ['allow' => true])
            ->assertRedirect();
        $this->assertTrue((bool) $box1->fresh()->reupload_allowed);

        // Now student can re-upload
        $this->actingAs($student)->post('/admin/payments/upload', [
            'box_id'       => $box1->id,
            'payment_file' => $file3,
        ])->assertStatus(200);

        // Admin downloads ZIP & creates Payment 11 box & deletes file
        $this->actingAs($admin)->get("/admin/payments/zip?student_id={$student->id}")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/zip');

        $this->actingAs($admin)->post('/admin/payments/box', [
            'student_id' => $student->id,
            'box_label'  => 'Payment 11',
        ])->assertRedirect();
        $this->assertDatabaseHas('payment_boxes', [
            'student_id' => $student->id,
            'box_number' => 11,
            'box_label'  => 'Payment 11',
        ]);

        $paymentFile = PaymentFile::where('box_id', $box1->id)->firstOrFail();
        $this->actingAs($admin)->delete("/admin/payments/file/{$paymentFile->id}")->assertRedirect();
        $this->assertDatabaseMissing('payment_files', ['id' => $paymentFile->id]);
    }

    public function test_attendance_supports_both_daily_and_per_subject_modes(): void
    {
        $admin   = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $student = User::where('email', 'student@intranetsameparis.fr')->firstOrFail();
        $class   = SchoolClass::firstOrFail();
        $subject = Subject::firstOrFail();

        // 1. Both mode: save a daily attendance entry AND a per-subject timeframe entry on the same date
        $this->actingAs($admin)->post('/admin/attendance', [
            'class_id'   => $class->id,
            'subject_id' => 0,
            'date'       => '2026-12-24',
            'entries'    => [
                $student->id => ['status' => 'present', 'reason' => 'Morning roll call'],
            ],
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/attendance', [
            'class_id'   => $class->id,
            'subject_id' => $subject->id,
            'date'       => '2026-12-24',
            'start_time' => '10:00',
            'end_time'   => '12:00',
            'entries'    => [
                $student->id => ['status' => 'late', 'reason' => 'Train delay'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'user_id'    => $student->id,
            'subject_id' => null,
            'date'       => '2026-12-24',
            'status'     => 'present',
        ]);
        $this->assertDatabaseHas('attendances', [
            'user_id'    => $student->id,
            'subject_id' => $subject->id,
            'date'       => '2026-12-24',
            'start_time' => '10:00:00',
            'status'     => 'late',
        ]);

        // 2. Switch setting to per_subject: missing subject_id is rejected
        \App\Models\Setting::setValue('attendance_mode', 'per_subject');
        $this->actingAs($admin)->post('/admin/attendance', [
            'class_id' => $class->id,
            'date'     => '2026-12-25',
            'entries'  => [$student->id => ['status' => 'present']],
        ])->assertSessionHasErrors('subject_id');

        // 3. Switch setting to daily: forces subject_id null even if submitted
        \App\Models\Setting::setValue('attendance_mode', 'daily');
        $this->actingAs($admin)->post('/admin/attendance', [
            'class_id'   => $class->id,
            'subject_id' => $subject->id,
            'date'       => '2026-12-26',
            'entries'    => [$student->id => ['status' => 'absent', 'reason' => 'Medical certificate']],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'user_id'    => $student->id,
            'subject_id' => null,
            'date'       => '2026-12-26',
            'status'     => 'absent',
        ]);

        // 4. Report filtering by class/subject/student & CSV export
        $this->actingAs($admin)
            ->get("/admin/attendance?tab=report&filter_class_id={$class->id}&filter_subject_id={$subject->id}&filter_student_id={$student->id}")
            ->assertStatus(200)
            ->assertSee('Train delay');

        $csv = $this->actingAs($admin)
            ->get("/admin/attendance/export?filter_class_id={$class->id}&filter_subject_id={$subject->id}&filter_student_id={$student->id}");
        $csv->assertStatus(200);
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Date,"Roll No","Student Name",Class,Subject,Timeframe,Status,Reason,"Marked By"', $content);
        $this->assertStringContainsString('Train delay', $content);
        $this->assertStringNotContainsString('Morning roll call', $content);

        // Student can view & export only their own attendance
        $studentCsv = $this->actingAs($student)->get('/admin/attendance/export');
        $studentCsv->assertStatus(200);
        $this->assertStringContainsString('Cheyma Abass', $studentCsv->streamedContent());
    }

    public function test_announcement_emails_selected_audience_and_filters_visibility(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $admin      = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $instructor = User::where('email', 'instructor@intranetsameparis.fr')->firstOrFail();
        $student    = User::where('email', 'student@intranetsameparis.fr')->firstOrFail();

        // Publish announcement only to Students with email enabled
        $this->actingAs($admin)->post('/admin/notifications', [
            'title'         => 'Student Exam Reminder',
            'message'       => 'Please check final weighted grades.',
            'audience_type' => 'students',
            'send_email'    => true,
        ])->assertRedirect();

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\AnnouncementMail::class, fn ($m) => $m->hasTo($student->email));
        \Illuminate\Support\Facades\Mail::assertNotSent(\App\Mail\AnnouncementMail::class, fn ($m) => $m->hasTo($instructor->email));

        $this->assertDatabaseHas('notifications', [
            'title'         => 'Student Exam Reminder',
            'audience_type' => 'students',
            'send_email'    => 1,
            'emailed_count' => 1,
        ]);

        // Publish an Instructor-only announcement without emailing Students
        $this->actingAs($admin)->post('/admin/notifications', [
            'title'         => 'Faculty Meeting',
            'message'       => 'Staff room at 17:00.',
            'audience_type' => 'teachers',
            'send_email'    => false,
        ])->assertRedirect();

        // Student sees Student Exam Reminder, NOT Faculty Meeting
        $this->actingAs($student)->get('/admin/notifications')
            ->assertStatus(200)
            ->assertSee('Student Exam Reminder')
            ->assertDontSee('Faculty Meeting');
    }

    public function test_any_authenticated_user_can_view_and_update_own_profile_and_password(): void
    {
        $student = User::where('email', 'student@intranetsameparis.fr')->firstOrFail();

        $this->actingAs($student)->get('/admin/profile')
            ->assertStatus(200)
            ->assertSee($student->email);

        $this->actingAs($student)->put('/admin/profile', [
            'first_name' => 'Cheyma',
            'last_name'  => 'Abass',
            'email'      => $student->email,
            'phone'      => '+33 6 11 22 33 44',
            'city'       => 'Paris',
            'country'    => 'France',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id'    => $student->id,
            'phone' => '+33 6 11 22 33 44',
        ]);
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $student->id,
            'city'    => 'Paris',
        ]);

        // Wrong current password rejected
        $this->actingAs($student)->put('/admin/profile/password', [
            'current_password'      => 'wrongpass',
            'password'              => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrors('current_password');

        // Correct current password updates password
        $this->actingAs($student)->put('/admin/profile/password', [
            'current_password'      => 'password',
            'password'              => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newpass123', $student->fresh()->password));
    }

    public function test_one_click_demo_data_load_and_reset_respects_permissions(): void
    {
        Storage::fake('local');

        $admin      = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $instructor = User::where('email', 'instructor@intranetsameparis.fr')->firstOrFail();

        // Non-admin blocked
        $this->actingAs($instructor)->post('/admin/settings/demo-load')->assertStatus(403);
        $this->actingAs($instructor)->post('/admin/settings/demo-reset')->assertStatus(403);

        // Super Admin loads full demo dataset (idempotent)
        $this->actingAs($admin)->post('/admin/settings/demo-load')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertGreaterThanOrEqual(8, User::role('Student')->count());
        $this->assertGreaterThanOrEqual(3, SchoolClass::count());
        $this->assertGreaterThanOrEqual(5, Subject::count());
        $this->assertGreaterThanOrEqual(6, Exam::count());
        $this->assertGreaterThanOrEqual(4, PaymentFile::count());

        $samplePayment = PaymentFile::firstOrFail();
        Storage::disk('local')->assertExists($samplePayment->relative_path);

        // Reset clears sample records while preserving Super Admin
        $this->actingAs($admin)->post('/admin/settings/demo-reset')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals(0, SchoolClass::count());
        $this->assertEquals(0, PaymentFile::count());
        $this->assertDatabaseHas('users', ['email' => 'admin@intranetsameparis.fr']);
    }

    public function test_grapesjs_visual_page_builder_creates_edits_and_publishes_pages(): void
    {
        $admin   = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $student = User::where('email', 'student@intranetsameparis.fr')->firstOrFail();

        // Starter public pages render cleanly
        $this->get('/')->assertStatus(200)->assertSee('Bienvenue à SAME-PARIS');
        $this->get('/page/about')->assertStatus(200)->assertSee('Excellence Académique');
        $this->get('/page/contact')->assertStatus(200)->assertSee('Contactez SAME-PARIS');

        // Student blocked from page builder
        $this->actingAs($student)->get('/admin/pages')->assertStatus(403);

        // Super Admin opens pages list and creates a new custom page
        $this->actingAs($admin)->get('/admin/pages')->assertStatus(200)->assertSee('Accueil');

        $createRes = $this->actingAs($admin)->post('/admin/pages', [
            'title'       => 'Admissions 2027',
            'slug'        => 'admissions-2027',
            'show_in_nav' => true,
        ]);
        $createdPage = \App\Models\Page::where('slug', 'admissions-2027')->firstOrFail();
        $createRes->assertRedirect("/admin/pages/{$createdPage->id}/edit");

        // Open Visual Builder & save custom GrapesJS HTML + CSS
        $this->actingAs($admin)->get("/admin/pages/{$createdPage->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->putJson("/admin/pages/{$createdPage->id}", [
            'title'          => 'Admissions 2027',
            'slug'           => 'admissions-2027',
            'is_published'   => true,
            'show_in_nav'    => true,
            'html_content'   => '<section class="custom-adm"><h1>Apply Now to SAME-PARIS</h1></section>',
            'css_content'    => '.custom-adm { background: #111827; color: #fff; }',
            'gjs_components' => '[]',
            'gjs_styles'     => '[]',
        ])->assertStatus(200);

        // Live public page reflects saved HTML & CSS and appears in navigation
        $this->get('/page/admissions-2027')
            ->assertStatus(200)
            ->assertSee('Apply Now to SAME-PARIS')
            ->assertSee('.custom-adm');
    }

    public function test_bulk_csv_and_xlsx_imports_and_password_management_work(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $admin      = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $instructor = User::where('email', 'instructor@intranetsameparis.fr')->firstOrFail();
        $student    = User::where('email', 'student@intranetsameparis.fr')->firstOrFail();
        $parent     = User::where('email', 'parent@intranetsameparis.fr')->firstOrFail();

        // Sample CSV download
        $this->actingAs($admin)->get('/admin/import/sample/students')->assertStatus(200);

        // 1. Semicolon-delimited French CSV import for Classes & Subjects
        $classCsv = UploadedFile::fake()->createWithContent(
            'classes.csv',
            "code;class_name;capacity;academic_year;incharge_email\nB3-AI;Bachelor 3 IA;25;2026-2027;instructor@intranetsameparis.fr\n"
        );
        $this->actingAs($admin)->post('/admin/classes/import', ['file' => $classCsv])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('school_classes', ['code' => 'B3-AI', 'name' => 'Bachelor 3 IA']);

        $subjectCsv = UploadedFile::fake()->createWithContent(
            'subjects.csv',
            "code;subject_name;max_mark;pass_mark;classes;instructor_email\nAI-401;Stratégie d'IA & Innovation;20;10;B3-AI;instructor@intranetsameparis.fr\n"
        );
        $this->actingAs($admin)->post('/admin/subjects/import', ['file' => $subjectCsv])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('subjects', ['code' => 'AI-401', 'name' => "Stratégie d'IA & Innovation"]);

        // 2. Real XLSX Excel import for Staff & Students
        $xlsxPath = sys_get_temp_dir() . '/test_students_' . uniqid() . '.xlsx';
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['first_name', 'last_name', 'email', 'roll_no', 'class', 'password'],
            ['Claire', 'Morel', 'claire.morel@intranetsameparis.fr', 'B3001', 'B3-AI', 'secret123'],
        ]);
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($xlsxPath);

        $xlsxUpload = new UploadedFile($xlsxPath, 'students.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($admin)->post('/admin/students/import', ['file' => $xlsxUpload])
            ->assertRedirect()
            ->assertSessionHas('success');
        @unlink($xlsxPath);

        $importedStudent = User::where('email', 'claire.morel@intranetsameparis.fr')->firstOrFail();
        $this->assertEquals(10, PaymentBox::where('student_id', $importedStudent->id)->count());

        $teacherCsv = UploadedFile::fake()->createWithContent(
            'teachers.csv',
            "first_name,last_name,email,emp_code,role\nPaul,Durand,paul.durand@intranetsameparis.fr,PROF-99,Instructor\n"
        );
        $this->actingAs($admin)->post('/admin/teachers/import', ['file' => $teacherCsv])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['email' => 'paul.durand@intranetsameparis.fr']);

        // 3. Instructor cannot change Student password or send reset link
        $this->actingAs($instructor)->post("/admin/users/{$student->id}/password", [
            'password' => 'hacked123', 'password_confirmation' => 'hacked123',
        ])->assertStatus(403);

        // 4. Super Admin changes Parent password directly
        $this->actingAs($admin)->post("/admin/users/{$parent->id}/password", [
            'password' => 'parentPass99', 'password_confirmation' => 'parentPass99',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('parentPass99', $parent->fresh()->password));

        // 5. Super Admin sends password reset link & user completes reset
        $this->actingAs($admin)->post("/admin/users/{$student->id}/reset-link")
            ->assertRedirect()
            ->assertSessionHas('success');

        $sentToken = null;
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\UserPasswordResetMail::class, function ($mail) use ($student, &$sentToken) {
            if ($mail->hasTo($student->email)) {
                if (preg_match('#/reset-password/([^?]+)#', $mail->resetUrl, $m)) {
                    $sentToken = $m[1];
                }
                return true;
            }
            return false;
        });
        $this->assertNotNull($sentToken);

        $this->get("/reset-password/{$sentToken}?email=" . urlencode($student->email))->assertStatus(200);
        $this->post('/reset-password', [
            'token'                 => $sentToken,
            'email'                 => $student->email,
            'password'              => 'resetDone2027',
            'password_confirmation' => 'resetDone2027',
        ])->assertRedirect('/admin/login');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('resetDone2027', $student->fresh()->password));
    }

    public function test_moving_student_to_new_class_preserves_historical_marks_and_attendance(): void
    {
        $admin   = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $student = User::where('email', 'student@intranetsameparis.fr')->firstOrFail();
        $parent  = User::where('email', 'parent@intranetsameparis.fr')->firstOrFail();

        $otherStudent = User::create([
            'name'       => 'Other Student',
            'first_name' => 'Other',
            'last_name'  => 'Student',
            'email'      => 'other.student@intranetsameparis.fr',
            'username'   => 'other_student',
            'password'   => \Illuminate\Support\Facades\Hash::make('password'),
        ]);
        $otherStudent->assignRole('Student');

        $classA = SchoolClass::where('name', 'Bachelor 2 Marketing')->firstOrFail();
        $classB = SchoolClass::create([
            'name'          => 'Master 1 Digital Strategy',
            'code'          => 'M1-DIG',
            'capacity'      => 30,
            'academic_year' => '2026-2027',
        ]);

        // Log attendance & verify existing mark in Class A before transfer
        \App\Models\Attendance::create([
            'attendable_type' => 'student',
            'user_id'         => $student->id,
            'class_id'        => $classA->id,
            'date'            => '2026-10-15',
            'status'          => 'present',
            'reason'          => 'On time for Marketing lecture',
            'marked_by'       => $admin->id,
        ]);

        // Move student from Class A to Class B via updateStudent
        $this->actingAs($admin)->put("/admin/students/{$student->id}", [
            'first_name'  => $student->first_name,
            'last_name'   => $student->last_name,
            'email'       => $student->email,
            'roll_no'     => 'M1-042',
            'class_ids'   => [$classB->id],
            'subject_ids' => [],
        ])->assertRedirect();

        // Class A enrollment is archived (completed + ended_at), NOT deleted; Class B is active
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'class_id'   => $classA->id,
            'status'     => 'completed',
        ]);
        $archived = \App\Models\Enrollment::where('student_id', $student->id)
            ->where('class_id', $classA->id)
            ->firstOrFail();
        $this->assertNotNull($archived->ended_at);

        $this->assertDatabaseHas('enrollments', [
            'student_id'    => $student->id,
            'class_id'      => $classB->id,
            'status'        => 'active',
            'academic_year' => '2026-2027',
        ]);

        // Transferred student no longer appears on Class A active Marks Entry or active Attendance Marking,
        // yet Staff can still view them on Final Grades when include_archived=1
        $subjectA = Subject::firstOrFail();
        $examA    = Exam::where('class_id', $classA->id)->firstOrFail();

        $this->actingAs($admin)
            ->get("/admin/marks?class_id={$classA->id}&subject_id={$subjectA->id}&exam_id={$examA->id}")
            ->assertStatus(200)
            ->assertDontSee($student->email);

        $this->actingAs($admin)
            ->get("/admin/attendance?class_id={$classA->id}&date=2026-12-25")
            ->assertStatus(200)
            ->assertDontSee($student->email);

        $this->actingAs($admin)
            ->get("/admin/final-grades?class_id={$classA->id}&subject_id={$subjectA->id}&include_archived=1")
            ->assertStatus(200)
            ->assertSee($student->name);

        // Full Academic History page accessible to Admin, the Student, and linked Parent; blocked (403) for unrelated student
        foreach ([$admin, $student, $parent] as $viewer) {
            $this->actingAs($viewer)
                ->get("/admin/students/{$student->id}/history")
                ->assertStatus(200)
                ->assertSee('Master 1 Digital Strategy')
                ->assertSee('Bachelor 2 Marketing')
                ->assertSee('On time for Marketing lecture');
        }

        $this->actingAs($otherStudent)
            ->get("/admin/students/{$student->id}/history")
            ->assertStatus(403);
    }

    public function test_admin_can_upload_and_remove_site_logo_and_favicon(): void
    {
        $admin = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();

        $logo    = UploadedFile::fake()->image('school-logo.png', 200, 80);
        $favicon = UploadedFile::fake()->image('school-favicon.png', 64, 64);

        $this->actingAs($admin)->post('/admin/settings', [
            'school_name'           => 'Intranet SAME-PARIS',
            'school_slogan'         => 'Excellence & Innovation',
            'academic_mode'         => 'class_and_subject',
            'attendance_mode'       => 'both',
            'enable_public_website' => '1',
            'site_logo'             => $logo,
            'site_favicon'          => $favicon,
        ])->assertRedirect()->assertSessionHas('success');

        $logoPath    = \App\Models\Setting::getValue('site_logo');
        $faviconPath = \App\Models\Setting::getValue('site_favicon');

        $this->assertNotEmpty($logoPath);
        $this->assertNotEmpty($faviconPath);
        $this->assertFileExists(public_path($logoPath));
        $this->assertFileExists(public_path($faviconPath));

        // Rendered in public website, Inertia admin shell, and login page
        $this->get('/')
            ->assertStatus(200)
            ->assertSee($faviconPath)
            ->assertSee($logoPath);

        $this->actingAs($admin)->get('/admin/settings')
            ->assertStatus(200)
            ->assertSee($faviconPath)
            ->assertInertia(fn ($page) => $page
                ->where('settings.logo_url', asset($logoPath))
                ->where('settings.favicon_url', asset($faviconPath))
            );

        auth()->logout();
        $this->get('/admin/login')
            ->assertStatus(200)
            ->assertSee($faviconPath)
            ->assertInertia(fn ($page) => $page
                ->where('settings.logo_url', asset($logoPath))
                ->where('settings.favicon_url', asset($faviconPath))
            );

        // Removing logo & favicon deletes the uploaded files cleanly
        $this->actingAs($admin)->post('/admin/settings', [
            'school_name'           => 'Intranet SAME-PARIS',
            'academic_mode'         => 'class_and_subject',
            'attendance_mode'       => 'both',
            'enable_public_website' => '1',
            'remove_logo'           => 1,
            'remove_favicon'        => 1,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('', \App\Models\Setting::getValue('site_logo'));
        $this->assertSame('', \App\Models\Setting::getValue('site_favicon'));
        $this->assertFileDoesNotExist(public_path($logoPath));
        $this->assertFileDoesNotExist(public_path($faviconPath));
    }

    public function test_super_admin_permissions_are_locked_and_cannot_be_modified(): void
    {
        $admin          = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $superAdminRole = \Spatie\Permission\Models\Role::where('name', 'Super Admin')->firstOrFail();
        $beforeCount    = $superAdminRole->permissions()->count();

        $this->actingAs($admin)->put("/admin/roles/{$superAdminRole->id}", [
            'permissions' => ['dashboard.view'],
        ])->assertRedirect()->assertSessionHas('error');

        $superAdminRole->refresh();
        $this->assertSame($beforeCount, $superAdminRole->permissions()->count());
        $this->assertTrue($superAdminRole->hasPermissionTo('roles.manage'));
    }

    public function test_staff_can_hold_multiple_roles_via_crud_and_csv_import(): void
    {
        $admin = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();

        // Create a custom Supervisor role
        $this->actingAs($admin)->post('/admin/roles', [
            'name'        => 'Supervisor',
            'permissions' => ['dashboard.view', 'attendance.view', 'students.view'],
        ])->assertRedirect();

        // Create a staff member with two roles: Instructor + Supervisor
        $this->actingAs($admin)->post('/admin/teachers', [
            'first_name' => 'Marc',
            'last_name'  => 'Bernard',
            'email'      => 'marc.multi@intranetsameparis.fr',
            'password'   => 'password',
            'roles'      => ['Instructor', 'Supervisor'],
            'emp_code'   => 'STF-200',
        ])->assertRedirect()->assertSessionHas('success');

        $staff = User::where('email', 'marc.multi@intranetsameparis.fr')->firstOrFail();
        $this->assertTrue($staff->hasRole('Instructor'));
        $this->assertTrue($staff->hasRole('Supervisor'));
        $this->assertTrue($staff->hasPermissionTo('marks.entry'));
        $this->assertTrue($staff->hasPermissionTo('students.view'));

        // Update roles to Supervisor + School Manager
        $this->actingAs($admin)->put("/admin/teachers/{$staff->id}", [
            'first_name' => 'Marc',
            'last_name'  => 'Bernard',
            'email'      => 'marc.multi@intranetsameparis.fr',
            'roles'      => ['Supervisor', 'School Manager'],
            'emp_code'   => 'STF-200',
        ])->assertRedirect()->assertSessionHas('success');

        $staff->refresh();
        $this->assertFalse($staff->hasRole('Instructor'));
        $this->assertTrue($staff->hasRole('Supervisor'));
        $this->assertTrue($staff->hasRole('School Manager'));

        // CSV import with pipe-separated multiple roles
        $csv = UploadedFile::fake()->createWithContent(
            'multi_staff.csv',
            "first_name,last_name,email,role,emp_code\nJulie,Simon,julie.simon@intranetsameparis.fr,Instructor | Supervisor,STF-201\n"
        );
        $this->actingAs($admin)->post('/admin/teachers/import', ['file' => $csv])
            ->assertRedirect()
            ->assertSessionHas('success');

        $imported = User::where('email', 'julie.simon@intranetsameparis.fr')->firstOrFail();
        $this->assertTrue($imported->hasRole('Instructor'));
        $this->assertTrue($imported->hasRole('Supervisor'));
    }

    public function test_admin_can_grant_and_clear_per_user_extra_capabilities(): void
    {
        $admin      = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $instructor = User::where('email', 'instructor@intranetsameparis.fr')->firstOrFail();

        // Another instructor without extra direct permissions stays blocked from Students Directory
        $secondInstructor = User::create([
            'name'       => 'Plain Instructor',
            'first_name' => 'Plain',
            'last_name'  => 'Instructor',
            'email'      => 'plain.inst@intranetsameparis.fr',
            'username'   => 'plain_inst',
            'password'   => \Illuminate\Support\Facades\Hash::make('password'),
        ]);
        $secondInstructor->assignRole('Instructor');

        // Instructor without roles.manage gets 403
        $this->actingAs($instructor)->put("/admin/users/{$secondInstructor->id}/permissions", [
            'permissions' => ['pages.manage'],
        ])->assertStatus(403);

        // Super Admin target is protected
        $this->actingAs($admin)->put("/admin/users/{$admin->id}/permissions", [
            'permissions' => ['pages.manage'],
        ])->assertRedirect()->assertSessionHas('error');

        // Grant only pages.manage & events.manage directly to the target instructor (marks.entry is already on Instructor role)
        $this->actingAs($admin)->put("/admin/users/{$instructor->id}/permissions", [
            'permissions' => ['pages.manage', 'events.manage', 'marks.entry'],
        ])->assertRedirect()->assertSessionHas('success');

        $instructor->refresh();
        $this->assertEqualsCanonicalizing(['events.manage', 'pages.manage'], $instructor->getDirectPermissions()->pluck('name')->all());

        // Target instructor can now access /admin/pages (200), while plain instructor still gets 403
        $this->actingAs($instructor)->get('/admin/pages')->assertStatus(200);
        $this->actingAs($secondInstructor)->get('/admin/pages')->assertStatus(403);

        // Clear extra capabilities; role permissions remain intact
        $this->actingAs($admin)->put("/admin/users/{$instructor->id}/permissions", [
            'permissions' => [],
        ])->assertRedirect()->assertSessionHas('success');

        $instructor->refresh();
        $this->assertCount(0, $instructor->getDirectPermissions());
        $this->assertTrue($instructor->hasPermissionTo('marks.entry'));
        $this->actingAs($instructor)->get('/admin/pages')->assertStatus(403);
    }

    public function test_exam_supports_exam_level_and_per_subject_dates_times_and_rooms(): void
    {
        $admin = User::where('email', 'admin@intranetsameparis.fr')->firstOrFail();
        $class = SchoolClass::firstOrFail();

        $sub1 = Subject::create(['name' => 'Corporate Finance', 'code' => 'FIN-501', 'max_mark' => 20, 'pass_mark' => 10]);
        $sub2 = Subject::create(['name' => 'Digital Law', 'code' => 'LAW-502', 'max_mark' => 20, 'pass_mark' => 10]);

        $this->actingAs($admin)->post('/admin/exams', [
            'name'              => 'Session Janvier',
            'class_id'          => $class->id,
            'start_date'        => '2027-01-10',
            'start_time'        => '09:00',
            'end_date'          => '2027-01-15',
            'end_time'          => '17:00',
            'subject_ids'       => [$sub1->id, $sub2->id],
            'subject_schedules' => [
                $sub1->id => [
                    'exam_date'  => '2027-01-10',
                    'start_time' => '09:00',
                    'end_time'   => '11:00',
                    'room'       => 'Salle A1',
                ],
                $sub2->id => [
                    'exam_date'  => '2027-01-12',
                    'start_time' => '14:00',
                    'end_time'   => '16:30',
                    'room'       => 'Amphi B',
                ],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $exam = Exam::where('name', 'Session Janvier')->firstOrFail();
        $this->assertSame('09:00:00', $exam->start_time);
        $this->assertSame('17:00:00', $exam->end_time);

        $this->assertDatabaseHas('exam_subject', [
            'exam_id'    => $exam->id,
            'subject_id' => $sub1->id,
            'exam_date'  => '2027-01-10',
            'start_time' => '09:00:00',
            'end_time'   => '11:00:00',
            'room'       => 'Salle A1',
        ]);
        $this->assertDatabaseHas('exam_subject', [
            'exam_id'    => $exam->id,
            'subject_id' => $sub2->id,
            'exam_date'  => '2027-01-12',
            'start_time' => '14:00:00',
            'end_time'   => '16:30:00',
            'room'       => 'Amphi B',
        ]);

        // Update schedule for sub1
        $this->actingAs($admin)->put("/admin/exams/{$exam->id}", [
            'name'              => 'Session Janvier',
            'class_id'          => $class->id,
            'start_date'        => '2027-01-10',
            'start_time'        => '08:30',
            'end_date'          => '2027-01-15',
            'end_time'          => '17:00',
            'subject_ids'       => [$sub1->id],
            'subject_schedules' => [
                $sub1->id => [
                    'exam_date'  => '2027-01-11',
                    'start_time' => '10:00',
                    'end_time'   => '12:00',
                    'room'       => 'Salle C3',
                ],
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('exam_subject', [
            'exam_id'    => $exam->id,
            'subject_id' => $sub1->id,
            'exam_date'  => '2027-01-11',
            'start_time' => '10:00:00',
            'end_time'   => '12:00:00',
            'room'       => 'Salle C3',
        ]);
        $this->assertDatabaseMissing('exam_subject', [
            'exam_id'    => $exam->id,
            'subject_id' => $sub2->id,
        ]);

        $this->actingAs($admin)->get('/admin/exams')->assertStatus(200)->assertSee('Salle C3');
        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200)->assertSee('Salle C3');
    }
}
