<?php

namespace App\Http\Controllers;

use App\Core\Models\School;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Builds and renders the main role-based dashboard for authenticated users.
 *
 * Inspects the active user's role and school context, then gathers tailored
 * statistics, schedules, announcements, staff attendance status, and
 * onboarding readiness checklists for each Community Edition role:
 * - Kepala Sekolah (Principal)
 * - Admin (School Administrator)
 * - Akademik / Staf Akademik (Academic Staff)
 * - Pustakawan (Librarian)
 * - Petugas Arsip (Archive & Administration Officer)
 * - Guru / Teacher
 * - Siswa / Student
 * - Parent (Guardian)
 */
class DashboardController extends Controller
{
    /**
     * Entry point for the `/dashboard` route.
     *
     * Resolves the current user's role, school ID, and user ID, shares the
     * role-readiness checklist with views (except for Kepala Sekolah, which has
     * its own setup checklist), and renders `dashboard.index` with role-specific data.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Resolve role, school context, and user ID from session with auth() fallbacks.
        $role = session('role') ?? auth()->user()?->roles?->first()?->name;
        $schoolId = session('school_id') ?? session('tenant_id') ?? auth()->user()?->school_id;
        $activeUserId = (int) (session('user_id') ?? auth()->id());

        // Block access if the account is not linked to a valid school tenant.
        if (!$schoolId) {
            abort(403, 'Akun Anda belum terhubung dengan data sekolah yang valid.');
        }

        // Share the readiness checklist and 1-click quick actions for non-Principal roles.
        if ($role && $role !== 'Kepala Sekolah') {
            view()->share(
                'roleChecklist',
                $this->buildRoleReadinessChecklist((string) $role, (int) $schoolId, $activeUserId > 0 ? $activeUserId : null)
            );
        }

        // Dispatch to the Principal executive dashboard.
        if ($role === 'Kepala Sekolah') {
            return view('dashboard.index', array_merge(
                ['role' => $role],
                $this->buildKepsekDashboardData((int) $schoolId)
            ));
        }

        // Dispatch to the School Admin dashboard (including today's staff check-in status).
        if ($role === 'Admin') {
            return view('dashboard.index', array_merge(
                ['role' => $role, 'todayStaffAttendance' => $this->getTodayStaffAttendance((int) $schoolId, $activeUserId)],
                $this->buildAdminDashboardData((int) $schoolId)
            ));
        }

        // Dispatch to the Academic Staff dashboard.
        if (in_array($role, ['Akademik', 'Staf Akademik'], true)) {
            return view('dashboard.index', array_merge(
                ['role' => $role, 'todayStaffAttendance' => $this->getTodayStaffAttendance((int) $schoolId, $activeUserId)],
                $this->buildAkademikDashboardData((int) $schoolId)
            ));
        }

        // Dispatch to the Librarian dashboard.
        if ($role === 'Pustakawan') {
            return view('dashboard.index', array_merge(
                ['role' => $role, 'todayStaffAttendance' => $this->getTodayStaffAttendance((int) $schoolId, $activeUserId)],
                $this->buildPustakawanDashboardData((int) $schoolId)
            ));
        }

        // Dispatch to the Archive Officer dashboard.
        if ($role === 'Petugas Arsip') {
            return view('dashboard.index', array_merge(
                ['role' => $role, 'todayStaffAttendance' => $this->getTodayStaffAttendance((int) $schoolId, $activeUserId)],
                $this->buildArsipDashboardData((int) $schoolId)
            ));
        }

        // Dispatch to the Teacher dashboard.
        if (in_array($role, ['Guru', 'Teacher'], true)) {
            return view('dashboard.index', array_merge(
                ['role' => $role, 'todayStaffAttendance' => $this->getTodayStaffAttendance((int) $schoolId, $activeUserId)],
                $this->buildGuruDashboardData((int) $schoolId, $activeUserId)
            ));
        }

        // Dispatch to the Student dashboard.
        if (in_array($role, ['Siswa', 'Student'], true)) {
            return view('dashboard.index', array_merge(
                ['role' => $role],
                $this->buildSiswaDashboardData((int) $schoolId, $activeUserId)
            ));
        }

        // Dispatch to the Parent / Guardian dashboard.
        if ($role === 'Parent') {
            return view('dashboard.index', array_merge(
                ['role' => $role],
                $this->buildParentDashboardData((int) $schoolId, $activeUserId)
            ));
        }

        // Fallback dashboard view with basic school metadata for any other custom role.
        return view('dashboard.index', array_merge(
            ['role' => $role],
            $this->resolveSchoolMeta((int) $schoolId)
        ));
    }

    /**
     * Create a base query builder for a table scoped to the given school ID.
     *
     * Returns `null` if the table does not exist yet so callers can safely
     * short-circuit with null-safe (`?->`) operators.
     *
     * @param  string  $table     Database table name.
     * @param  int     $schoolId  Current school tenant ID.
     * @return \Illuminate\Database\Query\Builder|null
     */
    protected function tenantQuery(string $table, int $schoolId): ?\Illuminate\Database\Query\Builder
    {
        if (!Schema::hasTable($table)) {
            return null;
        }

        $query = DB::table($table);
        // Apply school filter only if the table has a `school_id` column.
        if (Schema::hasColumn($table, 'school_id')) {
            $query->where("{$table}.school_id", $schoolId);
        }

        return $query;
    }

    /**
     * Execute a metric callback safely, returning a fallback value on any exception.
     *
     * Prevents missing tables, unrun migrations, or schema differences from
     * crashing the entire dashboard page.
     *
     * @param  callable  $callback  Closure or callable that computes the metric.
     * @param  mixed     $fallback  Value to return if an exception is thrown.
     * @return mixed
     */
    protected function safeMetric(callable $callback, mixed $fallback = 0): mixed
    {
        try {
            return $callback();
        } catch (\Throwable) {
            return $fallback;
        }
    }

    /**
     * Resolve basic school metadata (id, name, subdomain) for the dashboard header.
     *
     * @param  int  $schoolId  School ID to look up.
     * @return array{school: object}
     */
    protected function resolveSchoolMeta(int $schoolId): array
    {
        $school = Schema::hasTable('schools')
            ? (DB::table('schools')->find($schoolId) ?? (object) ['id' => $schoolId, 'name' => 'Sekolah', 'subdomain' => ''])
            : (object) ['id' => $schoolId, 'name' => 'Sekolah', 'subdomain' => ''];

        return compact('school');
    }

