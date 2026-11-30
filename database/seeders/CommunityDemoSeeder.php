<?php

namespace Database\Seeders;

use App\Core\Models\Announcement;
use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\Core\Models\School;
use App\Core\Models\User;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Attendance;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Course;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\Department;
use App\Modules\Academic\Models\Grade;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Schedule;
use App\Modules\Academic\Models\Semester;
use App\Modules\Academic\Models\Student;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Idempotent demo data seeder for PiySchool Community Edition (Single-School).
 *
 * Populates a complete, ready-to-explore school environment including:
 * - Default school profile (`SMA Nusantara Community`)
 * - Core RBAC permissions and 8 standard user roles
 * - Demo login accounts for every role (default password: `password`)
 * - Academic structure (year, semesters, grade levels, departments, curriculum, classes, subjects)
 * - Sample teacher, student, parent link, schedules, report card grades, and attendance
 * - Sample library books, administrative archive documents/mails, and welcome announcement
 */
class CommunityDemoSeeder extends Seeder
{
    /**
     * Execute the Community Edition demo database seeders safely and idempotently.
     *
     * @return void
     */
    public function run(): void
    {
        // 1. Default School (Single-School Self-Hosted Mode)
        $school = School::firstOrCreate(
            ['code' => 'SCH-COM-01'],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'SMA Nusantara Community',
                'subdomain' => 'nusantara',
                'government_header' => 'YAYASAN PENDIDIKAN NUSANTARA TERBUKA',
                'address' => 'Jl. Pendidikan Terbuka No. 10, Kec. Cendekia, Kota Nusantara',
                'postal_code' => '10110',
                'phone' => '021-555-0100',
                'email' => 'info@nusantara.sch.id',
                'headmaster_name' => 'Drs. Budi Santoso, M.Pd.',
                'headmaster_nip' => '197504122005011001',
                'status' => 'active',
            ]
        );

        // 2. Core Community Edition Permissions across Core, Academic, Library, and Archive modules
        $permissionSpecs = [
            ['name' => 'manage-users', 'module' => 'Core'],
            ['name' => 'manage-roles', 'module' => 'Core'],
            ['name' => 'view-reports', 'module' => 'Core'],
            ['name' => 'manage-academic', 'module' => 'Academic'],
            ['name' => 'manage-library', 'module' => 'Library'],
            ['name' => 'manage-arsip', 'module' => 'Arsip'],
        ];

        $permissions = [];
        foreach ($permissionSpecs as $spec) {
            $permissions[$spec['name']] = Permission::firstOrCreate(
                ['name' => $spec['name']],
                [
                    'uuid' => (string) Str::uuid(),
                    'module' => $spec['module'],
                    'guard_name' => 'web',
                ]
            );
        }

        // 3. Eight Standard Roles for PiySchool Community Edition and their assigned permissions
        $roleMatrix = [
            'Kepala Sekolah' => ['manage-users', 'manage-roles', 'view-reports', 'manage-academic', 'manage-library', 'manage-arsip'],
            'Admin' => ['manage-users', 'view-reports', 'manage-academic', 'manage-library', 'manage-arsip'],
            'Akademik' => ['manage-academic', 'view-reports'],
            'Teacher' => ['manage-academic'],
            'Student' => [],
            'Parent' => [],
            'Pustakawan' => ['manage-library'],
            'Petugas Arsip' => ['manage-arsip'],
        ];

        $roles = [];
        foreach ($roleMatrix as $roleName => $permNames) {
            $role = Role::firstOrCreate(
                ['name' => $roleName],
                [
                    'uuid' => (string) Str::uuid(),
                    'guard_name' => 'web',
                    'school_id' => null,
                ]
            );

            // Attach missing permissions without removing any custom permissions added later.
            $permIds = array_map(fn (string $p) => $permissions[$p]->id, $permNames);
            $role->permissions()->syncWithoutDetaching($permIds);
            $roles[$roleName] = $role;
        }

        // 4. Demo Accounts for Each Community Role (Default password: "password")
        $passwordHash = Hash::make('password');

        // Helper closure that bypasses the global school scope so seeding works cleanly from CLI.
        $upsertUser = function (string $email, string $name, string $roleName, ?string $phone = null) use ($school, $roles, $passwordHash): User {
            $user = User::withoutGlobalScope('school')->updateOrCreate(
                ['email' => $email],
                [
                    'uuid' => (string) Str::uuid(),
                    'school_id' => $school->id,
                    'name' => $name,
                    'phone' => $phone,
                    'password' => $passwordHash,
                    'status' => 'active',
                ]
            );

            // Ensure the demo user holds exactly its designated role.
            $user->roles()->sync([$roles[$roleName]->id]);

            return $user;
        };

