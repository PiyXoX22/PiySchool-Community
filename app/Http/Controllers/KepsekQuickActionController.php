<?php

namespace App\Http\Controllers;

use App\Core\Models\Announcement;
use App\Core\Models\Role;
use App\Core\Models\School;
use App\Core\Models\User;
use App\Core\Security\AccessControlService;
use App\Core\Security\SecurityAuditService;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Department;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Handles leadership 1-click quick actions for Principals (Kepala Sekolah) and School Admins.
 *
 * Provides streamlined workflows directly from the leadership dashboard:
 * - Initial academic year, semester, department, and classroom setup by school level
 * - Creating, toggling, and deleting internal school announcements (with WhatsApp share cards)
 * - Resetting staff passwords and creating operational staff accounts
 * - Locking or unlocking academic semesters for grade finalization
 * - Generating printable monthly executive reports
 */
class KepsekQuickActionController extends Controller
{
    /**
     * Inject access control and security audit services.
     *
     * @param  \App\Core\Security\AccessControlService  $ac     Role/permission verification service.
     * @param  \App\Core\Security\SecurityAuditService  $audit  Sensitive mutation audit logger.
     */
    public function __construct(
        protected AccessControlService $ac,
        protected SecurityAuditService $audit
    ) {}

    /**
     * Verify that the current user is authenticated and holds leadership access
     * (`Kepala Sekolah` or `Admin`) within a valid school context.
     *
     * @param  \Illuminate\Http\Request  $request  Current HTTP request.
     * @return array{0: \App\Core\Models\User, 1: \App\Core\Models\School, 2: string}
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException  When unauthenticated or unauthorized (401/403).
     */
    protected function authorizeLeadership(Request $request): array
    {
        // Resolve the authenticated user from the request, web guard, or session fallback.
        $user = $request->user() ?? auth('web')->user();
        if (!$user && session('user_id')) {
            $user = User::withoutGlobalScope('school')->with('roles')->find((int) session('user_id'));
        }
        abort_if(!$user, 401, 'Sesi tidak valid.');

        // Check whether the user holds the Principal or School Admin role.
        $role = session('role') ?? $user->roles->first()?->name;
        $allowed = ['Kepala Sekolah', 'Admin'];
        $hasAccess = in_array($role, $allowed, true)
            || $user->roles()->whereIn('name', $allowed)->exists();

        abort_if(!$hasAccess, 403, 'Akses ditolak. Fitur ini khusus untuk Kepala Sekolah atau Admin sekolah.');

        // Ensure a valid school context is present and load the School model.
        $schoolId = session('school_id') ?? $user->school_id;
        abort_if(!$schoolId, 403, 'Konteks sekolah tidak ditemukan.');

        $school = School::findOrFail((int) $schoolId);

        return [$user, $school, (string) $role];
    }