    /**
     * Fetch active school announcements filtered by target audience.
     *
     * @param  int          $schoolId  Current school ID.
     * @param  string|null  $audience  Optional audience key (`staff`, `students_parents`), always includes `all`.
     * @param  int          $limit     Maximum number of announcements to return.
     * @return \Illuminate\Support\Collection
     */
    protected function getSchoolAnnouncements(int $schoolId, ?string $audience = null, int $limit = 3)
    {
        return $this->safeMetric(function () use ($schoolId, $audience, $limit) {
            if (!Schema::hasTable('announcements')) {
                return collect([]);
            }

            $q = DB::table('announcements')->where('is_active', true);
            if (Schema::hasColumn('announcements', 'school_id')) {
                $q->where('school_id', $schoolId);
            }
            // Include announcements marked for 'all' as well as the specific audience.
            if ($audience && Schema::hasColumn('announcements', 'target_audience')) {
                $q->whereIn('target_audience', ['all', $audience]);
            }

            return $q->orderByDesc('created_at')->limit($limit)->get();
        }, collect([]));
    }

    /**
     * Build dashboard data for the Principal (Kepala Sekolah) role.
     *
     * Aggregates school-wide academic counts, today's staff attendance rate,
     * teacher evaluations, library & archive summaries, setup readiness progress,
     * active semester status, and recent school announcements.
     *
     * @param  int  $schoolId  Current school ID.
     * @return array<string, mixed>
     */
    protected function buildKepsekDashboardData(int $schoolId): array
    {
        $meta = $this->resolveSchoolMeta($schoolId);

        // Core academic entity counts (active students, active teachers, classrooms, subjects, schedules).
        $totalSiswa = (int) $this->safeMetric(fn () => $this->tenantQuery('students', $schoolId)?->where('status', 'active')->count() ?? 0);
        $totalGuru = (int) $this->safeMetric(fn () => $this->tenantQuery('teachers', $schoolId)?->where('status', 'active')->count() ?? 0);
        $totalClassrooms = (int) $this->safeMetric(fn () => $this->tenantQuery('classrooms', $schoolId)?->whereNull('deleted_at')->count() ?? 0);
        $totalSubjects = (int) $this->safeMetric(fn () => $this->tenantQuery('subjects', $schoolId)?->count() ?? 0);
        $totalSchedules = (int) $this->safeMetric(fn () => $this->tenantQuery('schedules', $schoolId)?->count() ?? 0);

        // Staff attendance summary for today (present + late over total logged staff today).
        $staffTodayTotal = (int) $this->safeMetric(fn () => $this->tenantQuery('staff_attendances', $schoolId)?->whereDate('date', today())->count() ?? 0);
        $staffTodayPresent = (int) $this->safeMetric(fn () => $this->tenantQuery('staff_attendances', $schoolId)?->whereDate('date', today())->whereIn('status', ['present', 'late'])->count() ?? 0);
        $persenKehadiran = $staffTodayTotal > 0 ? round(($staffTodayPresent / $staffTodayTotal) * 100, 1) . '%' : '0%';
        $kehadiranSubLabel = $staffTodayTotal > 0 ? "{$staffTodayPresent}/{$staffTodayTotal} staf hadir" : 'Belum ada presensi hari ini';

        // Teacher evaluation count and average rating.
        $evalCount = (int) $this->safeMetric(fn () => $this->tenantQuery('teacher_evaluations', $schoolId)?->count() ?? 0);
        $evalAvgScore = round((float) $this->safeMetric(fn () => $this->tenantQuery('teacher_evaluations', $schoolId)?->avg('rating') ?? 0), 1);

        // Library and archive module totals.
        $totalBooks = (int) $this->safeMetric(fn () => $this->tenantQuery('library_books', $schoolId)?->count() ?? 0);
        $borrowedBooksCount = (int) $this->safeMetric(fn () => $this->tenantQuery('library_borrowings', $schoolId)?->whereIn('status', ['borrowed', 'overdue'])->count() ?? 0);
        $totalDocuments = (int) $this->safeMetric(fn () => $this->tenantQuery('archive_documents', $schoolId)?->count() ?? 0);
        $incomingMailsCount = (int) $this->safeMetric(fn () => $this->tenantQuery('incoming_mails', $schoolId)?->count() ?? 0);
        $outgoingMailsCount = (int) $this->safeMetric(fn () => $this->tenantQuery('outgoing_mails', $schoolId)?->count() ?? 0);

        // Evaluate initial school setup milestones for the Principal onboarding widget.
        $schoolModel = School::find($schoolId);
        $hasKopTtd = $schoolModel && (!empty($schoolModel->signature_path) || !empty($schoolModel->logo) || !empty($schoolModel->headmaster_name));
        $hasAcademicYear = (int) $this->safeMetric(fn () => $this->tenantQuery('academic_years', $schoolId)?->count() ?? 0) > 0;
        $hasClassrooms = $totalClassrooms > 0;
        $hasSubjectsAndSchedules = $totalSubjects > 0 && $totalSchedules > 0;
        $hasPeople = ($totalGuru > 0 && $totalSiswa > 0);

        $setupChecklist = [
            ['label' => 'Logo, Kop Surat & TTD Kepsek', 'done' => (bool) $hasKopTtd, 'route' => route('settings.index')],
            ['label' => 'Tahun Ajaran & Semester Aktif', 'done' => $hasAcademicYear, 'route' => route('academic-years.index')],
            ['label' => 'Daftar Kelas / Rombel', 'done' => $hasClassrooms, 'route' => route('classrooms.index')],
            ['label' => 'Mata Pelajaran & Jadwal', 'done' => $hasSubjectsAndSchedules, 'route' => route('schedules.index')],
            ['label' => 'Data Dewan Guru & Siswa', 'done' => $hasPeople, 'route' => route('teachers.index')],
        ];
        $setupDoneCount = collect($setupChecklist)->where('done', true)->count();
        $setupProgressPct = (int) round(($setupDoneCount / count($setupChecklist)) * 100);

        // Retrieve the active semester (prioritizing status = 'active') and total grades count.
        $activeSemester = $this->safeMetric(fn () => Schema::hasTable('semesters')
            ? DB::table('semesters')
                ->where('school_id', $schoolId)
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->first()
            : null, null);
        $gradesCount = (int) $this->safeMetric(fn () => $this->tenantQuery('grades', $schoolId)?->count() ?? 0);

        // Load up to 4 latest school announcements across all audiences.
        $schoolAnnouncements = $this->getSchoolAnnouncements($schoolId, null, 4);

        return array_merge($meta, compact(
            'totalSiswa',
            'totalGuru',
            'totalClassrooms',
            'totalSubjects',
            'totalSchedules',
            'persenKehadiran',
            'kehadiranSubLabel',
            'evalCount',
            'evalAvgScore',
            'totalBooks',
            'borrowedBooksCount',
            'totalDocuments',
            'incomingMailsCount',
            'outgoingMailsCount',
            'setupChecklist',
            'setupDoneCount',
            'setupProgressPct',
            'activeSemester',
            'gradesCount',
            'schoolAnnouncements'
        ));
    }

