<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Event;
use App\Models\EventAudience;
use App\Models\Exam;
use App\Models\ExamCoefficient;
use App\Models\Mark;
use App\Models\ParentStudent;
use App\Models\PaymentBox;
use App\Models\SchoolClass;
use App\Models\SchoolNotification;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\Timetable;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'students.view', 'students.create', 'students.edit', 'students.delete',
            'teachers.view', 'teachers.create', 'teachers.edit', 'teachers.delete',
            'parents.view', 'parents.create', 'parents.edit', 'parents.delete',
            'classes.view', 'classes.manage',
            'subjects.view', 'subjects.manage',
            'exams.view', 'exams.manage', 'exams.coefficients',
            'marks.view', 'marks.entry', 'grades.view',
            'timetable.view', 'timetable.manage',
            'attendance.view', 'attendance.mark',
            'events.view', 'events.manage',
            'notifications.view', 'notifications.manage',
            'payments.portal', 'payments.view_all', 'payments.download',
            'payments.allow_reupload', 'payments.delete', 'payments.create_box',
            'roles.manage',
            'settings.manage',
            'pages.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions($permissions);

        $schoolManager = Role::firstOrCreate(['name' => 'School Manager', 'guard_name' => 'web']);
        $schoolManager->syncPermissions([
            'dashboard.view',
            'students.view', 'students.create', 'students.edit', 'students.delete',
            'teachers.view', 'teachers.create', 'teachers.edit', 'teachers.delete',
            'parents.view', 'parents.create', 'parents.edit', 'parents.delete',
            'classes.view', 'classes.manage',
            'subjects.view', 'subjects.manage',
            'exams.view', 'exams.manage', 'exams.coefficients',
            'marks.view', 'marks.entry', 'grades.view',
            'timetable.view', 'timetable.manage',
            'attendance.view', 'attendance.mark',
            'events.view', 'events.manage',
            'notifications.view', 'notifications.manage',
            'pages.manage',
            'payments.view_all', 'payments.download', 'payments.allow_reupload',
        ]);

        $supervisor = Role::firstOrCreate(['name' => 'Supervisor', 'guard_name' => 'web']);
        $supervisor->syncPermissions([
            'dashboard.view',
            'students.view', 'teachers.view', 'parents.view',
            'classes.view', 'subjects.view',
            'exams.view', 'marks.view', 'grades.view',
            'timetable.view', 'attendance.view', 'attendance.mark',
            'events.view', 'notifications.view',
        ]);

        // Instructors can view students, never edit/delete them, and manage marks/coefficients/attendance
        $instructor = Role::firstOrCreate(['name' => 'Instructor', 'guard_name' => 'web']);
        $instructor->syncPermissions([
            'dashboard.view',
            'students.view', 'classes.view', 'subjects.view',
            'exams.view', 'exams.coefficients', 'marks.view', 'marks.entry', 'grades.view',
            'timetable.view', 'attendance.view', 'attendance.mark',
            'events.view', 'notifications.view',
        ]);

        $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'web']);
        $studentRole->syncPermissions([
            'dashboard.view', 'classes.view', 'subjects.view',
            'exams.view', 'grades.view', 'timetable.view', 'attendance.view',
            'events.view', 'notifications.view', 'payments.portal',
        ]);

        $parentRole = Role::firstOrCreate(['name' => 'Parent', 'guard_name' => 'web']);
        $parentRole->syncPermissions([
            'dashboard.view', 'classes.view', 'subjects.view',
            'exams.view', 'grades.view', 'timetable.view', 'attendance.view',
            'events.view', 'notifications.view',
        ]);

        $password = Hash::make('password');

        $admin = User::firstOrCreate(['email' => 'admin@intranetsameparis.fr'], [
            'name' => 'Admin SAME-PARIS', 'username' => 'admin', 'first_name' => 'Admin', 'last_name' => 'SAME-PARIS',
            'password' => $password, 'is_active' => true,
        ]);
        $admin->assignRole($superAdmin);

        $manager = User::firstOrCreate(['email' => 'manager@intranetsameparis.fr'], [
            'name' => 'Sophie Laurent', 'username' => 'manager', 'first_name' => 'Sophie', 'last_name' => 'Laurent',
            'password' => $password, 'is_active' => true,
        ]);
        $manager->assignRole($schoolManager);

        $sup = User::firstOrCreate(['email' => 'supervisor@intranetsameparis.fr'], [
            'name' => 'Marc Bernard', 'username' => 'supervisor', 'first_name' => 'Marc', 'last_name' => 'Bernard',
            'password' => $password, 'is_active' => true,
        ]);
        $sup->assignRole($supervisor);

        $teacher = User::firstOrCreate(['email' => 'instructor@intranetsameparis.fr'], [
            'name' => 'Hamid Esmaeili', 'username' => 'instructor', 'first_name' => 'Hamid', 'last_name' => 'Esmaeili',
            'phone' => '+33 6 12 34 56 78', 'password' => $password, 'is_active' => true,
        ]);
        $teacher->assignRole($instructor);
        TeacherProfile::firstOrCreate(['user_id' => $teacher->id], [
            'emp_code' => 'EMP-01', 'qualification' => 'MBA Marketing', 'position' => 'Senior Lecturer', 'working_hours' => '09:00 - 17:00',
        ]);

        $student = User::firstOrCreate(['email' => 'student@intranetsameparis.fr'], [
            'name' => 'Cheyma Abass', 'username' => 'student', 'first_name' => 'Cheyma', 'last_name' => 'Abass',
            'phone' => '+33 6 63 90 77 62', 'password' => $password, 'is_active' => true,
        ]);
        $student->assignRole($studentRole);
        StudentProfile::firstOrCreate(['user_id' => $student->id], [
            'roll_no' => 'B0037', 'gender' => 'Female', 'city' => 'Paris', 'country' => 'France',
        ]);

        $parent = User::firstOrCreate(['email' => 'parent@intranetsameparis.fr'], [
            'name' => 'Lehbib Abass', 'username' => 'parent', 'first_name' => 'Lehbib', 'last_name' => 'Abass',
            'phone' => '+33 6 00 11 22 33', 'password' => $password, 'is_active' => true,
        ]);
        $parent->assignRole($parentRole);
        DB::table('parent_student')->updateOrInsert(
            ['parent_id' => $parent->id, 'student_id' => $student->id],
            ['relationship' => 'parent', 'created_at' => now(), 'updated_at' => now()]
        );

        // 10 default payment boxes for demo student
        for ($i = 1; $i <= 10; $i++) {
            PaymentBox::firstOrCreate(
                ['student_id' => $student->id, 'box_number' => $i],
                ['box_label' => 'Payment ' . $i, 'is_custom' => false, 'reupload_allowed' => false]
            );
        }

        // Academic data
        $class = SchoolClass::firstOrCreate(['code' => 'B2-MKT'], [
            'name' => 'Bachelor 2 Marketing', 'capacity' => 35, 'incharge_teacher_id' => $teacher->id, 'academic_year' => '2026-2027',
        ]);

        $sub1 = Subject::firstOrCreate(['code' => 'MKTMKTL20B01'], [
            'name' => "Entrepreneuriat digital : Web marchand et plateformes de monétisation",
            'book_name' => 'Digital Business Strategy',
            'max_mark' => 20, 'pass_mark' => 10,
        ]);
        $sub2 = Subject::firstOrCreate(['code' => 'ENT-101'], [
            'name' => "Esprit de l'Entreprise",
            'book_name' => "Culture d'Entreprise",
            'max_mark' => 20, 'pass_mark' => 10,
        ]);

        foreach ([$sub1, $sub2] as $sub) {
            DB::table('class_subject')->updateOrInsert(
                ['class_id' => $class->id, 'subject_id' => $sub->id],
                ['instructor_id' => $teacher->id, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        Enrollment::firstOrCreate(
            ['student_id' => $student->id, 'class_id' => $class->id, 'subject_id' => null],
            ['roll_no' => 'B0037', 'enrolled_at' => now()->toDateString(), 'status' => 'active']
        );

        $ex1 = Exam::firstOrCreate(['name' => 'Exam 1 (Partiel)', 'class_id' => $class->id], [
            'start_date' => now()->addDays(2)->toDateString(), 'end_date' => now()->addDays(2)->toDateString(), 'created_by' => $admin->id,
        ]);
        $ex2 = Exam::firstOrCreate(['name' => 'Exam 2 (Final)', 'class_id' => $class->id], [
            'start_date' => now()->addDays(10)->toDateString(), 'end_date' => now()->addDays(10)->toDateString(), 'created_by' => $admin->id,
        ]);

        foreach ([$ex1, $ex2] as $ex) {
            DB::table('exam_subject')->updateOrInsert(['exam_id' => $ex->id, 'subject_id' => $sub1->id]);
            DB::table('exam_subject')->updateOrInsert(['exam_id' => $ex->id, 'subject_id' => $sub2->id]);
        }

        ExamCoefficient::updateOrCreate(['class_id' => $class->id, 'subject_id' => $sub1->id, 'exam_id' => $ex1->id], ['weight' => 40.00]);
        ExamCoefficient::updateOrCreate(['class_id' => $class->id, 'subject_id' => $sub1->id, 'exam_id' => $ex2->id], ['weight' => 60.00]);

        Mark::updateOrCreate(['exam_id' => $ex1->id, 'class_id' => $class->id, 'subject_id' => $sub1->id, 'student_id' => $student->id], ['mark' => '15', 'remarks' => 'Très bien', 'entered_by' => $teacher->id]);
        Mark::updateOrCreate(['exam_id' => $ex2->id, 'class_id' => $class->id, 'subject_id' => $sub1->id, 'student_id' => $student->id], ['mark' => '12', 'remarks' => 'Bien', 'entered_by' => $teacher->id]);

        $wh1 = WorkingHour::firstOrCreate(['label' => 'Session 1', 'begin_time' => '09:00', 'end_time' => '10:30'], ['type' => 'teaching', 'sort_order' => 1]);
        $wh2 = WorkingHour::firstOrCreate(['label' => 'Session 2', 'begin_time' => '10:45', 'end_time' => '12:15'], ['type' => 'teaching', 'sort_order' => 2]);
        Timetable::firstOrCreate(['class_id' => $class->id, 'working_hour_id' => $wh1->id, 'day_of_week' => 1], ['subject_id' => $sub1->id, 'instructor_id' => $teacher->id]);
        Timetable::firstOrCreate(['class_id' => $class->id, 'working_hour_id' => $wh2->id, 'day_of_week' => 2], ['subject_id' => $sub2->id, 'instructor_id' => $teacher->id]);

        $event = Event::firstOrCreate(['title' => "Journée d'intégration SAME-PARIS"], [
            'description' => "Accueil des étudiants et présentation des programmes 2026-2027.",
            'start_at' => now()->addDays(3)->setTime(10, 0),
            'end_at' => now()->addDays(3)->setTime(16, 0),
            'color' => '#1b84ff',
            'is_public' => true,
            'created_by' => $admin->id,
        ]);
        EventAudience::firstOrCreate(['event_id' => $event->id, 'audience_type' => 'everyone']);

        SchoolNotification::firstOrCreate(['title' => 'Bienvenue sur Intranet SAME-PARIS'], [
            'message' => 'Veuillez déposer vos justificatifs de paiement dans le menu Payments.',
            'audience_type' => 'students',
            'created_by' => $admin->id,
        ]);

        $defaults = [
            'school_name' => 'Intranet SAME-PARIS',
            'school_slogan' => 'Excellence académique & accompagnement personnalisé',
            'academic_mode' => 'class_and_subject', // class_and_subject | class_only | subject_only | hybrid
            'attendance_mode' => 'both', // daily | per_subject | both
            'enable_public_website' => '1',
            'website_hero_title' => 'Bienvenue à SAME-PARIS',
            'website_hero_subtitle' => "École Supérieure de Management, Marketing Digital & Entrepreneuriat à Paris.",
            'website_about_text' => "SAME-PARIS accompagne ses étudiants avec des programmes professionnalisants, un suivi pédagogique individualisé et un intranet unifié pour les cours, examens, présences et paiements.",
            'website_contact_email' => 'contact@intranetsameparis.fr',
            'website_contact_phone' => '+33 1 42 00 00 00',
            'website_contact_address' => 'Paris, France',
        ];
        foreach ($defaults as $k => $v) {
            Setting::setValue($k, $v);
        }

        \App\Services\StarterPagesService::seedDefaults($admin->id);
    }
}