    /**
     * One-click setup for the Academic Year, Odd/Even Semesters, Departments,
     * Grade Levels, and standard Classrooms tailored to the selected school level.
     *
     * @param  \Illuminate\Http\Request  $request  Request containing `school_level` and `academic_year_name`.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function quickSetupAcademic(Request $request)
    {
        // Ensure only Principal or Admin can run academic setup.
        [$actor, $school] = $this->authorizeLeadership($request);

        // Validate school level (PAUD through University) and academic year label.
        $validated = $request->validate([
            'school_level' => 'required|in:paud,sd,smp,sma,smk,kuliah',
            'academic_year_name' => 'required|string|max:40',
        ]);

        $yearName = trim($validated['academic_year_name']);
        $level = $validated['school_level'];

        // Run all academic seeding inside a database transaction so partial state never persists.
        $summary = DB::transaction(function () use ($school, $yearName, $level) {
            // Deactivate any previous academic years before activating the chosen one.
            AcademicYear::withoutGlobalScope('school')
                ->where('school_id', $school->id)
                ->where('name', '!=', $yearName)
                ->update(['status' => 'inactive']);

            $year = AcademicYear::withoutGlobalScope('school')->firstOrCreate(
                ['school_id' => $school->id, 'name' => $yearName],
                ['uuid' => (string) Str::uuid(), 'status' => 'active']
            );
            if ($year->status !== 'active') {
                $year->update(['status' => 'active']);
            }

            // Ensure Odd (active) and Even (inactive) semesters exist for this academic year.
            $semCreated = 0;
            foreach ([['Odd', 'active'], ['Even', 'inactive']] as [$semName, $semStatus]) {
                $sem = Semester::withoutGlobalScope('school')->firstOrCreate(
                    [
                        'school_id' => $school->id,
                        'academic_year_id' => $year->id,
                        'name' => $semName,
                    ],
                    [
                        'status' => $semStatus,
                        'is_locked' => false,
                    ]
                );
                if ($sem->wasRecentlyCreated) {
                    $semCreated++;
                }
            }

            // Determine default departments/majors based on the school education level.
            $deptSeeds = match ($level) {
                'smk' => [
                    ['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak'],
                    ['code' => 'TKJ', 'name' => 'Teknik Komputer & Jaringan'],
                    ['code' => 'AKL', 'name' => 'Akuntansi & Keuangan Lembaga'],
                ],
                'sma' => [
                    ['code' => 'MIPA', 'name' => 'Matematika & IPA'],
                    ['code' => 'IPS', 'name' => 'Ilmu Pengetahuan Sosial'],
                ],
                default => [
                    ['code' => 'GEN', 'name' => 'Umum'],
                ],
            };

            $departments = [];
            foreach ($deptSeeds as $ds) {
                $departments[] = Department::withoutGlobalScope('school')->firstOrCreate(
                    ['school_id' => $school->id, 'code' => $ds['code']],
                    ['uuid' => (string) Str::uuid(), 'name' => $ds['name']]
                );
            }

            // Determine grade levels corresponding to the selected school tier.
            $gradeSpecs = match ($level) {
                'paud' => ['PAUD', 'TK-A', 'TK-B'],
                'sd' => ['1', '2', '3', '4', '5', '6'],
                'smp' => ['VII', 'VIII', 'IX'],
                'kuliah' => ['SMT-1', 'SMT-2', 'SMT-3', 'SMT-4', 'SMT-5', 'SMT-6', 'SMT-7', 'SMT-8'],
                default => ['X', 'XI', 'XII'],
            };

            $classCreated = 0;
            $primaryDept = $departments[0];

            // Create each grade level and its default classroom sections.
            foreach ($gradeSpecs as $lvl) {
                $gl = GradeLevel::withoutGlobalScope('school')->firstOrCreate(
                    ['school_id' => $school->id, 'level' => $lvl],
                    ['name' => 'Kelas ' . $lvl]
                );

                if ($level === 'smk') {
                    // For vocational schools (SMK), create one room per major per grade level.
                    foreach ($departments as $dept) {
                        $roomName = "{$lvl} {$dept->code} 1";
                        $room = Classroom::withoutGlobalScope('school')->firstOrCreate(
                            ['school_id' => $school->id, 'name' => $roomName],
                            [
                                'uuid' => (string) Str::uuid(),
                                'department_id' => $dept->id,
                                'grade_level_id' => $gl->id,
                            ]
                        );
                        if ($room->wasRecentlyCreated) {
                            $classCreated++;
                        }
                    }
                } else {
                    // For other levels, create parallel sections A and B under the primary department.
                    foreach (['A', 'B'] as $section) {
                        $roomName = "{$lvl}-{$section}";
                        $room = Classroom::withoutGlobalScope('school')->firstOrCreate(
                            ['school_id' => $school->id, 'name' => $roomName],
                            [
                                'uuid' => (string) Str::uuid(),
                                'department_id' => $primaryDept->id,
                                'grade_level_id' => $gl->id,
                            ]
                        );
                        if ($room->wasRecentlyCreated) {
                            $classCreated++;
                        }
                    }
                }
            }

            return [
                'year' => $year->name,
                'semesters' => $semCreated,
                'classrooms' => $classCreated,
            ];
        });

        // Record the automated setup action in the security audit log.
        $this->audit->logSensitiveMutation('kepsek.quick_setup_academic', $actor, $school, [
            'school_level' => $level,
            'year' => $summary['year'],
            'classrooms_created' => $summary['classrooms'],
        ]);

        return back()->with('success', "Setup cepat selesai! Tahun Ajaran {$summary['year']} aktif, {$summary['semesters']} semester & {$summary['classrooms']} kelas baru siap digunakan.");
    }

    /**
     * Display the paginated list of internal school announcements.
     *
     * @param  \Illuminate\Http\Request  $request  Current HTTP request.
     * @return \Illuminate\View\View
     */
    public function announcementsIndex(Request $request)
    {
        [, $school] = $this->authorizeLeadership($request);

        // Fetch announcements scoped to the current school, newest first.
        $announcements = Announcement::query()
            ->when(Schema::hasColumn('announcements', 'school_id'), fn ($q) => $q->where('school_id', $school->id))
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('kepsek.announcements', compact('announcements', 'school'));
    }