        $kepsekUser = $upsertUser('kepsek@nusantara.sch.id', 'Drs. Budi Santoso, M.Pd.', 'Kepala Sekolah', '081200000001');
        $upsertUser('admin@nusantara.sch.id', 'Siti Aminah (Admin TU)', 'Admin', '081200000002');
        $upsertUser('akademik@nusantara.sch.id', 'Ahmad Fauzi (Kurikulum)', 'Akademik', '081200000003');
        $teacherUser = $upsertUser('guru@nusantara.sch.id', 'Rina Wijaya, S.Pd.', 'Teacher', '081200000004');
        $studentUser = $upsertUser('siswa@nusantara.sch.id', 'Dimas Pratama', 'Student', '081200000005');
        $parentUser = $upsertUser('wali@nusantara.sch.id', 'Hendra Pratama (Wali Murid)', 'Parent', '081200000006');
        $upsertUser('pustakawan@nusantara.sch.id', 'Dewi Lestari (Pustakawan)', 'Pustakawan', '081200000007');
        $arsipUser = $upsertUser('arsip@nusantara.sch.id', 'Rudi Hartono (Petugas Arsip)', 'Petugas Arsip', '081200000008');

        // 5. Core Academic Structure (Academic Year, Semesters, Grade Levels, Departments, 3 Classrooms, 4 Subjects)
        $academicYear = AcademicYear::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'name' => '2026/2027'],
            ['uuid' => (string) Str::uuid(), 'status' => 'active']
        );

        $semesterOdd = Semester::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $academicYear->id, 'name' => 'Odd'],
            ['status' => 'active', 'is_locked' => false]
        );

        Semester::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'academic_year_id' => $academicYear->id, 'name' => 'Even'],
            ['status' => 'inactive', 'is_locked' => false]
        );

        // Seed the full standard grade-level catalog from Early Childhood (PAUD) up to University/College.
        GradeLevel::ensureStandardLevelsForSchool($school->id);
        $gradeX = GradeLevel::withoutGlobalScope('school')->where('school_id', $school->id)->where('level', 'X')->first();
        $gradeXI = GradeLevel::withoutGlobalScope('school')->where('school_id', $school->id)->where('level', 'XI')->first();
        $gradeXII = GradeLevel::withoutGlobalScope('school')->where('school_id', $school->id)->where('level', 'XII')->first();

        // Create three standard academic majors/departments.
        $deptMipa = Department::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'MIPA'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Matematika & Ilmu Pengetahuan Alam']
        );
        Department::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'IPS'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Ilmu Pengetahuan Sosial']
        );
        Department::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'RPL'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Rekayasa Perangkat Lunak']
        );

        Curriculum::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'code' => 'KURMER-2026'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Kurikulum Merdeka 2026', 'status' => 'active']
        );

        // Demo Teacher Profile
        $teacher = Teacher::withoutGlobalScope('school')->firstOrCreate(
            ['user_id' => $teacherUser->id],
            [
                'uuid' => (string) Str::uuid(),
                'school_id' => $school->id,
                'nip' => '198806152015032001',
                'gender' => 'female',
                'phone' => '081200000004',
                'address' => 'Jl. Cendekia No. 12, Kota Nusantara',
                'status' => 'active',
            ]
        );

        // Three Default Classrooms / Study Groups (with the demo teacher as homeroom teacher for X MIPA 1)
        $classroomX = Classroom::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'X MIPA 1'],
            [
                'uuid' => (string) Str::uuid(),
                'department_id' => $deptMipa->id,
                'grade_level_id' => $gradeX->id,
                'homeroom_teacher_id' => $teacher->id,
            ]
        );
        Classroom::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'XI MIPA 1'],
            [
                'uuid' => (string) Str::uuid(),
                'department_id' => $deptMipa->id,
                'grade_level_id' => $gradeXI->id,
            ]
        );
        Classroom::withoutGlobalScope('school')->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'XII MIPA 1'],
            [
                'uuid' => (string) Str::uuid(),
                'department_id' => $deptMipa->id,
                'grade_level_id' => $gradeXII->id,
            ]
        );

        // Four Default Subjects along with sample weekly schedule slots and knowledge/skill scores
        $subjectSpecs = [
            ['code' => 'MTK', 'name' => 'Matematika', 'day' => 'Monday', 'start' => '07:30:00', 'end' => '09:00:00', 'k' => 88, 's' => 90],
            ['code' => 'BIN', 'name' => 'Bahasa Indonesia', 'day' => 'Tuesday', 'start' => '07:30:00', 'end' => '09:00:00', 'k' => 86, 's' => 88],
            ['code' => 'BING', 'name' => 'Bahasa Inggris', 'day' => 'Wednesday', 'start' => '09:30:00', 'end' => '11:00:00', 'k' => 91, 's' => 89],
            ['code' => 'INF', 'name' => 'Informatika', 'day' => 'Thursday', 'start' => '10:00:00', 'end' => '11:30:00', 'k' => 94, 's' => 95],
        ];

        $subjects = [];
        foreach ($subjectSpecs as $sp) {
            $subjects[$sp['code']] = Subject::withoutGlobalScope('school')->firstOrCreate(
                ['school_id' => $school->id, 'code' => $sp['code']],
                ['uuid' => (string) Str::uuid(), 'name' => $sp['name']]
            );
        }

        // Demo Student Profile (linked to the demo Parent account and enrolled in X MIPA 1)
        $student = Student::withoutGlobalScope('school')->firstOrCreate(
            ['user_id' => $studentUser->id],
            [
                'uuid' => (string) Str::uuid(),
                'school_id' => $school->id,
                'parent_user_id' => $parentUser->id,
                'classroom_id' => $classroomX->id,
                'nis' => '20260001',
                'nisn' => '0098765432',
                'gender' => 'male',
                'birth_place' => 'Bandung',
                'birth_date' => '2010-05-14',
                'status' => 'active',
                'promotion_status' => 'Belum Ditentukan',
            ]
        );

        // Teaching Assignments (Courses), Weekly Schedules, and Sample E-Report Card Grades
        foreach ($subjectSpecs as $sp) {
            $subj = $subjects[$sp['code']];

            Course::withoutGlobalScope('school')->firstOrCreate(
                [
                    'school_id' => $school->id,
                    'subject_id' => $subj->id,
                    'classroom_id' => $classroomX->id,
                    'teacher_id' => $teacher->id,
                ],
                ['uuid' => (string) Str::uuid()]
            );

            Schedule::withoutGlobalScope('school')->firstOrCreate(
                [
                    'school_id' => $school->id,
                    'academic_year_id' => $academicYear->id,
                    'semester_id' => $semesterOdd->id,
                    'classroom_id' => $classroomX->id,
                    'subject_id' => $subj->id,
                    'teacher_id' => $teacher->id,
                    'day' => $sp['day'],
                ],
                [
                    'start_time' => $sp['start'],
                    'end_time' => $sp['end'],
                ]
            );

            // Calculate average final score and derive letter predicate (A >= 90, B >= 80, otherwise C).
            $finalScore = round(($sp['k'] + $sp['s']) / 2, 2);
            $predicate = $finalScore >= 90 ? 'A' : ($finalScore >= 80 ? 'B' : 'C');

            Grade::withoutGlobalScope('school')->firstOrCreate(
                [
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'subject_id' => $subj->id,
                    'academic_year_id' => $academicYear->id,
                    'semester_id' => $semesterOdd->id,
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'score_knowledge' => $sp['k'],
                    'score_skill' => $sp['s'],
                    'final_score' => $finalScore,
                    'predicate' => $predicate,
                    'notes' => "Menunjukkan penguasaan yang baik pada kompetensi dasar {$sp['name']}.",
                ]
            );
        }

        // Sample Student Attendance Record for Today
        if (Schema::hasTable('attendances')) {
            Attendance::withoutGlobalScope('school')->firstOrCreate(
                [
                    'school_id' => $school->id,
                    'attendable_type' => Student::class,
                    'attendable_id' => $student->id,
                    'date' => now()->toDateString(),
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'status' => 'present',
                    'notes' => 'Hadir tepat waktu',
                    'created_by' => $teacherUser->id,
                ]
            );
        }

        // 6. Sample Library Data (Categories and Books)
        if (Schema::hasTable('library_categories') && Schema::hasTable('library_books')) {
            $catPelajaranId = DB::table('library_categories')
                ->where('school_id', $school->id)
                ->where('name', 'Buku Pelajaran')
                ->value('id');

            if (!$catPelajaranId) {
                $catPelajaranId = DB::table('library_categories')->insertGetId([
                    'uuid' => (string) Str::uuid(),
                    'school_id' => $school->id,
                    'name' => 'Buku Pelajaran',
                    'description' => 'Buku teks dan modul Kurikulum Merdeka.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $sampleBooks = [
                ['title' => 'Matematika SMA Kelas X Kurikulum Merdeka', 'author' => 'Tim Kemendikbudristek', 'isbn' => '978-602-244-526-5', 'rack' => 'A-01', 'copies' => 15],
                ['title' => 'Dasar-Dasar Rekayasa Perangkat Lunak & Web', 'author' => 'Komunitas RPL Nusantara', 'isbn' => '978-602-244-880-8', 'rack' => 'B-02', 'copies' => 10],
            ];

            foreach ($sampleBooks as $book) {
                $exists = DB::table('library_books')
                    ->where('school_id', $school->id)
                    ->where('title', $book['title'])
                    ->exists();

                if (!$exists) {
                    DB::table('library_books')->insert([
                        'uuid' => (string) Str::uuid(),
                        'school_id' => $school->id,
                        'category_id' => $catPelajaranId,
                        'title' => $book['title'],
                        'author' => $book['author'],
                        'publisher' => 'Pustaka Nusantara',
                        'publish_year' => 2025,
                        'isbn' => $book['isbn'],
                        'barcode' => 'LIB-' . strtoupper(Str::random(6)),
                        'total_copies' => $book['copies'],
                        'available_copies' => $book['copies'],
                        'location_rack' => $book['rack'],
                        'status' => 'available',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // 7. Sample Archive & School Administration Mail Data
        if (Schema::hasTable('archive_categories') && Schema::hasTable('incoming_mails')) {
            $arsipCatId = DB::table('archive_categories')
                ->where('school_id', $school->id)
                ->where('name', 'Surat Keputusan & Edaran')
                ->value('id');

            if (!$arsipCatId) {
                $arsipCatId = DB::table('archive_categories')->insertGetId([
                    'uuid' => (string) Str::uuid(),
                    'school_id' => $school->id,
                    'name' => 'Surat Keputusan & Edaran',
                    'description' => 'Arsip SK Kepala Sekolah dan edaran dinas.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (!DB::table('incoming_mails')->where('school_id', $school->id)->where('mail_number', '001/DINAS/2026')->exists()) {
                DB::table('incoming_mails')->insert([
                    'uuid' => (string) Str::uuid(),
                    'school_id' => $school->id,
                    'mail_number' => '001/DINAS/2026',
                    'sender' => 'Dinas Pendidikan Provinsi',
                    'subject' => 'Kalender Pendidikan Tahun Ajaran 2026/2027',
                    'mail_date' => now()->subDays(5)->toDateString(),
                    'received_date' => now()->subDays(3)->toDateString(),
                    'description' => 'Pedoman pelaksanaan semester ganjil dan pembagian rapor.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (Schema::hasTable('outgoing_mails') && !DB::table('outgoing_mails')->where('school_id', $school->id)->where('mail_number', '001/SMAN-COM/2026')->exists()) {
                DB::table('outgoing_mails')->insert([
                    'uuid' => (string) Str::uuid(),
                    'school_id' => $school->id,
                    'mail_number' => '001/SMAN-COM/2026',
                    'recipient' => 'Seluruh Orang Tua / Wali Murid',
                    'subject' => 'Undangan Sosialisasi Portal Akademik & E-Rapor Digital',
                    'mail_date' => now()->subDays(1)->toDateString(),
                    'description' => 'Informasi login portal wali murid untuk melihat perkembangan dan E-Rapor siswa.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (Schema::hasTable('archive_documents') && !DB::table('archive_documents')->where('school_id', $school->id)->where('title', 'SK Pembagian Tugas Mengajar TA 2026/2027')->exists()) {
                DB::table('archive_documents')->insert([
                    'uuid' => (string) Str::uuid(),
                    'school_id' => $school->id,
                    'category_id' => $arsipCatId,
                    'title' => 'SK Pembagian Tugas Mengajar TA 2026/2027',
                    'document_date' => now()->toDateString(),
                    'file_path' => 'archives/sample-sk-2026.pdf',
                    'description' => 'Dokumen contoh arsip digital tata usaha sekolah.',
                    'tags' => 'sk,kurikulum,2026',
                    'uploaded_by' => $arsipUser->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 8. Internal Welcome Announcement visible across the school portal
        if (Schema::hasTable('announcements')) {
            Announcement::firstOrCreate(
                [
                    'school_id' => $school->id,
                    'title' => 'Selamat Datang di PiySchool Community Edition v1.0',
                ],
                [
                    'content' => 'Portal akademik, presensi token 6 karakter, e-Rapor PDF, perpustakaan, dan arsip surat TU SMA Nusantara Community telah aktif dan siap digunakan oleh seluruh warga sekolah.',
                    'target_audience' => 'all',
                    'is_active' => true,
                    'created_by' => $kepsekUser->id,
                ]
            );
        }
    }
}
