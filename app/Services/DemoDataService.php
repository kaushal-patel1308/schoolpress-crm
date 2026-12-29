<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\EventAudience;
use App\Models\Exam;
use App\Models\ExamCoefficient;
use App\Models\Mark;
use App\Models\PaymentBox;
use App\Models\PaymentFile;
use App\Models\SchoolClass;
use App\Models\SchoolNotification;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\Timetable;
use App\Models\User;
use App\Models\WorkingHour;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DemoDataService
{
    public function loadDemoData(int $adminUserId): array
    {
        return DB::transaction(function () use ($adminUserId) {
            $passwordHash = Hash::make('password');

            // 1. Instructors & Staff
            $instructorsData = [
                ['email' => 'instructor@intranetsameparis.fr', 'first_name' => 'Hamid', 'last_name' => 'Esmaeili', 'username' => 'hamid_esmaeili', 'emp_code' => 'PROF-01', 'position' => 'Professeur Marketing Digital', 'qualification' => 'Doctorat Management', 'role' => 'Instructor'],
                ['email' => 'marie.dupont@intranetsameparis.fr', 'first_name' => 'Marie', 'last_name' => 'Dupont', 'username' => 'marie_dupont', 'emp_code' => 'PROF-02', 'position' => 'Professeur Finance', 'qualification' => 'Master Finance HEC', 'role' => 'Instructor'],
                ['email' => 'claire.laurent@intranetsameparis.fr', 'first_name' => 'Claire', 'last_name' => 'Laurent', 'username' => 'claire_laurent', 'emp_code' => 'PROF-03', 'position' => 'Professeur Droit & Gestion', 'qualification' => 'Master Droit des Affaires', 'role' => 'Instructor'],
                ['email' => 'supervisor@intranetsameparis.fr', 'first_name' => 'Marc', 'last_name' => 'Bernard', 'username' => 'marc_bernard', 'emp_code' => 'SUP-01', 'position' => 'Superviseur Pédagogique', 'qualification' => 'Directeur des Études', 'role' => 'Supervisor'],
            ];

            $instructors = [];
            foreach ($instructorsData as $row) {
                $user = User::firstOrCreate(
                    ['email' => $row['email']],
                    [
                        'name'       => $row['first_name'] . ' ' . $row['last_name'],
                        'first_name' => $row['first_name'],
                        'last_name'  => $row['last_name'],
                        'username'   => $row['username'],
                        'phone'      => '+33 6 12 34 56 78',
                        'password'   => $passwordHash,
                        'is_active'  => true,
                    ]
                );
                if (!$user->hasAnyRole(['Super Admin', 'School Manager', 'Supervisor', 'Instructor'])) {
                    $user->assignRole($row['role']);
                }
                TeacherProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'emp_code'      => $row['emp_code'],
                        'position'      => $row['position'],
                        'qualification' => $row['qualification'],
                        'working_hours' => '09:00 - 17:00',
                    ]
                );
                $instructors[$row['emp_code']] = $user;
            }

            // 2. Parents
            $parentsData = [
                ['email' => 'parent@intranetsameparis.fr', 'first_name' => 'Nadia', 'last_name' => 'Abass', 'username' => 'nadia_abass', 'phone' => '+33 6 45 78 12 10'],
                ['email' => 'sophie.martin@intranetsameparis.fr', 'first_name' => 'Sophie', 'last_name' => 'Martin', 'username' => 'sophie_martin', 'phone' => '+33 6 55 89 44 12'],
                ['email' => 'karim.benali@intranetsameparis.fr', 'first_name' => 'Karim', 'last_name' => 'Benali', 'username' => 'karim_benali', 'phone' => '+33 6 77 10 22 33'],
            ];

            $parents = [];
            foreach ($parentsData as $pRow) {
                $pUser = User::firstOrCreate(
                    ['email' => $pRow['email']],
                    [
                        'name'       => $pRow['first_name'] . ' ' . $pRow['last_name'],
                        'first_name' => $pRow['first_name'],
                        'last_name'  => $pRow['last_name'],
                        'username'   => $pRow['username'],
                        'phone'      => $pRow['phone'],
                        'password'   => $passwordHash,
                        'is_active'  => true,
                    ]
                );
                if (!$pUser->hasRole('Parent')) {
                    $pUser->assignRole('Parent');
                }
                $parents[$pRow['email']] = $pUser;
            }

            // 3. Classes
            $clsMarketing = SchoolClass::firstOrCreate(
                ['code' => 'B2-MKT'],
                [
                    'name'                => 'Bachelor 2 Marketing',
                    'capacity'            => 35,
                    'incharge_teacher_id' => $instructors['PROF-01']->id,
                    'academic_year'       => '2026-2027',
                    'is_active'           => true,
                ]
            );
            $clsFinance = SchoolClass::firstOrCreate(
                ['code' => 'M1-FIN'],
                [
                    'name'                => 'Master 1 Finance',
                    'capacity'            => 28,
                    'incharge_teacher_id' => $instructors['PROF-02']->id,
                    'academic_year'       => '2026-2027',
                    'is_active'           => true,
                ]
            );
            $clsCommerce = SchoolClass::firstOrCreate(
                ['code' => 'B1-COM'],
                [
                    'name'                => 'Bachelor 1 Commerce',
                    'capacity'            => 30,
                    'incharge_teacher_id' => $instructors['PROF-03']->id,
                    'academic_year'       => '2026-2027',
                    'is_active'           => true,
                ]
            );

            // 4. Subjects (UTF-8 French names & apostrophes) & Class Assignments
            $subjectsSpec = [
                ['code' => 'MKTMKTL20B01', 'name' => 'Entrepreneuriat digital : Web marchand et plateformes de monétisation', 'classes' => [$clsMarketing->id, $clsCommerce->id], 'instructor_id' => $instructors['PROF-01']->id],
                ['code' => 'ENT-101', 'name' => "Esprit de l'Entreprise", 'classes' => [$clsMarketing->id, $clsCommerce->id], 'instructor_id' => $instructors['PROF-01']->id],
                ['code' => 'FIN-101', 'name' => "Analyse Financière & Gestion d'Entreprise", 'classes' => [$clsFinance->id], 'instructor_id' => $instructors['PROF-02']->id],
                ['code' => 'MKT-202', 'name' => 'Marketing Digital & Réseaux Sociaux', 'classes' => [$clsMarketing->id], 'instructor_id' => $instructors['PROF-01']->id],
                ['code' => 'LAW-105', 'name' => 'Droit des Sociétés & Fiscalité', 'classes' => [$clsFinance->id, $clsCommerce->id], 'instructor_id' => $instructors['PROF-03']->id],
            ];

            $subjects = [];
            foreach ($subjectsSpec as $sSpec) {
                $subj = Subject::firstOrCreate(
                    ['code' => $sSpec['code']],
                    [
                        'name'      => $sSpec['name'],
                        'max_mark'  => 20,
                        'pass_mark' => 10,
                        'is_active' => true,
                    ]
                );
                foreach ($sSpec['classes'] as $cid) {
                    DB::table('class_subject')->updateOrInsert(
                        ['class_id' => $cid, 'subject_id' => $subj->id],
                        ['instructor_id' => $sSpec['instructor_id'], 'updated_at' => now(), 'created_at' => now()]
                    );
                }
                $subjects[$sSpec['code']] = $subj;
            }

            // 5. Students + Enrollments + 10 Payment Boxes + Parent Links
            $studentsSpec = [
                ['email' => 'student@intranetsameparis.fr', 'first_name' => 'Cheyma', 'last_name' => 'Abass', 'roll' => 'B0037', 'class' => $clsMarketing, 'parent' => 'parent@intranetsameparis.fr'],
                ['email' => 'amine.benali@intranetsameparis.fr', 'first_name' => 'Amine', 'last_name' => 'Benali', 'roll' => 'B0038', 'class' => $clsMarketing, 'parent' => 'karim.benali@intranetsameparis.fr'],
                ['email' => 'sofia.moreau@intranetsameparis.fr', 'first_name' => 'Sofia', 'last_name' => 'Moreau', 'roll' => 'B0039', 'class' => $clsMarketing, 'parent' => null],
                ['email' => 'lucas.martin@intranetsameparis.fr', 'first_name' => 'Lucas', 'last_name' => 'Martin', 'roll' => 'M001', 'class' => $clsFinance, 'parent' => 'sophie.martin@intranetsameparis.fr'],
                ['email' => 'ines.lefevre@intranetsameparis.fr', 'first_name' => 'Inès', 'last_name' => 'Lefèvre', 'roll' => 'M002', 'class' => $clsFinance, 'parent' => null],
                ['email' => 'youssef.haddad@intranetsameparis.fr', 'first_name' => 'Youssef', 'last_name' => 'Haddad', 'roll' => 'C101', 'class' => $clsCommerce, 'parent' => null],
                ['email' => 'camille.garnier@intranetsameparis.fr', 'first_name' => 'Camille', 'last_name' => 'Garnier', 'roll' => 'C102', 'class' => $clsCommerce, 'parent' => null],
                ['email' => 'hugo.petit@intranetsameparis.fr', 'first_name' => 'Hugo', 'last_name' => 'Petit', 'roll' => 'C103', 'class' => $clsCommerce, 'parent' => null],
            ];

            $students = [];
            foreach ($studentsSpec as $stSpec) {
                $st = User::firstOrCreate(
                    ['email' => $stSpec['email']],
                    [
                        'name'       => $stSpec['first_name'] . ' ' . $stSpec['last_name'],
                        'first_name' => $stSpec['first_name'],
                        'last_name'  => $stSpec['last_name'],
                        'username'   => strtolower(str_replace([' ', 'è', 'é'], ['_', 'e', 'e'], $stSpec['first_name'] . '_' . $stSpec['last_name'])),
                        'phone'      => '+33 6 99 00 11 22',
                        'password'   => $passwordHash,
                        'is_active'  => true,
                    ]
                );
                if (!$st->hasRole('Student')) {
                    $st->assignRole('Student');
                }
                StudentProfile::updateOrCreate(
                    ['user_id' => $st->id],
                    ['roll_no' => $stSpec['roll'], 'city' => 'Paris', 'country' => 'France']
                );
                Enrollment::firstOrCreate(
                    ['student_id' => $st->id, 'class_id' => $stSpec['class']->id, 'subject_id' => null],
                    ['roll_no' => $stSpec['roll'], 'enrolled_at' => now()->toDateString()]
                );
                if (!empty($stSpec['parent']) && isset($parents[$stSpec['parent']])) {
                    $parents[$stSpec['parent']]->children()->syncWithoutDetaching([$st->id => ['relationship' => 'parent']]);
                }
                for ($b = 1; $b <= 10; $b++) {
                    PaymentBox::firstOrCreate(
                        ['student_id' => $st->id, 'box_number' => $b],
                        ['box_label' => 'Payment ' . $b, 'is_custom' => false]
                    );
                }
                $students[$stSpec['roll']] = $st;
            }

            // 6. Exams, Coefficients (40% / 60%), and Marks
            $examSpecs = [
                [
                    'class'   => $clsMarketing,
                    'subject' => $subjects['MKTMKTL20B01'],
                    'e1'      => ['name' => 'Exam 1 (Partiel)', 'start' => now()->addDays(1)->toDateString(), 'end' => now()->addDays(1)->toDateString()],
                    'e2'      => ['name' => 'Exam 2 (Final)', 'start' => now()->addDays(8)->toDateString(), 'end' => now()->addDays(8)->toDateString()],
                    'marks'   => [
                        'B0037' => [15, 12, 'Très bien', 'Solide progression'],
                        'B0038' => [17, 16, 'Excellent travail', 'Très bonne analyse'],
                        'B0039' => [11, 14, 'Satisfaisant', 'Net progrès au final'],
                    ],
                ],
                [
                    'class'   => $clsFinance,
                    'subject' => $subjects['FIN-101'],
                    'e1'      => ['name' => 'Midterm Finance', 'start' => now()->toDateString(), 'end' => now()->toDateString()],
                    'e2'      => ['name' => 'Final Finance', 'start' => now()->addDays(5)->toDateString(), 'end' => now()->addDays(5)->toDateString()],
                    'marks'   => [
                        'M001' => [16, 14, 'Bon travail', 'Très bien'],
                        'M002' => [18, 17, 'Félicitations', 'Mention Très Bien'],
                    ],
                ],
                [
                    'class'   => $clsCommerce,
                    'subject' => $subjects['LAW-105'],
                    'e1'      => ['name' => 'Partiel Droit', 'start' => now()->addDays(2)->toDateString(), 'end' => now()->addDays(2)->toDateString()],
                    'e2'      => ['name' => 'Examen Final Droit', 'start' => now()->addDays(10)->toDateString(), 'end' => now()->addDays(10)->toDateString()],
                    'marks'   => [
                        'C101' => [13, 15, 'Correct', 'Bonne maîtrise'],
                        'C102' => [16, 16, 'Très bien', 'Régulier'],
                        'C103' => [9, 12, 'À consolider', 'Rattrapage réussi'],
                    ],
                ],
            ];

            foreach ($examSpecs as $exSpec) {
                $ex1 = Exam::firstOrCreate(
                    ['name' => $exSpec['e1']['name'], 'class_id' => $exSpec['class']->id],
                    ['start_date' => $exSpec['e1']['start'], 'end_date' => $exSpec['e1']['end'], 'created_by' => $adminUserId]
                );
                $ex2 = Exam::firstOrCreate(
                    ['name' => $exSpec['e2']['name'], 'class_id' => $exSpec['class']->id],
                    ['start_date' => $exSpec['e2']['start'], 'end_date' => $exSpec['e2']['end'], 'created_by' => $adminUserId]
                );
                $ex1->subjects()->syncWithoutDetaching([$exSpec['subject']->id]);
                $ex2->subjects()->syncWithoutDetaching([$exSpec['subject']->id]);

                ExamCoefficient::updateOrCreate(
                    ['class_id' => $exSpec['class']->id, 'subject_id' => $exSpec['subject']->id, 'exam_id' => $ex1->id],
                    ['weight' => 40]
                );
                ExamCoefficient::updateOrCreate(
                    ['class_id' => $exSpec['class']->id, 'subject_id' => $exSpec['subject']->id, 'exam_id' => $ex2->id],
                    ['weight' => 60]
                );

                foreach ($exSpec['marks'] as $roll => [$m1, $m2, $r1, $r2]) {
                    if (!isset($students[$roll])) {
                        continue;
                    }
                    $sid = $students[$roll]->id;
                    Mark::updateOrCreate(
                        ['exam_id' => $ex1->id, 'class_id' => $exSpec['class']->id, 'subject_id' => $exSpec['subject']->id, 'student_id' => $sid],
                        ['mark' => $m1, 'remarks' => $r1, 'entered_by' => $adminUserId]
                    );
                    Mark::updateOrCreate(
                        ['exam_id' => $ex2->id, 'class_id' => $exSpec['class']->id, 'subject_id' => $exSpec['subject']->id, 'student_id' => $sid],
                        ['mark' => $m2, 'remarks' => $r2, 'entered_by' => $adminUserId]
                    );
                }
            }

            // 7. Working Hours & Weekly Timetable
            $slotsData = [
                ['label' => 'Session 1', 'begin_time' => '09:00', 'end_time' => '10:30', 'type' => 'teaching', 'sort_order' => 1],
                ['label' => 'Session 2', 'begin_time' => '10:45', 'end_time' => '12:15', 'type' => 'teaching', 'sort_order' => 2],
                ['label' => 'Pause Déjeuner', 'begin_time' => '12:15', 'end_time' => '13:30', 'type' => 'break', 'sort_order' => 3],
                ['label' => 'Session 3', 'begin_time' => '13:30', 'end_time' => '15:30', 'type' => 'teaching', 'sort_order' => 4],
            ];
            $hours = [];
            foreach ($slotsData as $hData) {
                $hours[$hData['label']] = WorkingHour::firstOrCreate(['label' => $hData['label']], $hData);
            }

            $ttAssignments = [
                [$clsMarketing->id, $hours['Session 1']->id, 1, $subjects['MKTMKTL20B01']->id, $instructors['PROF-01']->id],
                [$clsMarketing->id, $hours['Session 2']->id, 2, $subjects['ENT-101']->id, $instructors['PROF-01']->id],
                [$clsMarketing->id, $hours['Session 3']->id, 3, $subjects['MKT-202']->id, $instructors['PROF-01']->id],
                [$clsMarketing->id, $hours['Session 1']->id, 4, $subjects['MKTMKTL20B01']->id, $instructors['PROF-01']->id],
                [$clsFinance->id,   $hours['Session 1']->id, 1, $subjects['FIN-101']->id, $instructors['PROF-02']->id],
                [$clsFinance->id,   $hours['Session 2']->id, 3, $subjects['LAW-105']->id, $instructors['PROF-03']->id],
                [$clsCommerce->id,  $hours['Session 1']->id, 2, $subjects['LAW-105']->id, $instructors['PROF-03']->id],
                [$clsCommerce->id,  $hours['Session 3']->id, 5, $subjects['ENT-101']->id, $instructors['PROF-01']->id],
            ];
            foreach ($ttAssignments as [$cid, $whId, $day, $subId, $instId]) {
                Timetable::updateOrCreate(
                    ['class_id' => $cid, 'working_hour_id' => $whId, 'day_of_week' => $day],
                    ['subject_id' => $subId, 'instructor_id' => $instId]
                );
            }

            // 8. Attendance (Daily & Subject + Timeframe across days)
            $today = now()->toDateString();
            $yesterday = now()->subDay()->toDateString();
            $attEntries = [
                ['user_id' => $students['B0037']->id, 'class_id' => $clsMarketing->id, 'subject_id' => $subjects['MKTMKTL20B01']->id, 'date' => $today, 'start_time' => '09:00:00', 'end_time' => '10:30:00', 'status' => 'present', 'reason' => null],
                ['user_id' => $students['B0038']->id, 'class_id' => $clsMarketing->id, 'subject_id' => $subjects['MKTMKTL20B01']->id, 'date' => $today, 'start_time' => '09:00:00', 'end_time' => '10:30:00', 'status' => 'late', 'reason' => "Retard RER B - perturbation signalée\nArrivé en salle à 09h18."],
                ['user_id' => $students['B0039']->id, 'class_id' => $clsMarketing->id, 'subject_id' => $subjects['MKTMKTL20B01']->id, 'date' => $today, 'start_time' => '09:00:00', 'end_time' => '10:30:00', 'status' => 'absent', 'reason' => "Certificat médical transmis à l'administration."],
                ['user_id' => $students['M001']->id,  'class_id' => $clsFinance->id,   'subject_id' => $subjects['FIN-101']->id,     'date' => $today, 'start_time' => '09:00:00', 'end_time' => '11:00:00', 'status' => 'late', 'reason' => "Retard transport - justificatif reçu\nArrivée à 09h15"],
                ['user_id' => $students['M002']->id,  'class_id' => $clsFinance->id,   'subject_id' => $subjects['FIN-101']->id,     'date' => $today, 'start_time' => '09:00:00', 'end_time' => '11:00:00', 'status' => 'present', 'reason' => null],
                ['user_id' => $students['B0037']->id, 'class_id' => $clsMarketing->id, 'subject_id' => null,                           'date' => $yesterday, 'start_time' => null, 'end_time' => null, 'status' => 'present', 'reason' => 'Appel journalier'],
                ['user_id' => $students['C101']->id,  'class_id' => $clsCommerce->id,  'subject_id' => $subjects['LAW-105']->id,     'date' => $yesterday, 'start_time' => '10:45:00', 'end_time' => '12:15:00', 'status' => 'present', 'reason' => null],
            ];
            foreach ($attEntries as $ae) {
                Attendance::updateOrCreate(
                    [
                        'attendable_type' => 'student',
                        'user_id'         => $ae['user_id'],
                        'class_id'        => $ae['class_id'],
                        'subject_id'      => $ae['subject_id'],
                        'date'            => $ae['date'],
                        'start_time'      => $ae['start_time'],
                    ],
                    [
                        'end_time'  => $ae['end_time'],
                        'status'    => $ae['status'],
                        'reason'    => $ae['reason'],
                        'marked_by' => $adminUserId,
                    ]
                );
            }

            // 9. Sample Real PDF Payment Receipts
            $this->seedSamplePaymentFile($students['B0037'], 1, 'Recu_Scolarite_Cheyma_P1.pdf', 'submitted', false);
            $this->seedSamplePaymentFile($students['B0037'], 2, 'Recu_Acompte_Cheyma_P2.pdf', 'draft', false);
            $this->seedSamplePaymentFile($students['M001'], 1, 'Attestation_Virement_Lucas_M1.pdf', 'submitted', true);
            $this->seedSamplePaymentFile($students['B0038'], 1, 'Paiement_1_Amine_Benali.pdf', 'submitted', false);

            // 10. Targeted Events for FullCalendar
            $eventsSpec = [
                ['title' => "Journée d'intégration SAME-PARIS", 'description' => 'Accueil des étudiants et présentation des programmes 2026-2027.', 'start' => now()->addDays(2)->setTime(10, 0), 'end' => now()->addDays(2)->setTime(13, 0), 'color' => '#1b84ff', 'is_public' => true, 'aud' => [['everyone', null, null]]],
                ['title' => 'Atelier CV & Carrière Finance', 'description' => 'Préparation aux entretiens en banque et audit.', 'start' => now()->addDays(4)->setTime(14, 0), 'end' => now()->addDays(4)->setTime(16, 30), 'color' => '#7239ea', 'is_public' => false, 'aud' => [['specific_classes', $clsFinance->id, null]]],
                ['title' => 'Conseil Pédagogique Professeurs', 'description' => 'Point trimestriel sur les coefficients et évaluations.', 'start' => now()->addDays(3)->setTime(17, 0), 'end' => now()->addDays(3)->setTime(18, 30), 'color' => '#f59e0b', 'is_public' => false, 'aud' => [['teachers', null, null]]],
                ['title' => 'Remise Justificatifs Paiement', 'description' => 'Dernier délai pour le dépôt du paiement 1 dans le menu Payments.', 'start' => now()->addDays(6)->setTime(9, 0), 'end' => now()->addDays(6)->setTime(17, 0), 'color' => '#10b981', 'is_public' => true, 'aud' => [['students', null, null]]],
            ];
            foreach ($eventsSpec as $evSpec) {
                $ev = Event::firstOrCreate(
                    ['title' => $evSpec['title']],
                    [
                        'description' => $evSpec['description'],
                        'start_at'    => $evSpec['start']->format('Y-m-d H:i:s'),
                        'end_at'      => $evSpec['end']->format('Y-m-d H:i:s'),
                        'color'       => $evSpec['color'],
                        'is_public'   => $evSpec['is_public'],
                        'created_by'  => $adminUserId,
                    ]
                );
                if ($ev->audiences()->count() === 0) {
                    foreach ($evSpec['aud'] as [$type, $tid, $trole]) {
                        EventAudience::create([
                            'event_id'      => $ev->id,
                            'audience_type' => $type,
                            'target_id'     => $tid,
                            'target_role'   => $trole,
                        ]);
                    }
                }
            }

            // 11. Announcements
            $announcementsSpec = [
                ['title' => 'Bienvenue sur Intranet SAME-PARIS', 'message' => 'Veuillez déposer vos justificatifs de paiement dans le menu Payments et consulter le calendrier.', 'audience_type' => 'everyone', 'class_id' => null],
                ['title' => 'Calendrier des Partiels Marketing', 'message' => 'Les notes pondérées (40% Partiel / 60% Final) sont consultables dans Final Weighted Grades.', 'audience_type' => 'class', 'class_id' => $clsMarketing->id],
                ['title' => 'Saisie des Absences par Matière', 'message' => 'Merci aux intervenants de renseigner les justificatifs dans Attendance -> Reason.', 'audience_type' => 'teachers', 'class_id' => null],
            ];
            foreach ($announcementsSpec as $ann) {
                SchoolNotification::firstOrCreate(
                    ['title' => $ann['title']],
                    [
                        'message'       => $ann['message'],
                        'audience_type' => $ann['audience_type'],
                        'class_id'      => $ann['class_id'],
                        'send_email'    => false,
                        'emailed_count' => 0,
                        'created_by'    => $adminUserId,
                    ]
                );
            }

            return [
                'students'      => User::role('Student')->count(),
                'instructors'   => User::role('Instructor')->count(),
                'classes'       => SchoolClass::count(),
                'subjects'      => Subject::count(),
                'exams'         => Exam::count(),
                'attendance'    => Attendance::count(),
                'payment_files' => PaymentFile::count(),
                'events'        => Event::count(),
                'notifications' => SchoolNotification::count(),
            ];
        });
    }

    public function resetToCleanState(int $currentAdminId): void
    {
        Schema::disableForeignKeyConstraints();
        try {
            Storage::disk('local')->deleteDirectory('wpsp-payments');

            PaymentFile::query()->delete();
            PaymentBox::query()->delete();
            Attendance::query()->delete();
            Timetable::query()->delete();
            WorkingHour::query()->delete();
            Mark::query()->delete();
            ExamCoefficient::query()->delete();
            DB::table('exam_subject')->delete();
            Exam::query()->delete();
            Enrollment::query()->delete();
            DB::table('class_subject')->delete();
            Subject::query()->delete();
            SchoolClass::query()->delete();
            EventAudience::query()->delete();
            Event::query()->delete();
            SchoolNotification::query()->delete();
            DB::table('parent_student')->delete();
            StudentProfile::query()->delete();
            TeacherProfile::query()->delete();

            // Keep Super Admin users (and always keep the active admin user)
            $usersToDelete = User::where('id', '!=', $currentAdminId)
                ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
                ->get();

            foreach ($usersToDelete as $u) {
                $u->delete();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function seedSamplePaymentFile(User $student, int $boxNum, string $fileName, string $status, bool $reuploadAllowed): void
    {
        $box = PaymentBox::firstOrCreate(
            ['student_id' => $student->id, 'box_number' => $boxNum],
            ['box_label' => 'Payment ' . $boxNum, 'is_custom' => false]
        );
        if ($box->reupload_allowed !== $reuploadAllowed) {
            $box->update(['reupload_allowed' => $reuploadAllowed]);
        }
        if ($box->file) {
            return;
        }

        $relPath = 'wpsp-payments/' . $student->id . '/' . $fileName;
        $pdfBody = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [] /Count 0 >> endobj\nxref\n0 3\n0000000000 65535 f \ntrailer << /Size 3 /Root 1 0 R >>\nstartxref\n95\n%%EOF\n";
        Storage::disk('local')->put($relPath, $pdfBody);

        PaymentFile::create([
            'box_id'        => $box->id,
            'student_id'    => $student->id,
            'file_name'     => $fileName,
            'stored_name'   => $fileName,
            'relative_path' => $relPath,
            'mime_type'     => 'application/pdf',
            'file_size'     => strlen($pdfBody),
            'status'        => $status,
            'uploaded_at'   => now()->subHours(2),
            'submitted_at'  => $status === 'submitted' ? now()->subHour() : null,
        ]);
    }
}