    /**
     * Publish a new internal school announcement and prepare a ready-to-share
     * WhatsApp message card in the session flash data.
     *
     * @param  \Illuminate\Http\Request  $request  Request containing title, content, target_audience, and is_active.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeAnnouncement(Request $request)
    {
        [$actor, $school] = $this->authorizeLeadership($request);

        // Validate announcement fields and audience selection.
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'required|string|max:3000',
            'target_audience' => 'required|in:all,staff,students_parents',
            'is_active' => 'nullable|boolean',
        ]);

        $payload = [
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'is_active' => $request->boolean('is_active', true),
        ];

        // Populate optional columns only if they exist in the current database schema.
        if (Schema::hasColumn('announcements', 'school_id')) {
            $payload['school_id'] = $school->id;
        }
        if (Schema::hasColumn('announcements', 'target_audience')) {
            $payload['target_audience'] = $validated['target_audience'];
        }
        if (Schema::hasColumn('announcements', 'created_by')) {
            $payload['created_by'] = $actor->id;
        }

        $announcement = Announcement::create($payload);

        // Format a human-readable audience label and WhatsApp-ready announcement text.
        $audienceLabels = [
            'all' => 'Seluruh Warga Sekolah',
            'staff' => 'Dewan Guru & Staf',
            'students_parents' => 'Siswa & Orang Tua/Wali',
        ];
        $audLabel = $audienceLabels[$validated['target_audience']] ?? 'Warga Sekolah';

        $waShareText = "*PENGUMUMAN RESMI — {$school->name}*\n"
            . "Kepada: {$audLabel}\n\n"
            . "*{$announcement->title}*\n"
            . "{$announcement->content}\n\n"
            . "Hormat kami,\n"
            . ($school->headmaster_name ?: $actor->name) . "\n"
            . "Kepala Sekolah {$school->name}";

        return redirect()->route('school.announcements.index')
            ->with('success', "Pengumuman '{$announcement->title}' berhasil diterbitkan untuk {$audLabel}.")
            ->with('wa_announcement_card', [
                'title' => $announcement->title,
                'message' => $waShareText,
                'wa_url' => 'https://wa.me/?text=' . rawurlencode($waShareText),
            ]);
    }

    /**
     * Toggle the active/hidden visibility status of an internal announcement.
     *
     * @param  \Illuminate\Http\Request  $request  Current HTTP request.
     * @param  int|string                $id       Announcement ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function toggleAnnouncement(Request $request, $id)
    {
        [, $school] = $this->authorizeLeadership($request);

        // Ensure the announcement belongs to this school before toggling it.
        $announcement = Announcement::where('id', (int) $id)
            ->when(Schema::hasColumn('announcements', 'school_id'), fn ($q) => $q->where('school_id', $school->id))
            ->first();

        if (!$announcement) {
            return redirect()->route('school.announcements.index')
                ->with('error', 'Pengumuman tidak ditemukan atau sudah dihapus.');
        }

        // Flip boolean visibility and persist.
        $announcement->is_active = !$announcement->is_active;
        $announcement->save();

        return redirect()->route('school.announcements.index')
            ->with('success', $announcement->is_active
                ? 'Pengumuman sekolah kembali ditampilkan.'
                : 'Pengumuman sekolah berhasil disembunyikan.');
    }

    /**
     * Permanently delete an internal school announcement.
     *
     * @param  \Illuminate\Http\Request  $request  Current HTTP request.
     * @param  int|string                $id       Announcement ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyAnnouncement(Request $request, $id)
    {
        [, $school] = $this->authorizeLeadership($request);

        // Locate the announcement within the current school tenant.
        $announcement = Announcement::where('id', (int) $id)
            ->when(Schema::hasColumn('announcements', 'school_id'), fn ($q) => $q->where('school_id', $school->id))
            ->first();

        if (!$announcement) {
            return redirect()->route('school.announcements.index')
                ->with('error', 'Pengumuman tidak ditemukan atau sudah dihapus.');
        }

        $announcement->delete();

        return redirect()->route('school.announcements.index')
            ->with('success', 'Pengumuman sekolah berhasil dihapus.');
    }

    /**
     * One-click password reset for a teacher or staff member by the Principal or Admin.
     *
     * Generates a strong temporary password, reactivates the account if needed,
     * clears login rate limits, logs the security audit event, and flashes a
     * credential card with a WhatsApp share link.
     *
     * @param  \Illuminate\Http\Request  $request  Current HTTP request.
     * @param  int                       $userId   Target user ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function resetStaffPassword(Request $request, int $userId)
    {
        [$actor, $school, $actorRole] = $this->authorizeLeadership($request);

        // Fetch target user scoped strictly to the actor's school.
        $target = User::withoutGlobalScope('school')
            ->with('roles')
            ->where('id', $userId)
            ->where('school_id', $school->id)
            ->firstOrFail();

        // Prevent a School Admin from resetting the Principal's password.
        $targetRoles = $target->roles->pluck('name')->all();
        if ($actorRole === 'Admin' && in_array('Kepala Sekolah', $targetRoles, true)) {
            abort(403, 'Admin sekolah tidak berwenang mereset kata sandi Kepala Sekolah.');
        }

        // Generate a random temporary password and ensure the account is active.
        $newPassword = 'Piy#' . Str::random(4) . random_int(1000, 9999);
        $target->password = Hash::make($newPassword);
        $target->status = 'active';
        $target->save();

        // Clear any login throttling lockouts for this user from the current IP.
        $normalized = strtolower(trim($target->email));
        RateLimiter::clear('login-limiter:' . $normalized . '|' . $request->ip());

        // Record the password reset in the security audit log at 'warning' severity.
        $this->audit->logSensitiveMutation('kepsek.user.reset_password', $actor, $target, [
            'school_id' => $school->id,
            'target_email' => $target->email,
        ], 'warning');

        return back()
            ->with('success', "Kata sandi '{$target->name}' berhasil direset 1-klik.")
            ->with('credential_card', $this->buildStaffCredentialCard($school, $target, $newPassword, 'Reset Sandi Akun Sekolah'));
    }

    /**
     * One-click creation of an operational Community Edition staff account
     * (`Admin`, `Akademik`, `Pustakawan`, or `Petugas Arsip`).
     *
     * @param  \Illuminate\Http\Request  $request  Request with `name`, `email`, optional `phone`, and `role_name`.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function quickCreateStaff(Request $request)
    {
        [$actor, $school] = $this->authorizeLeadership($request);

        // Validate staff details and restrict role_name to allowed operational roles.
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'role_name' => 'required|in:Admin,Akademik,Pustakawan,Petugas Arsip',
        ], [
            'email.unique' => 'Email tersebut sudah terdaftar di sistem.',
        ]);

        // Generate a temporary password to display once on the credential card.
        $plainPassword = 'Piy#' . Str::random(4) . random_int(1000, 9999);

        // Create the user and assign their role atomically inside a transaction.
        $newUser = DB::transaction(function () use ($school, $validated, $plainPassword) {
            $role = Role::firstOrCreate(
                ['name' => $validated['role_name']],
                ['uuid' => (string) Str::uuid(), 'guard_name' => 'web']
            );

            $user = User::create([
                'uuid' => (string) Str::uuid(),
                'school_id' => $school->id,
                'name' => trim($validated['name']),
                'email' => strtolower(trim($validated['email'])),
                'phone' => !empty($validated['phone']) ? preg_replace('/[^0-9]/', '', $validated['phone']) : null,
                'password' => Hash::make($plainPassword),
                'status' => 'active',
            ]);
            $user->roles()->sync([$role->id]);

            return $user;
        });

        // Log account creation to the security audit trail.
        $this->audit->logSensitiveMutation('kepsek.staff.quick_create', $actor, $newUser, [
            'school_id' => $school->id,
            'role' => $validated['role_name'],
        ]);

        return back()
            ->with('success', "Akun {$validated['role_name']} ({$newUser->email}) berhasil dibuat!")
            ->with('credential_card', $this->buildStaffCredentialCard($school, $newUser, $plainPassword, "Akun {$validated['role_name']} Baru"));
    }

    /**
     * One-click toggle to lock or unlock an academic semester from the Principal dashboard.
     *
     * Locking a semester finalizes grades and prevents further edits.
     *
     * @param  \Illuminate\Http\Request  $request     Current HTTP request.
     * @param  int                       $semesterId  Target semester ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function toggleSemesterLock(Request $request, int $semesterId)
    {
        [$actor, $school] = $this->authorizeLeadership($request);

        // Load the semester ensuring it belongs to the current school.
        $semester = Semester::withoutGlobalScope('school')
            ->where('id', $semesterId)
            ->where('school_id', $school->id)
            ->firstOrFail();

        // Toggle lock state and audit the mutation.
        $nextState = !$semester->is_locked;
        $semester->update(['is_locked' => $nextState]);

        $this->audit->logSensitiveMutation('kepsek.semester.toggle_lock', $actor, $semester, [
            'school_id' => $school->id,
            'semester_name' => $semester->name,
            'is_locked' => $nextState,
        ], 'warning');

        $label = $nextState ? 'dikunci (finalisasi nilai)' : 'dibuka kembali';

        return back()->with('success', "Semester '{$semester->name}' berhasil {$label}.");
    }

    /**
     * Render the printable monthly Executive Report for the school
     * (formatted for letterhead and Principal digital signature).
     *
     * @param  \Illuminate\Http\Request  $request  Optional `month` (1-12) and `year` (2020-2100) query parameters.
     * @return \Illuminate\View\View
     */
    public function executiveReport(Request $request)
    {
        [, $school] = $this->authorizeLeadership($request);

        // Read and sanitize month/year filter parameters, falling back to the current month/year.
        $month = (int) $request->query('month', now()->month);
        $year = (int) $request->query('year', now()->year);
        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }
        if ($year < 2020 || $year > 2100) {
            $year = (int) now()->year;
        }