    /**
     * Build dashboard data for the School Admin role.
     *
     * Provides overall resource counts, top classrooms by student population,
     * recently created user accounts, and recent system activity logs.
     *
     * @param  int  $schoolId  Current school ID.
     * @return array<string, mixed>
     */
    protected function buildAdminDashboardData(int $schoolId): array
    {
        $meta = $this->resolveSchoolMeta($schoolId);

        // Total counts across users, students, teachers, classrooms, subjects, library, and archives.
        $totalUsers = (int) $this->safeMetric(fn () => $this->tenantQuery('users', $schoolId)?->count() ?? 0);
        $totalSiswa = (int) $this->safeMetric(fn () => $this->tenantQuery('students', $schoolId)?->count() ?? 0);
        $totalGuru = (int) $this->safeMetric(fn () => $this->tenantQuery('teachers', $schoolId)?->count() ?? 0);
        $totalClassrooms = (int) $this->safeMetric(fn () => $this->tenantQuery('classrooms', $schoolId)?->whereNull('deleted_at')->count() ?? 0);
        $totalSubjects = (int) $this->safeMetric(fn () => $this->tenantQuery('subjects', $schoolId)?->count() ?? 0);
        $totalBooks = (int) $this->safeMetric(fn () => $this->tenantQuery('library_books', $schoolId)?->count() ?? 0);
        $totalDocuments = (int) $this->safeMetric(fn () => $this->tenantQuery('archive_documents', $schoolId)?->count() ?? 0);

        // Top 6 classrooms ordered by number of enrolled students.
        $classroomStats = $this->safeMetric(function () use ($schoolId) {
            if (!Schema::hasTable('classrooms')) {
                return collect([]);
            }
            $q = DB::table('classrooms')
                ->leftJoin('students', 'students.classroom_id', '=', 'classrooms.id')
                ->whereNull('classrooms.deleted_at')
                ->select('classrooms.name', DB::raw('COUNT(students.id) as students_count'))
                ->groupBy('classrooms.id', 'classrooms.name')
                ->orderByDesc('students_count')
                ->limit(6);
            if (Schema::hasColumn('classrooms', 'school_id')) {
                $q->where('classrooms.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Latest 5 registered users in this school.
        $recentUsers = $this->safeMetric(fn () => $this->tenantQuery('users', $schoolId)
            ?->orderByDesc('id')->limit(5)->get() ?? collect([]), collect([]));

        // Latest 6 audit/activity log entries with the actor's display name.
        $recentLogs = $this->safeMetric(function () use ($schoolId) {
            if (!Schema::hasTable('activity_logs')) {
                return collect([]);
            }
            $q = DB::table('activity_logs')
                ->leftJoin('users', 'activity_logs.user_id', '=', 'users.id')
                ->select('activity_logs.description', 'activity_logs.created_at', 'users.name as user_name')
                ->orderByDesc('activity_logs.created_at')
                ->limit(6);
            if (Schema::hasColumn('activity_logs', 'school_id')) {
                $q->where('activity_logs.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        return array_merge($meta, compact(
            'totalUsers',
            'totalSiswa',
            'totalGuru',
            'totalClassrooms',
            'totalSubjects',
            'totalBooks',
            'totalDocuments',
            'classroomStats',
            'recentUsers',
            'recentLogs'
        ));
    }

    /**
     * Build dashboard data for Academic Staff (Akademik / Staf Akademik).
     *
     * Loads active academic year and semester, curriculum totals, departments,
     * and the most recently configured lesson schedules.
     *
     * @param  int  $schoolId  Current school ID.
     * @return array<string, mixed>
     */
    protected function buildAkademikDashboardData(int $schoolId): array
    {
        $meta = $this->resolveSchoolMeta($schoolId);

        // Fetch currently active academic year and semester records.
        $activeAcademicYear = $this->safeMetric(fn () => $this->tenantQuery('academic_years', $schoolId)?->where('status', 'active')->first(), null);
        $activeSemester = $this->safeMetric(fn () => $this->tenantQuery('semesters', $schoolId)?->where('status', 'active')->first(), null);

        // Academic structural totals.
        $totalClassrooms = (int) $this->safeMetric(fn () => $this->tenantQuery('classrooms', $schoolId)?->whereNull('deleted_at')->count() ?? 0);
        $totalSubjects = (int) $this->safeMetric(fn () => $this->tenantQuery('subjects', $schoolId)?->count() ?? 0);
        $totalSchedules = (int) $this->safeMetric(fn () => $this->tenantQuery('schedules', $schoolId)?->count() ?? 0);
        $totalCourses = (int) $this->safeMetric(fn () => $this->tenantQuery('courses', $schoolId)?->count() ?? 0);
        $totalGrades = (int) $this->safeMetric(fn () => $this->tenantQuery('grades', $schoolId)?->count() ?? 0);

        // Up to 6 departments ordered alphabetically.
        $departments = $this->safeMetric(fn () => $this->tenantQuery('departments', $schoolId)?->orderBy('name')->limit(6)->get() ?? collect([]), collect([]));

        // Latest 6 lesson schedules joined with subject, classroom, and teacher names.
        $recentSchedules = $this->safeMetric(function () use ($schoolId) {
            if (!Schema::hasTable('schedules')) {
                return collect([]);
            }
            $q = DB::table('schedules')
                ->leftJoin('subjects', 'schedules.subject_id', '=', 'subjects.id')
                ->leftJoin('classrooms', 'schedules.classroom_id', '=', 'classrooms.id')
                ->leftJoin('teachers', 'schedules.teacher_id', '=', 'teachers.id')
                ->leftJoin('users', 'teachers.user_id', '=', 'users.id')
                ->select(
                    'schedules.day',
                    'schedules.start_time',
                    'schedules.end_time',
                    'subjects.name as subject_name',
                    'classrooms.name as classroom_name',
                    'users.name as teacher_name'
                )
                ->orderByDesc('schedules.id')
                ->limit(6);
            if (Schema::hasColumn('schedules', 'school_id')) {
                $q->where('schedules.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        return array_merge($meta, compact(
            'activeAcademicYear',
            'activeSemester',
            'totalClassrooms',
            'totalSubjects',
            'totalSchedules',
            'totalCourses',
            'totalGrades',
            'departments',
            'recentSchedules'
        ));
    }

    /**
     * Build dashboard data for the Librarian (Pustakawan) role.
     *
     * Aggregates book titles, total vs. available copies, active/overdue
     * borrowings, total fines, top book categories, and recent circulation logs.
     *
     * @param  int  $schoolId  Current school ID.
     * @return array<string, mixed>
     */
    protected function buildPustakawanDashboardData(int $schoolId): array
    {
        $meta = $this->resolveSchoolMeta($schoolId);

        // Inventory and circulation metrics.
        $totalTitles = (int) $this->safeMetric(fn () => $this->tenantQuery('library_books', $schoolId)?->count() ?? 0);
        $totalCopies = (int) $this->safeMetric(fn () => $this->tenantQuery('library_books', $schoolId)?->sum('total_copies') ?? 0);
        $availableCopies = (int) $this->safeMetric(fn () => $this->tenantQuery('library_books', $schoolId)?->sum('available_copies') ?? 0);
        $borrowedCount = (int) $this->safeMetric(fn () => $this->tenantQuery('library_borrowings', $schoolId)?->where('status', 'borrowed')->count() ?? 0);
        $overdueCount = (int) $this->safeMetric(fn () => $this->tenantQuery('library_borrowings', $schoolId)?->where('status', 'overdue')->count() ?? 0);
        $totalFines = (float) $this->safeMetric(fn () => $this->tenantQuery('library_borrowings', $schoolId)?->sum('fine_amount') ?? 0);

        // Top 5 book categories ranked by number of book titles.
        $categories = $this->safeMetric(function () use ($schoolId) {
            if (!Schema::hasTable('library_categories')) {
                return collect([]);
            }
            $q = DB::table('library_categories')
                ->leftJoin('library_books', 'library_books.category_id', '=', 'library_categories.id')
                ->select('library_categories.name', DB::raw('COUNT(library_books.id) as books_count'))
                ->groupBy('library_categories.id', 'library_categories.name')
                ->orderByDesc('books_count')
                ->limit(5);
            if (Schema::hasColumn('library_categories', 'school_id')) {
                $q->where('library_categories.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Latest 6 borrowing transactions with book title and borrower contact details.
        $recentBorrowings = $this->safeMetric(function () use ($schoolId) {
            if (!Schema::hasTable('library_borrowings')) {
                return collect([]);
            }
            $q = DB::table('library_borrowings')
                ->leftJoin('library_books', 'library_borrowings.book_id', '=', 'library_books.id')
                ->leftJoin('users', 'library_borrowings.member_id', '=', 'users.id')
                ->select(
                    'library_borrowings.id',
                    'library_borrowings.borrow_date',
                    'library_borrowings.due_date',
                    'library_borrowings.status',
                    'library_borrowings.fine_amount',
                    'library_books.title as book_title',
                    'users.name as member_name',
                    'users.phone as member_phone'
                )
                ->orderByDesc('library_borrowings.id')
                ->limit(6);
            if (Schema::hasColumn('library_borrowings', 'school_id')) {
                $q->where('library_borrowings.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        return array_merge($meta, compact(
            'totalTitles',
            'totalCopies',
            'availableCopies',
            'borrowedCount',
            'overdueCount',
            'totalFines',
            'categories',
            'recentBorrowings'
        ));
    }

    /**
     * Build dashboard data for the Archive Officer (Petugas Arsip) role.
     *
     * Aggregates digital archive documents, incoming/outgoing mails,
     * archive categories, and lists the most recent records in each category.
     *
     * @param  int  $schoolId  Current school ID.
     * @return array<string, mixed>
     */
    protected function buildArsipDashboardData(int $schoolId): array
    {
        $meta = $this->resolveSchoolMeta($schoolId);

        // Total document, mail, and folder category counts.
        $totalDocuments = (int) $this->safeMetric(fn () => $this->tenantQuery('archive_documents', $schoolId)?->count() ?? 0);
        $totalIncoming = (int) $this->safeMetric(fn () => $this->tenantQuery('incoming_mails', $schoolId)?->count() ?? 0);
        $totalOutgoing = (int) $this->safeMetric(fn () => $this->tenantQuery('outgoing_mails', $schoolId)?->count() ?? 0);
        $totalCategories = (int) $this->safeMetric(fn () => $this->tenantQuery('archive_categories', $schoolId)?->count() ?? 0);

        // Latest 5 archived documents joined with their category name.
        $recentDocuments = $this->safeMetric(function () use ($schoolId) {
            if (!Schema::hasTable('archive_documents')) {
                return collect([]);
            }
            $q = DB::table('archive_documents')
                ->leftJoin('archive_categories', 'archive_documents.category_id', '=', 'archive_categories.id')
                ->select(
                    'archive_documents.title',
                    'archive_documents.document_date',
                    'archive_documents.tags',
                    'archive_categories.name as category_name'
                )
                ->orderByDesc('archive_documents.id')
                ->limit(5);
            if (Schema::hasColumn('archive_documents', 'school_id')) {
                $q->where('archive_documents.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Latest 4 incoming and 4 outgoing correspondence items.
        $recentIncoming = $this->safeMetric(fn () => $this->tenantQuery('incoming_mails', $schoolId)
            ?->orderByDesc('received_date')->limit(4)->get() ?? collect([]), collect([]));
        $recentOutgoing = $this->safeMetric(fn () => $this->tenantQuery('outgoing_mails', $schoolId)
            ?->orderByDesc('mail_date')->limit(4)->get() ?? collect([]), collect([]));

        return array_merge($meta, compact(
            'totalDocuments',
            'totalIncoming',
            'totalOutgoing',
            'totalCategories',
            'recentDocuments',
            'recentIncoming',
            'recentOutgoing'
        ));
    }

    /**
     * Build dashboard data for the Teacher (Guru / Teacher) role.
     *
     * Resolves the teacher profile ID, counts taught classrooms, lessons,
     * materials, and assignments, filters today's teaching schedules (handling
     * both Indonesian and English day names), and fetches active term IDs and
     * staff announcements.
     *
     * @param  int  $schoolId  Current school ID.
     * @param  int  $userId    Authenticated user ID.
     * @return array<string, mixed>
     */
    protected function buildGuruDashboardData(int $schoolId, int $userId): array
    {
        $meta = $this->resolveSchoolMeta($schoolId);

        // Look up the teacher record linked to this user account.
        $teacherId = $this->safeMetric(fn () => $this->tenantQuery('teachers', $schoolId)
            ?->where('user_id', $userId)->value('id'), null);

        // Count distinct classrooms assigned via schedules and LMS courses, taking the max.
        $scheduleClassroomCount = (int) $this->safeMetric(function () use ($schoolId, $teacherId) {
            if (!$teacherId || !Schema::hasTable('schedules')) {
                return 0;
            }
            return (int) ($this->tenantQuery('schedules', $schoolId)
                ?->where('teacher_id', $teacherId)
                ->distinct('classroom_id')
                ->count('classroom_id') ?? 0);
        });

        $courseClassroomCount = (int) $this->safeMetric(fn () => $teacherId
            ? ($this->tenantQuery('courses', $schoolId)
                ?->where('teacher_id', $teacherId)
                ->distinct('classroom_id')
                ->count('classroom_id') ?? 0)
            : 0);

        $totalClassrooms = max($scheduleClassroomCount, $courseClassroomCount);

        // Count total weekly schedule slots taught by this teacher.
        $totalLessons = (int) $this->safeMetric(fn () => $teacherId
            ? ($this->tenantQuery('schedules', $schoolId)?->where('teacher_id', $teacherId)->count() ?? 0)
            : 0);

        // Count learning materials uploaded across this teacher's courses.
        $uploadedMaterials = (int) $this->safeMetric(function () use ($schoolId, $teacherId) {
            if (!$teacherId || !Schema::hasTable('materials') || !Schema::hasTable('courses')) {
                return 0;
            }
            $q = DB::table('materials')
                ->join('courses', 'materials.course_id', '=', 'courses.id')
                ->where('courses.teacher_id', $teacherId);
            if ($schoolId > 0 && Schema::hasColumn('courses', 'school_id')) {
                $q->where('courses.school_id', $schoolId);
            }
            return $q->count();
        });

        // Count assignments created across this teacher's courses.
        $assignmentsCount = (int) $this->safeMetric(function () use ($schoolId, $teacherId) {
            if (!$teacherId || !Schema::hasTable('assignments') || !Schema::hasTable('courses')) {
                return 0;
            }
            $q = DB::table('assignments')
                ->join('courses', 'assignments.course_id', '=', 'courses.id')
                ->where('courses.teacher_id', $teacherId);
            if ($schoolId > 0 && Schema::hasColumn('courses', 'school_id')) {
                $q->where('courses.school_id', $schoolId);
            }
            return $q->count();
        });

        // Fetch up to 12 teaching schedules for this teacher ordered by start time.
        $teachingSchedules = $this->safeMetric(function () use ($schoolId, $teacherId) {
            if (!$teacherId || !Schema::hasTable('schedules')) {
                return collect([]);
            }
            $q = DB::table('schedules')
                ->leftJoin('subjects', 'schedules.subject_id', '=', 'subjects.id')
                ->leftJoin('classrooms', 'schedules.classroom_id', '=', 'classrooms.id')
                ->where('schedules.teacher_id', $teacherId)
                ->select(
                    'schedules.id',
                    'schedules.classroom_id',
                    'schedules.subject_id',
                    'schedules.day',
                    'schedules.start_time',
                    'schedules.end_time',
                    'subjects.name as subject_name',
                    'classrooms.name as classroom_name'
                )
                ->orderBy('schedules.start_time')
                ->limit(12);
            if ($schoolId > 0 && Schema::hasColumn('schedules', 'school_id')) {
                $q->where('schedules.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Filter schedules matching today's day of week (supports both Indonesian and English names).
        $dayMapIndo = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $dayMapEn = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        $isoDay = (int) now()->dayOfWeekIso;
        $todayDayIndo = $dayMapIndo[$isoDay] ?? 'Senin';
        $todayDayEn = $dayMapEn[$isoDay] ?? 'Monday';
        $todayAliases = [strtolower($todayDayIndo), strtolower($todayDayEn)];

        $todaySchedules = $teachingSchedules->filter(function ($sched) use ($todayAliases) {
            $d = strtolower(trim((string) ($sched->day ?? '')));
            return in_array($d, $todayAliases, true);
        })->values();

        // Resolve the active academic year ID and semester ID (prioritizing status = 'active').
        $activeAcademicYearId = $this->safeMetric(fn () => $this->tenantQuery('academic_years', $schoolId)
            ?->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->value('id'), null);

        $activeSemesterId = $this->safeMetric(fn () => $this->tenantQuery('semesters', $schoolId)
            ?->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->value('id'), null);

        // Fetch up to 5 recent LMS courses owned by this teacher.
        $recentCourses = $this->safeMetric(function () use ($schoolId, $teacherId) {
            if (!$teacherId || !Schema::hasTable('courses')) {
                return collect([]);
            }
            $q = DB::table('courses')
                ->leftJoin('classrooms', 'courses.classroom_id', '=', 'classrooms.id')
                ->leftJoin('subjects', 'courses.subject_id', '=', 'subjects.id')
                ->where('courses.teacher_id', $teacherId)
                ->select(
                    'courses.id',
                    'classrooms.name as classroom_name',
                    'subjects.name as subject_name'
                )
                ->orderByDesc('courses.id')
                ->limit(5);
            if ($schoolId > 0 && Schema::hasColumn('courses', 'school_id')) {
                $q->where('courses.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Fetch up to 3 announcements targeted at staff.
        $schoolAnnouncements = $this->getSchoolAnnouncements($schoolId, 'staff', 3);

        return array_merge($meta, compact(
            'totalClassrooms',
            'totalLessons',
            'uploadedMaterials',
            'assignmentsCount',
            'teachingSchedules',
            'todaySchedules',
            'todayDayIndo',
            'activeAcademicYearId',
            'activeSemesterId',
            'recentCourses',
            'schoolAnnouncements'
        ));
    }

    /**
     * Retrieve today's staff attendance record for the given user, if present.
     *
     * @param  int  $schoolId  Current school ID.
     * @param  int  $userId    Staff user ID.
     * @return object|null  The attendance row or `null` if not checked in today.
     */
    protected function getTodayStaffAttendance(int $schoolId, int $userId): ?object
    {
        if ($userId <= 0 || !Schema::hasTable('staff_attendances')) {
            return null;
        }

        return $this->safeMetric(function () use ($schoolId, $userId) {
            $q = DB::table('staff_attendances')
                ->where('user_id', $userId)
                ->whereDate('date', now()->toDateString());
            if ($schoolId > 0 && Schema::hasColumn('staff_attendances', 'school_id')) {
                $q->where('school_id', $schoolId);
            }
            return $q->first();
        }, null);
    }

    /**
     * Build dashboard data for the Student (Siswa / Student) role.
     *
     * Loads the student's classroom profile, enrolled courses, assignments,
     * recorded grades and average score, attendance percentage, class schedule,
     * and student/parent announcements.
     *
     * @param  int  $schoolId  Current school ID.
     * @param  int  $userId    Authenticated student user ID.
     * @return array<string, mixed>
     */
    protected function buildSiswaDashboardData(int $schoolId, int $userId): array
    {
        $meta = $this->resolveSchoolMeta($schoolId);

        // Fetch the student record and their assigned classroom name.
        $studentProfile = $this->safeMetric(function () use ($schoolId, $userId) {
            if (!Schema::hasTable('students')) {
                return null;
            }
            $q = DB::table('students')
                ->leftJoin('classrooms', 'students.classroom_id', '=', 'classrooms.id')
                ->where('students.user_id', $userId)
                ->select('students.id', 'students.nisn', 'students.nis', 'students.classroom_id', 'classrooms.name as classroom_name');
            if ($schoolId > 0 && Schema::hasColumn('students', 'school_id')) {
                $q->where('students.school_id', $schoolId);
            }
            return $q->first();
        }, null);

        $classroomId = $studentProfile->classroom_id ?? null;
        $studentId = $studentProfile->id ?? null;

        // Count LMS courses available in the student's classroom.
        $totalCourses = (int) $this->safeMetric(fn () => $classroomId
            ? ($this->tenantQuery('courses', $schoolId)?->where('classroom_id', $classroomId)->count() ?? 0)
            : 0);

        // Count assignments across the student's classroom courses.
        $totalAssignments = (int) $this->safeMetric(function () use ($schoolId, $classroomId) {
            if (!$classroomId || !Schema::hasTable('assignments') || !Schema::hasTable('courses')) {
                return 0;
            }
            $q = DB::table('assignments')
                ->join('courses', 'assignments.course_id', '=', 'courses.id')
                ->where('courses.classroom_id', $classroomId);
            if ($schoolId > 0 && Schema::hasColumn('courses', 'school_id')) {
                $q->where('courses.school_id', $schoolId);
            }
            return $q->count();
        });

        // Compute grade count and average final score for this student.
        $gradesCount = (int) $this->safeMetric(fn () => $studentId
            ? ($this->tenantQuery('grades', $schoolId)?->where('student_id', $studentId)->count() ?? 0)
            : 0);

        $avgScore = round((float) $this->safeMetric(fn () => $studentId
            ? ($this->tenantQuery('grades', $schoolId)?->where('student_id', $studentId)->avg('final_score') ?? 0)
            : 0), 1);

        // Calculate attendance percentage using polymorphic Student attendance rows.
        $attendanceRate = $this->safeMetric(function () use ($schoolId, $studentId) {
            if (!$studentId || !Schema::hasTable('attendances')) {
                return '0%';
            }
            $base = DB::table('attendances')
                ->where('attendable_id', $studentId)
                ->where('attendable_type', 'like', '%Student%');
            if ($schoolId > 0 && Schema::hasColumn('attendances', 'school_id')) {
                $base->where('school_id', $schoolId);
            }
            $total = (clone $base)->count();
            if ($total === 0) {
                return '0%';
            }
            $present = (clone $base)->whereIn('status', ['present', 'late'])->count();
            return round(($present / $total) * 100) . '%';
        }, '0%');

        // Load up to 6 upcoming class schedule entries for the student's classroom.
        $studentSchedules = $this->safeMetric(function () use ($schoolId, $classroomId) {
            if (!$classroomId || !Schema::hasTable('schedules')) {
                return collect([]);
            }
            $q = DB::table('schedules')
                ->leftJoin('subjects', 'schedules.subject_id', '=', 'subjects.id')
                ->leftJoin('teachers', 'schedules.teacher_id', '=', 'teachers.id')
                ->leftJoin('users', 'teachers.user_id', '=', 'users.id')
                ->where('schedules.classroom_id', $classroomId)
                ->select(
                    'schedules.day',
                    'schedules.start_time',
                    'schedules.end_time',
                    'subjects.name as subject_name',
                    'users.name as teacher_name'
                )
                ->orderBy('schedules.start_time')
                ->limit(6);
            if ($schoolId > 0 && Schema::hasColumn('schedules', 'school_id')) {
                $q->where('schedules.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Load the 5 latest assignments for the student's classroom.
        $recentAssignments = $this->safeMetric(function () use ($schoolId, $classroomId) {
            if (!$classroomId || !Schema::hasTable('assignments') || !Schema::hasTable('courses')) {
                return collect([]);
            }
            $q = DB::table('assignments')
                ->join('courses', 'assignments.course_id', '=', 'courses.id')
                ->leftJoin('subjects', 'courses.subject_id', '=', 'subjects.id')
                ->where('courses.classroom_id', $classroomId)
                ->select(
                    'assignments.id',
                    'assignments.course_id',
                    'assignments.title',
                    'assignments.due_date',
                    'subjects.name as subject_name'
                )
                ->orderByDesc('assignments.id')
                ->limit(5);
            if ($schoolId > 0 && Schema::hasColumn('courses', 'school_id')) {
                $q->where('courses.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Load announcements for students and parents.
        $schoolAnnouncements = $this->getSchoolAnnouncements($schoolId, 'students_parents', 3);

        return array_merge($meta, compact(
            'studentProfile',
            'totalCourses',
            'totalAssignments',
            'gradesCount',
            'avgScore',
            'attendanceRate',
            'studentSchedules',
            'recentAssignments',
            'schoolAnnouncements'
        ));
    }

    /**
     * Build dashboard data for the Parent / Guardian (Wali Murid) role.
     *
     * Loads the parent's linked children, aggregates their grade counts and
     * average scores, lists recent grades, displays the first child's class
     * schedule, and fetches student/parent announcements.
     *
     * @param  int  $schoolId  Current school ID.
     * @param  int  $userId    Authenticated parent user ID.
     * @return array<string, mixed>
     */
    protected function buildParentDashboardData(int $schoolId, int $userId): array
    {
        $meta = $this->resolveSchoolMeta($schoolId);

        // Retrieve all student records linked to this parent account.
        $children = $this->safeMetric(fn () => auth()->user()
            ? auth()->user()->children()->with(['user', 'classroom'])->get()
            : collect([]), collect([]));
        $registeredChildren = $children->count();
        $childIds = $children->pluck('id')->filter()->values()->all();

        // Aggregate grade count and average score across all linked children.
        $totalGradesRecorded = (int) $this->safeMetric(fn () => !empty($childIds)
            ? ($this->tenantQuery('grades', $schoolId)?->whereIn('student_id', $childIds)->count() ?? 0)
            : 0);

        $avgChildScore = round((float) $this->safeMetric(fn () => !empty($childIds)
            ? ($this->tenantQuery('grades', $schoolId)?->whereIn('student_id', $childIds)->avg('final_score') ?? 0)
            : 0), 1);

        // Latest 6 grades recorded for the parent's children.
        $recentChildGrades = $this->safeMetric(function () use ($schoolId, $childIds) {
            if (empty($childIds) || !Schema::hasTable('grades')) {
                return collect([]);
            }
            $q = DB::table('grades')
                ->leftJoin('subjects', 'grades.subject_id', '=', 'subjects.id')
                ->leftJoin('students', 'grades.student_id', '=', 'students.id')
                ->leftJoin('users', 'students.user_id', '=', 'users.id')
                ->whereIn('grades.student_id', $childIds)
                ->select(
                    'grades.final_score',
                    'grades.predicate',
                    'subjects.name as subject_name',
                    'users.name as student_name'
                )
                ->orderByDesc('grades.id')
                ->limit(6);
            if ($schoolId > 0 && Schema::hasColumn('grades', 'school_id')) {
                $q->where('grades.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Fetch up to 5 schedule entries from the first child's classroom.
        $primaryClassroomId = $children->first()?->classroom_id;
        $childSchedules = $this->safeMetric(function () use ($schoolId, $primaryClassroomId) {
            if (!$primaryClassroomId || !Schema::hasTable('schedules')) {
                return collect([]);
            }
            $q = DB::table('schedules')
                ->leftJoin('subjects', 'schedules.subject_id', '=', 'subjects.id')
                ->leftJoin('teachers', 'schedules.teacher_id', '=', 'teachers.id')
                ->leftJoin('users', 'teachers.user_id', '=', 'users.id')
                ->where('schedules.classroom_id', $primaryClassroomId)
                ->select('schedules.day', 'schedules.start_time', 'schedules.end_time', 'subjects.name as subject_name', 'users.name as teacher_name')
                ->orderBy('schedules.start_time')
                ->limit(5);
            if ($schoolId > 0 && Schema::hasColumn('schedules', 'school_id')) {
                $q->where('schedules.school_id', $schoolId);
            }
            return $q->get();
        }, collect([]));

        // Fetch announcements intended for students and parents.
        $schoolAnnouncements = $this->getSchoolAnnouncements($schoolId, 'students_parents', 3);

        return array_merge($meta, compact(
            'children',
            'registeredChildren',
            'totalGradesRecorded',
            'avgChildScore',
            'recentChildGrades',
            'childSchedules',
            'schoolAnnouncements'
        ));
    }

    /**
     * Build the role-specific readiness checklist and 1-click quick actions
     * for PiySchool Community Edition roles.
     *
     * Returns a structured array containing checklist title, subtitle, progress
     * items (`label`, `done`, `route`), and optional quick-action buttons, or
     * `null` if the role has no dedicated checklist.
     *
     * @param  string    $role      Active user role name.
     * @param  int|null  $schoolId  Current school ID.
     * @param  int|null  $userId    Authenticated user ID.
     * @return array<string, mixed>|null
     */
    protected function buildRoleReadinessChecklist(string $role, ?int $schoolId, ?int $userId): ?array
    {
        // Safely resolve a named route with a fallback URL so missing modules never break the view.
        $safeRoute = static function (string $name, string $fallback = '/dashboard'): string {
            return Route::has($name) ? route($name) : url($fallback);
        };

        // Helper closure to check whether at least one matching row exists in a tenant-scoped table.
        $has = function (string $table, ?callable $filter = null) use ($schoolId): bool {
            return (int) $this->safeMetric(function () use ($table, $filter, $schoolId) {
                if (!Schema::hasTable($table)) {
                    return 0;
                }
                $q = DB::table($table);
                if ($schoolId && Schema::hasColumn($table, 'school_id')) {
                    $q->where('school_id', $schoolId);
                }
                if ($filter) {
                    $filter($q);
                }
                return $q->count();
            }) > 0;
        };

        // Check whether the current staff user has already recorded today's check-in.
        $hasStaffCheckinToday = $userId && $schoolId
            ? $has('staff_attendances', fn ($q) => $q->where('user_id', $userId)->whereDate('date', today()))
            : false;

        // School Admin readiness checklist.
        if ($role === 'Admin') {
            $schoolModel = $schoolId ? School::find($schoolId) : null;
            return [
                'title' => 'Checklist Kesiapan Admin Sekolah',
                'subtitle' => 'Lengkapi data pokok, kelas, guru, siswa, dan layanan sekolah agar seluruh portal siap digunakan.',
                'items' => [
                    ['label' => 'Logo, Kop & Profil Sekolah', 'done' => (bool) ($schoolModel && ($schoolModel->logo || $schoolModel->signature_path || $schoolModel->headmaster_name)), 'route' => $safeRoute('settings.index')],
                    ['label' => 'Daftar Kelas / Rombel', 'done' => $has('classrooms'), 'route' => $safeRoute('classrooms.index')],
                    ['label' => 'Data Dewan Guru Aktif', 'done' => $has('teachers'), 'route' => $safeRoute('teachers.index')],
                    ['label' => 'Data Siswa Terdaftar', 'done' => $has('students'), 'route' => $safeRoute('students.index')],
                    ['label' => 'Katalog Perpustakaan & Arsip', 'done' => $has('library_books') || $has('archive_documents'), 'route' => $safeRoute('library.books.index')],
                ],
                'show_quick_setup' => true,
            ];
        }

        // Academic Staff readiness checklist & quick actions.
        if (in_array($role, ['Akademik', 'Staf Akademik'], true)) {
            return [
                'title' => 'Checklist Kesiapan Staf Akademik',
                'subtitle' => 'Susun fondasi kurikulum, kelas, mata pelajaran, dan jadwal agar pembelajaran berjalan lancar.',
                'items' => [
                    ['label' => 'Tahun Ajaran & Semester', 'done' => $has('academic_years'), 'route' => $safeRoute('academic-years.index')],
                    ['label' => 'Daftar Kelas / Rombel', 'done' => $has('classrooms'), 'route' => $safeRoute('classrooms.index')],
                    ['label' => 'Daftar Mata Pelajaran', 'done' => $has('subjects'), 'route' => $safeRoute('subjects.index')],
                    ['label' => 'Jadwal Pelajaran Teratur', 'done' => $has('schedules'), 'route' => $safeRoute('schedules.index')],
                    ['label' => 'Data Siswa & Nilai E-Rapor', 'done' => $has('grades'), 'route' => $safeRoute('grades.index')],
                ],
                'quick_title' => 'Aksi Cepat 1-Klik Akademik',
                'quick_subtitle' => 'Tambah kelas baru (PAUD s.d. Kuliah), atur jadwal pelajaran, atau kelola mata pelajaran.',
                'quick_actions' => [
                    ['label' => '+ Tambah Kelas', 'route' => $safeRoute('classrooms.create', '/academic/classrooms/create')],
                    ['label' => 'Kelola Jadwal', 'route' => $safeRoute('schedules.index')],
                    ['label' => 'Mata Pelajaran', 'route' => $safeRoute('subjects.index')],
                ],
            ];
        }

        // Librarian readiness checklist & quick actions.
        if ($role === 'Pustakawan') {
            return [
                'title' => 'Checklist Kesiapan Perpustakaan',
                'subtitle' => 'Lengkapi kategori koleksi, katalog buku, dan sirkulasi peminjaman anggota sekolah.',
                'items' => [
                    ['label' => 'Kategori Buku Tersedia', 'done' => $has('library_categories'), 'route' => $safeRoute('library.categories.index')],
                    ['label' => 'Katalog Koleksi Buku', 'done' => $has('library_books'), 'route' => $safeRoute('library.books.index')],
                    ['label' => 'Transaksi Peminjaman', 'done' => $has('library_borrowings'), 'route' => $safeRoute('library.borrowings.index')],
                    ['label' => 'Data Anggota Siswa', 'done' => $has('students'), 'route' => $safeRoute('library.borrowings.index')],
                    ['label' => 'Presensi Check-In Hari Ini', 'done' => $hasStaffCheckinToday, 'route' => $safeRoute('dashboard')],
                ],
                'quick_title' => 'Aksi Cepat 1-Klik Perpustakaan',
                'quick_subtitle' => 'Kelola koleksi katalog buku atau catat sirkulasi pinjam-kembali siswa.',
                'quick_actions' => [
                    ['label' => 'Katalog Buku', 'route' => $safeRoute('library.books.index')],
                    ['label' => 'Sirkulasi Peminjaman', 'route' => $safeRoute('library.borrowings.index')],
                    ['label' => 'Kategori Buku', 'route' => $safeRoute('library.categories.index')],
                ],
            ];
        }

        // Archive Officer readiness checklist & quick actions.
        if ($role === 'Petugas Arsip') {
            return [
                'title' => 'Checklist Kesiapan Petugas Arsip & TU',
                'subtitle' => 'Tertibkan repositori berkas digital, agenda surat masuk dinas, dan nomor kendali surat keluar.',
                'items' => [
                    ['label' => 'Kategori Folder Arsip', 'done' => $has('archive_categories'), 'route' => $safeRoute('arsip.categories.index')],
                    ['label' => 'Dokumen Digital Terarsip', 'done' => $has('archive_documents'), 'route' => $safeRoute('arsip.documents.index')],
                    ['label' => 'Agenda Surat Masuk', 'done' => $has('incoming_mails'), 'route' => $safeRoute('arsip.incoming.index')],
                    ['label' => 'Agenda Surat Keluar', 'done' => $has('outgoing_mails'), 'route' => $safeRoute('arsip.outgoing.index')],
                    ['label' => 'Presensi Check-In Hari Ini', 'done' => $hasStaffCheckinToday, 'route' => $safeRoute('dashboard')],
                ],
                'quick_title' => 'Aksi Cepat 1-Klik E-Arsip TU',
                'quick_subtitle' => 'Unggah berkas akreditasi/SK atau catat agenda persuratan sekolah.',
                'quick_actions' => [
                    ['label' => '+ Unggah Dokumen', 'route' => $safeRoute('arsip.documents.create', '/arsip/documents')],
                    ['label' => '+ Surat Masuk', 'route' => $safeRoute('arsip.incoming.create', '/arsip/incoming')],
                    ['label' => '+ Surat Keluar', 'route' => $safeRoute('arsip.outgoing.create', '/arsip/outgoing')],
                ],
            ];
        }

        // Teacher readiness checklist & quick actions.
        if (in_array($role, ['Guru', 'Teacher'], true)) {
            return [
                'title' => 'Checklist Kesiapan Mengajar Guru',
                'subtitle' => 'Lakukan presensi harian, kelola kelas & materi ajar, buka token presensi 6 karakter, dan isi nilai E-Rapor.',
                'items' => [
                    ['label' => 'Presensi Check-In Hari Ini', 'done' => $hasStaffCheckinToday, 'route' => $safeRoute('dashboard')],
                    ['label' => 'Sesi Presensi Token Kelas', 'done' => $has('attendances'), 'route' => $safeRoute('attendances.index')],
                    ['label' => 'Kelas & Materi Ajar', 'done' => $has('courses') || $has('materials'), 'route' => $safeRoute('courses.index')],
                    ['label' => 'Jadwal Pelajaran Aktif', 'done' => $has('schedules'), 'route' => $safeRoute('schedules.index')],
                    ['label' => 'Input Nilai E-Rapor', 'done' => $has('grades'), 'route' => $safeRoute('grades.index')],
                ],
                'quick_title' => 'Aksi Cepat 1-Klik Guru',
                'quick_subtitle' => 'Langsung buka presensi token kelas, kelas ajar, atau input nilai E-Rapor.',
                'quick_actions' => [
                    ['label' => 'Presensi Kelas', 'route' => $safeRoute('attendances.index')],
                    ['label' => 'Kelas & Materi', 'route' => $safeRoute('courses.index')],
                    ['label' => 'Input Nilai Rapor', 'route' => $safeRoute('grades.index')],
                    ['label' => 'Cetak E-Rapor PDF', 'route' => $safeRoute('grades.report-cards')],
                ],
            ];
        }

        // Student learning checklist & quick actions.
        if (in_array($role, ['Siswa', 'Student'], true)) {
            $studentId = $userId ? $this->safeMetric(fn () => DB::table('students')->where('user_id', $userId)->value('id'), null) : null;
            return [
                'title' => 'Checklist Aktivitas Belajar Siswa',
                'subtitle' => 'Ikuti alur belajar harian: cek jadwal, absen token 6 karakter, pelajari materi, dan unduh E-Rapor.',
                'items' => [
                    ['label' => 'Profil & Kelas Terhubung', 'done' => (bool) $studentId, 'route' => $safeRoute('dashboard')],
                    ['label' => 'Presensi Token Tercatat', 'done' => $studentId ? $has('attendances', fn ($q) => $q->where('attendable_id', $studentId)) : false, 'route' => $safeRoute('attendances.student-portal')],
                    ['label' => 'Kelas & Materi Pelajaran', 'done' => $has('courses'), 'route' => $safeRoute('courses.index')],
                    ['label' => 'Nilai & E-Rapor Digital', 'done' => $studentId ? $has('grades', fn ($q) => $q->where('student_id', $studentId)) : false, 'route' => $safeRoute('grades.report-cards')],
                ],
                'quick_title' => 'Aksi Cepat 1-Klik Siswa',
                'quick_subtitle' => 'Absen menggunakan token 6 karakter, buka materi kelas, atau cetak E-Rapor PDF.',
                'quick_actions' => [
                    ['label' => 'Presensi Token', 'route' => $safeRoute('attendances.student-portal')],
                    ['label' => 'Kelas & Materi', 'route' => $safeRoute('courses.index')],
                    ['label' => 'E-Rapor PDF Saya', 'route' => $safeRoute('grades.report-cards')],
                ],
            ];
        }

        // Parent / Guardian monitoring checklist & quick actions.
        if ($role === 'Parent') {
            $childIds = $userId
                ? $this->safeMetric(fn () => DB::table('students')->where('parent_user_id', $userId)->pluck('id')->all(), [])
                : [];
            $hasChild = !empty($childIds);
            return [
                'title' => 'Checklist Pemantauan Wali Murid',
                'subtitle' => 'Pantau jadwal pelajaran, pengumuman sekolah, serta nilai dan E-Rapor PDF putra-putri Anda.',
                'items' => [
                    ['label' => 'Profil Anak Terhubung', 'done' => $hasChild, 'route' => $safeRoute('dashboard')],
                    ['label' => 'Jadwal Pelajaran Anak', 'done' => $has('schedules'), 'route' => $safeRoute('dashboard')],
                    ['label' => 'Nilai & E-Rapor Digital', 'done' => $hasChild && $has('grades', fn ($q) => $q->whereIn('student_id', $childIds)), 'route' => $safeRoute('grades.report-cards')],
                ],
                'quick_title' => 'Aksi Cepat 1-Klik Wali Murid',
                'quick_subtitle' => 'Lihat dan unduh E-Rapor resmi putra-putri Anda dalam format PDF.',
                'quick_actions' => [
                    ['label' => 'Lihat & Cetak E-Rapor Anak', 'route' => $safeRoute('grades.report-cards')],
                    ['label' => 'Edit Profil Akun', 'route' => $safeRoute('profile.edit')],
                ],
            ];
        }

        return null;
    }
}
