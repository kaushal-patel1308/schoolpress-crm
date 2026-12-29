<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\PaymentBox;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use Spatie\Permission\Models\Role;

class BulkImportService
{
    /**
     * Parse CSV / XLSX / XLS / ODS into an array of associative rows (normalized lowercase_underscore keys).
     */
    public function parseSpreadsheet(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $ext  = strtolower($file->getClientOriginalExtension());

        if (in_array($ext, ['csv', 'txt'], true)) {
            $raw = file_get_contents($path) ?: '';
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
            if (!mb_check_encoding($raw, 'UTF-8')) {
                $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
            }
            $tmp = tempnam(sys_get_temp_dir(), 'wpsp_csv_');
            file_put_contents($tmp, $raw);

            $firstLine = strtok($raw, "\r\n") ?: '';
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

            $reader = new Csv();
            $reader->setDelimiter($delimiter);
            $reader->setInputEncoding('UTF-8');
            $spreadsheet = $reader->load($tmp);
            @unlink($tmp);
        } else {
            $spreadsheet = IOFactory::load($path);
        }

        $rawRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        if (count($rawRows) < 2) {
            return [];
        }

        $headers = array_map(function ($h) {
            $norm = Str::ascii(trim((string) $h));
            $norm = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $norm));
            return trim($norm, '_');
        }, $rawRows[0]);

        $records = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $nonEmpty = array_filter($row, fn ($v) => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }
            $assoc = ['_line' => $i + 1];
            foreach ($headers as $colIdx => $key) {
                if ($key !== '') {
                    $assoc[$key] = isset($row[$colIdx]) ? trim((string) $row[$colIdx]) : '';
                }
            }
            $records[] = $assoc;
        }

        return $records;
    }

    public function importStudents(UploadedFile $file): array
    {
        $rows     = $this->parseSpreadsheet($file);
        $created  = 0;
        $updated  = 0;
        $errors   = [];
        $classes  = SchoolClass::all();

        foreach ($rows as $row) {
            $line = $row['_line'];
            $firstName = $row['first_name'] ?? $row['prenom'] ?? '';
            $lastName  = $row['last_name'] ?? $row['nom'] ?? '';
            $email     = strtolower($row['email'] ?? '');

            if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Row {$line}: First Name, Last Name, and valid Email are required.";
                continue;
            }

            DB::transaction(function () use ($row, $firstName, $lastName, $email, $classes, &$created, &$updated) {
                $existing = User::where('email', $email)->first();
                $passRaw  = $row['password'] ?? '';

                if ($existing) {
                    $existing->update([
                        'name'       => trim($firstName . ' ' . $lastName),
                        'first_name' => $firstName,
                        'last_name'  => $lastName,
                        'phone'      => ($row['phone'] ?? '') !== '' ? $row['phone'] : $existing->phone,
                    ]);
                    $user = $existing;
                    $updated++;
                } else {
                    $user = User::create([
                        'name'       => trim($firstName . ' ' . $lastName),
                        'first_name' => $firstName,
                        'last_name'  => $lastName,
                        'email'      => $email,
                        'username'   => strstr($email, '@', true) . '_' . rand(10, 99),
                        'phone'      => $row['phone'] ?? null,
                        'password'   => Hash::make($passRaw !== '' ? $passRaw : 'password'),
                        'is_active'  => true,
                    ]);
                    $created++;
                }

                if (!$user->hasRole('Student')) {
                    $user->assignRole('Student');
                }

                $rollNo = $row['roll_no'] ?? $row['roll'] ?? null;
                StudentProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'roll_no' => $rollNo ?: null,
                        'gender'  => ($row['gender'] ?? '') ?: null,
                        'city'    => ($row['city'] ?? '') ?: null,
                        'country' => ($row['country'] ?? '') ?: null,
                    ]
                );

                $classRef = $row['class'] ?? $row['class_code'] ?? $row['class_name'] ?? '';
                if ($classRef !== '') {
                    foreach (preg_split('/[|,]+/', $classRef) as $token) {
                        $token = trim($token);
                        if ($token === '') {
                            continue;
                        }
                        $cls = $classes->first(fn ($c) => strcasecmp((string) $c->code, $token) === 0 || strcasecmp($c->name, $token) === 0);
                        if ($cls) {
                            Enrollment::firstOrCreate(
                                ['student_id' => $user->id, 'class_id' => $cls->id, 'subject_id' => null],
                                ['roll_no' => $rollNo, 'enrolled_at' => now()->toDateString()]
                            );
                        }
                    }
                }

                for ($b = 1; $b <= 10; $b++) {
                    PaymentBox::firstOrCreate(
                        ['student_id' => $user->id, 'box_number' => $b],
                        ['box_label' => 'Payment ' . $b, 'is_custom' => false]
                    );
                }
            });
        }

        return compact('created', 'updated', 'errors');
    }

    public function importTeachers(UploadedFile $file): array
    {
        $rows       = $this->parseSpreadsheet($file);
        $created    = 0;
        $updated    = 0;
        $errors     = [];
        $validRoles = Role::whereNotIn('name', ['Student', 'Parent'])->pluck('name')->all();

        foreach ($rows as $row) {
            $line      = $row['_line'];
            $firstName = $row['first_name'] ?? $row['prenom'] ?? '';
            $lastName  = $row['last_name'] ?? $row['nom'] ?? '';
            $email     = strtolower($row['email'] ?? '');

            if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Row {$line}: First Name, Last Name, and valid Email are required.";
                continue;
            }

            $rawRoles = $row['roles'] ?? $row['role'] ?? 'Instructor';
            $roleNames = [];
            foreach (preg_split('/[|,]+/', $rawRoles) as $token) {
                $token = trim($token);
                if ($token === '') {
                    continue;
                }
                $matched = collect($validRoles)->first(fn ($r) => strcasecmp($r, $token) === 0);
                if ($matched && !in_array($matched, $roleNames, true)) {
                    $roleNames[] = $matched;
                }
            }
            if (empty($roleNames)) {
                $roleNames = ['Instructor'];
            }

            DB::transaction(function () use ($row, $firstName, $lastName, $email, $roleNames, &$created, &$updated) {
                $existing = User::where('email', $email)->first();
                $passRaw  = $row['password'] ?? '';

                if ($existing) {
                    $existing->update([
                        'name'       => trim($firstName . ' ' . $lastName),
                        'first_name' => $firstName,
                        'last_name'  => $lastName,
                        'phone'      => ($row['phone'] ?? '') !== '' ? $row['phone'] : $existing->phone,
                    ]);
                    $user = $existing;
                    $updated++;
                } else {
                    $user = User::create([
                        'name'       => trim($firstName . ' ' . $lastName),
                        'first_name' => $firstName,
                        'last_name'  => $lastName,
                        'email'      => $email,
                        'username'   => strstr($email, '@', true) . '_' . rand(10, 99),
                        'phone'      => $row['phone'] ?? null,
                        'password'   => Hash::make($passRaw !== '' ? $passRaw : 'password'),
                        'is_active'  => true,
                    ]);
                    $created++;
                }

                $user->syncRoles($roleNames);

                TeacherProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'emp_code'      => ($row['emp_code'] ?? $row['code'] ?? '') ?: null,
                        'position'      => ($row['position'] ?? '') ?: null,
                        'qualification' => ($row['qualification'] ?? '') ?: null,
                    ]
                );
            });
        }

        return compact('created', 'updated', 'errors');
    }

    public function importClasses(UploadedFile $file): array
    {
        $rows    = $this->parseSpreadsheet($file);
        $created = 0;
        $updated = 0;
        $errors  = [];

        foreach ($rows as $row) {
            $line = $row['_line'];
            $name = $row['class_name'] ?? $row['name'] ?? '';
            $code = $row['code'] ?? $row['class_code'] ?? '';

            if ($name === '') {
                $errors[] = "Row {$line}: Class Name is required.";
                continue;
            }

            $inchargeId = null;
            $inchargeEmail = strtolower($row['incharge_email'] ?? $row['instructor_email'] ?? '');
            if ($inchargeEmail !== '') {
                $inchargeId = User::where('email', $inchargeEmail)->value('id');
            }

            $cls = $code !== ''
                ? SchoolClass::where('code', $code)->first()
                : SchoolClass::where('name', $name)->first();

            $payload = [
                'name'                => $name,
                'code'                => $code !== '' ? $code : null,
                'capacity'            => is_numeric($row['capacity'] ?? '') ? (int) $row['capacity'] : 30,
                'academic_year'       => ($row['academic_year'] ?? '') !== '' ? $row['academic_year'] : '2026-2027',
                'incharge_teacher_id' => $inchargeId,
                'is_active'           => true,
            ];

            if ($cls) {
                $cls->update($payload);
                $updated++;
            } else {
                SchoolClass::create($payload);
                $created++;
            }
        }

        return compact('created', 'updated', 'errors');
    }

    public function importSubjects(UploadedFile $file): array
    {
        $rows    = $this->parseSpreadsheet($file);
        $created = 0;
        $updated = 0;
        $errors  = [];
        $classes = SchoolClass::all();

        foreach ($rows as $row) {
            $line = $row['_line'];
            $name = $row['subject_name'] ?? $row['name'] ?? '';
            $code = $row['code'] ?? $row['subject_code'] ?? '';

            if ($name === '') {
                $errors[] = "Row {$line}: Subject Name is required.";
                continue;
            }

            $instructorId = null;
            $instEmail    = strtolower($row['instructor_email'] ?? '');
            if ($instEmail !== '') {
                $instructorId = User::where('email', $instEmail)->value('id');
            }

            $subj = $code !== ''
                ? Subject::where('code', $code)->first()
                : Subject::where('name', $name)->first();

            $payload = [
                'name'      => mb_substr($name, 0, 255),
                'code'      => $code !== '' ? mb_substr($code, 0, 50) : null,
                'max_mark'  => is_numeric($row['max_mark'] ?? '') ? (float) $row['max_mark'] : 20,
                'pass_mark' => is_numeric($row['pass_mark'] ?? '') ? (float) $row['pass_mark'] : 10,
                'is_active' => true,
            ];

            if ($subj) {
                $subj->update($payload);
                $updated++;
            } else {
                $subj = Subject::create($payload);
                $created++;
            }

            $classRef = $row['classes'] ?? $row['class'] ?? $row['class_codes'] ?? '';
            if ($classRef !== '') {
                foreach (preg_split('/[|,]+/', $classRef) as $token) {
                    $token = trim($token);
                    if ($token === '') {
                        continue;
                    }
                    $cls = $classes->first(fn ($c) => strcasecmp((string) $c->code, $token) === 0 || strcasecmp($c->name, $token) === 0);
                    if ($cls) {
                        DB::table('class_subject')->updateOrInsert(
                            ['class_id' => $cls->id, 'subject_id' => $subj->id],
                            ['instructor_id' => $instructorId, 'updated_at' => now(), 'created_at' => now()]
                        );
                    }
                }
            }
        }

        return compact('created', 'updated', 'errors');
    }

    public function sampleRows(string $type): array
    {
        return match ($type) {
            'students' => [
                ['first_name', 'last_name', 'email', 'phone', 'roll_no', 'class', 'password', 'gender', 'city', 'country'],
                ['Emma', 'Rousseau', 'emma.rousseau@intranetsameparis.fr', '+33 6 12 00 00 01', 'B0101', 'B2-MKT', 'password', 'Female', 'Paris', 'France'],
                ['Thomas', 'Leroy', 'thomas.leroy@intranetsameparis.fr', '+33 6 12 00 00 02', 'M0102', 'M1-FIN', 'password', 'Male', 'Lyon', 'France'],
            ],
            'teachers' => [
                ['first_name', 'last_name', 'email', 'phone', 'emp_code', 'role', 'position', 'qualification', 'password'],
                ['Julie', 'Mercier', 'julie.mercier@intranetsameparis.fr', '+33 6 22 00 00 01', 'PROF-10', 'Instructor', 'Maître de Conférences', 'Doctorat', 'password'],
                ['Antoine', 'Girard', 'antoine.girard@intranetsameparis.fr', '+33 6 22 00 00 02', 'SUP-02', 'Supervisor', 'Coordinateur Pédagogique', 'Master', 'password'],
            ],
            'classes' => [
                ['code', 'class_name', 'capacity', 'academic_year', 'incharge_email'],
                ['B3-DIG', 'Bachelor 3 Digital Business', '30', '2026-2027', 'instructor@intranetsameparis.fr'],
                ['M2-MKT', 'Master 2 Strategic Marketing', '25', '2026-2027', 'marie.dupont@intranetsameparis.fr'],
            ],
            'subjects' => [
                ['code', 'subject_name', 'max_mark', 'pass_mark', 'classes', 'instructor_email'],
                ['IA-301', "Intelligence Artificielle & Stratégie d'Entreprise", '20', '10', 'B2-MKT | M1-FIN', 'instructor@intranetsameparis.fr'],
                ['E-COM', 'E-Commerce & Plateformes SaaS', '20', '10', 'B2-MKT', 'marie.dupont@intranetsameparis.fr'],
            ],
            default => [],
        };
    }
}