        $sid = $school->id;
        // Defensive helper so missing optional module tables do not break the report.
        $safe = function (callable $fn, mixed $fallback = 0) {
            try {
                return $fn();
            } catch (\Throwable) {
                return $fallback;
            }
        };

        // Aggregate core academic figures.
        $totalSiswa = (int) $safe(fn () => Schema::hasTable('students')
            ? DB::table('students')->where('school_id', $sid)->where('status', 'active')->count()
            : 0);
        $totalGuru = (int) $safe(fn () => Schema::hasTable('teachers')
            ? DB::table('teachers')->where('school_id', $sid)->where('status', 'active')->count()
            : 0);
        $totalKelas = (int) $safe(fn () => Schema::hasTable('classrooms')
            ? DB::table('classrooms')->where('school_id', $sid)->whereNull('deleted_at')->count()
            : 0);
        $totalMapel = (int) $safe(fn () => Schema::hasTable('subjects')
            ? DB::table('subjects')->where('school_id', $sid)->count()
            : 0);

        // Compute monthly staff attendance percentage.
        $staffAttTotal = (int) $safe(fn () => Schema::hasTable('staff_attendances')
            ? DB::table('staff_attendances')->where('school_id', $sid)->whereMonth('date', $month)->whereYear('date', $year)->count()
            : 0);
        $staffAttPresent = (int) $safe(fn () => Schema::hasTable('staff_attendances')
            ? DB::table('staff_attendances')->where('school_id', $sid)->whereMonth('date', $month)->whereYear('date', $year)->whereIn('status', ['present', 'late'])->count()
            : 0);
        $staffAttendancePct = $staffAttTotal > 0 ? round(($staffAttPresent / $staffAttTotal) * 100, 1) : null;

        // Compute overall recorded grade count and average final score.
        $gradesCount = (int) $safe(fn () => Schema::hasTable('grades')
            ? DB::table('grades')->where('school_id', $sid)->count()
            : 0);
        $avgGradeScore = round((float) $safe(fn () => Schema::hasTable('grades')
            ? (DB::table('grades')->where('school_id', $sid)->avg('final_score') ?? 0)
            : 0), 1);

        // Aggregate library catalog and monthly borrowing counts.
        $totalBooks = (int) $safe(fn () => Schema::hasTable('library_books')
            ? DB::table('library_books')->where('school_id', $sid)->count()
            : 0);
        $borrowingsMonth = (int) $safe(fn () => Schema::hasTable('library_borrowings')
            ? DB::table('library_borrowings')->where('school_id', $sid)->whereMonth('borrow_date', $month)->whereYear('borrow_date', $year)->count()
            : 0);

        // Aggregate digital archive totals and monthly incoming/outgoing mail volume.
        $totalDocuments = (int) $safe(fn () => Schema::hasTable('archive_documents')
            ? DB::table('archive_documents')->where('school_id', $sid)->count()
            : 0);
        $incomingMonth = (int) $safe(fn () => Schema::hasTable('incoming_mails')
            ? DB::table('incoming_mails')->where('school_id', $sid)->whereMonth('received_date', $month)->whereYear('received_date', $year)->count()
            : 0);
        $outgoingMonth = (int) $safe(fn () => Schema::hasTable('outgoing_mails')
            ? DB::table('outgoing_mails')->where('school_id', $sid)->whereMonth('mail_date', $month)->whereYear('mail_date', $year)->count()
            : 0);

        // Map numeric month to Indonesian month label for the report header.
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $periodLabel = ($monthNames[$month] ?? $month) . ' ' . $year;

        return view('kepsek.executive_report', compact(
            'school',
            'month',
            'year',
            'monthNames',
            'periodLabel',
            'totalSiswa',
            'totalGuru',
            'totalKelas',
            'totalMapel',
            'staffAttTotal',
            'staffAttPresent',
            'staffAttendancePct',
            'gradesCount',
            'avgGradeScore',
            'totalBooks',
            'borrowingsMonth',
            'totalDocuments',
            'incomingMonth',
            'outgoingMonth'
        ));
    }

    /**
     * Build a structured credential card array (including a pre-filled WhatsApp link)
     * so leadership can immediately share new or reset login details with a staff member.
     *
     * @param  \App\Core\Models\School  $school         School context.
     * @param  \App\Core\Models\User    $user           Target staff user.
     * @param  string                   $plainPassword  Newly generated plain-text password.
     * @param  string                   $heading        Card heading label.
     * @return array{title: string, email: string, password: string, message: string, wa_url: string}
     */
    protected function buildStaffCredentialCard(School $school, User $user, string $plainPassword, string $heading): array
    {
        $loginUrl = route('login');
        $lines = [
            "Halo {$user->name} ({$school->name}),",
            "{$heading} untuk akses portal PiySchool Community:",
            '',
            "Link Login: {$loginUrl}",
            "Email: {$user->email}",
            "Kata Sandi: {$plainPassword}",
            '',
            'Mohon segera ubah kata sandi Anda melalui menu Edit Profil setelah berhasil masuk.',
        ];
        $message = implode("\n", $lines);

        // Normalize local Indonesian phone prefixes ('08...') to international '628...' format for wa.me links.
        $rawPhone = $user->phone ?: '';
        $waDigits = preg_replace('/[^0-9]/', '', (string) $rawPhone) ?? '';
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '62' . substr($waDigits, 1);
        }

        return [
            'title' => "{$heading} — {$user->name}",
            'email' => $user->email,
            'password' => $plainPassword,
            'message' => $message,
            'wa_url' => $waDigits !== ''
                ? ('https://wa.me/' . $waDigits . '?text=' . rawurlencode($message))
                : ('https://wa.me/?text=' . rawurlencode($message)),
        ];
    }
}
