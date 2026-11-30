<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Services\AttendanceService;
use Illuminate\Http\Request;

use App\Modules\Academic\Models\Course;
use App\Modules\Academic\Models\AttendanceToken;
use App\Modules\Academic\Models\Student;
use App\Modules\Academic\Models\Attendance;
use Illuminate\Support\Str;

/**
 * Controller for managing daily classroom attendance and token-based e-learning check-ins.
 *
 * Supports manual roll-call attendance by teachers/staff, generating and closing
 * attendance session tokens with automatic WhatsApp absence notifications,
 * and a dedicated student self-check-in portal.
 */
class AttendanceController extends Controller
{
    /**
     * Service responsible for retrieving and persisting daily attendance records.
     *
     * @var AttendanceService
     */
    protected AttendanceService $attendanceService;

    /**
     * Inject the AttendanceService dependency.
     *
     * @param AttendanceService $attendanceService
     */
    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Display the classroom selection list for attendance management.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Load all classrooms sorted alphabetically for easy selection.
        $classrooms = Classroom::orderBy('name', 'asc')->get();
        return view('academic::attendances.index', compact('classrooms'));
    }

    /**
     * Show the daily attendance management sheet for a specific classroom and date.
     *
     * @param Request $request
     * @param int|string $classroomId
     * @return \Illuminate\View\View
     */
    public function manage(Request $request, $classroomId)
    {
        // Verify that only teachers or authorized academic staff can access manual roll-call.
        $role = session('role') ?? auth()->user()?->roles?->first()?->name;
        if (!in_array($role, ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Teacher', 'Guru'])) {
            abort(403, 'Akses ditolak. Presensi harian kelas hanya dapat dikelola oleh Guru atau Staf Akademik.');
        }

        // Run the auto-close console command silently so expired token sessions are finalized first.
        try {
            \Illuminate\Support\Facades\Artisan::call('attendance:auto-close');
        } catch (\Exception $e) {
        }

        // Resolve the classroom and target date (defaults to today).
        $classroom = Classroom::findOrFail($classroomId);
        $date = $request->input('date', date('Y-m-d'));

        // Fetch the student roster and their existing attendance statuses for the chosen date.
        $data = $this->attendanceService->getAttendanceForClassroomAndDate($classroomId, $date);
        $students = $data['students'];
        $attendances = $data['attendances'];

        return view('academic::attendances.manage', compact('classroom', 'date', 'students', 'attendances'));
    }

    /**
     * Save or update daily attendance statuses for students in a classroom.
     *
     * @param Request $request
     * @param int|string $classroomId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, $classroomId)
    {
        // Authorize only teachers and academic staff to submit attendance records.
        $role = session('role') ?? auth()->user()?->roles?->first()?->name;
        if (!in_array($role, ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Teacher', 'Guru'])) {
            abort(403, 'Akses ditolak. Presensi harian kelas hanya dapat dikelola oleh Guru atau Staf Akademik.');
        }

        // Validate the date and ensure every student entry uses a valid attendance status.
        $request->validate([
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*' => 'required|in:present,late,sick,permission,absent'
        ]);

        $date = $request->input('date');
        $attendanceData = $request->input('attendance');

        // Persist all student attendance records via the service layer.
        $this->attendanceService->saveAttendance($attendanceData, $date);

        return redirect()->route('attendances.manage', ['classroom' => $classroomId, 'date' => $date])
            ->with('success', 'Data kehadiran berhasil disimpan.');
    }

    /**
     * Open a token-based attendance session for a course on the current date.
     *
     * Generates a random 6-character uppercase token so students in the classroom
     * can check in from their Student Portal.
     *
     * @param Request $request
     * @param int|string $courseId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function openAttendance(Request $request, $courseId)
    {
        // Authorize teachers and administrative roles to open a course attendance session.
        $role = session('role') ?? auth()->user()?->roles?->first()?->name;
        $allowed = ['Teacher', 'Guru', 'Super Admin', 'Kepala Sekolah', 'Admin', 'Admin Utama', 'Akademik', 'Tata Usaha', 'Owner', 'Yayasan'];
        if (!in_array($role, $allowed)) {
            abort(403, 'Akses ditolak.');
        }

        $course = Course::with('classroom')->findOrFail($courseId);

        // Ensure a teacher belongs to the same school as the course.
        if (in_array($role, ['Teacher', 'Guru'])) {
            $teacher = \App\Modules\Academic\Models\Teacher::where('user_id', auth()->id() ?? session('user_id'))->first();
            if ($teacher && $teacher->school_id && $course->school_id && $teacher->school_id != $course->school_id) {
                abort(403, 'Akses ditolak. Anda bukan pengajar di sekolah ini.');
            }
        }

        // Generate a 6-character alphanumeric token for today's session.
        $tokenStr = strtoupper(Str::random(6));

        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? $course->school_id;

        // Create or re-activate today's attendance token for this course.
        AttendanceToken::updateOrCreate(
            [
                'course_id' => $course->id,
                'date' => date('Y-m-d'),
            ],
            [
                'school_id' => $schoolId,
                'token' => $tokenStr,
                'is_active' => true
            ]
        );

        return redirect()->back()->with('success', 'Sesi presensi hari ini berhasil dibuka! Kode Token Anda adalah: ' . $tokenStr);
    }

    /**
     * Allow a student to check in for today by submitting an active course attendance token.
     *
     * @param Request $request
     * @param int|string $courseId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function submitAttendanceToken(Request $request, $courseId)
    {
        // Restrict token submission strictly to student accounts.
        $role = session('role') ?? auth()->user()?->roles?->first()?->name;
        if (!in_array($role, ['Student', 'Siswa'])) {
            abort(403, 'Akses ditolak. Fitur ini hanya untuk siswa.');
        }

        // Validate that a token string was entered.
        $request->validate([
            'token' => 'required|string|max:10'
        ]);

        // Load the course and the authenticated student profile.
        $course = Course::findOrFail($courseId);
        $userId = session('user_id') ?? auth()->id();
        $student = Student::where('user_id', $userId)->firstOrFail();

        // Prevent students from checking into courses outside their assigned classroom.
        if ($course->classroom_id && $student->classroom_id !== $course->classroom_id) {
            abort(403, 'Akses ditolak. Anda tidak terdaftar di kelas untuk mata pelajaran ini.');
        }

        // Look up an active token matching the course, today's date, and the submitted code.
        $activeToken = AttendanceToken::where('course_id', $course->id)
            ->where('date', date('Y-m-d'))
            ->where('token', strtoupper($request->token))
            ->where('is_active', true)
            ->first();

        if (!$activeToken) {
            return redirect()->back()->with('error', 'Token presensi salah, expired, atau kelas belum dibuka oleh Guru.');
        }

        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? $student->school_id ?? \App\Core\Models\School::first()?->id;

        // Save or update today's attendance record as "present".
        Attendance::updateOrCreate(
            [
                'attendable_type' => Student::class,
                'attendable_id' => $student->id,
                'date' => date('Y-m-d')
            ],
            [
                'school_id' => $schoolId,
                'status' => 'present',
                'created_by' => $userId
            ]
        );

        return redirect()->back()->with('success', 'Presensi Anda berhasil dicatat! Selamat belajar.');
    }

    /**
     * Close an active course attendance session, mark missing students as absent, and notify parents.
     *
     * @param Request $request
     * @param int|string $courseId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function closeAttendance(Request $request, $courseId)
    {
        // Authorize teachers and administrative roles to close a course attendance session.
        $role = session('role') ?? auth()->user()?->roles?->first()?->name;
        $allowed = ['Teacher', 'Guru', 'Super Admin', 'Kepala Sekolah', 'Admin', 'Admin Utama', 'Akademik', 'Tata Usaha', 'Owner', 'Yayasan'];
        if (!in_array($role, $allowed)) {
            abort(403, 'Akses ditolak.');
        }

        $course = Course::with('classroom')->findOrFail($courseId);

        // Verify the teacher belongs to the same school as the course.
        if (in_array($role, ['Teacher', 'Guru'])) {
            $teacher = \App\Modules\Academic\Models\Teacher::where('user_id', auth()->id() ?? session('user_id'))->first();
            if ($teacher && $teacher->school_id && $course->school_id && $teacher->school_id != $course->school_id) {
                abort(403, 'Akses ditolak. Anda bukan pengajar di sekolah ini.');
            }
        }

        // Deactivate today's attendance token so no further student check-ins are accepted.
        $activeToken = AttendanceToken::where('course_id', $course->id)
            ->where('date', date('Y-m-d'))
            ->first();

        if ($activeToken) {
            $activeToken->is_active = false;
            $activeToken->save();
        }

        // Retrieve all students enrolled in the course's classroom.
        $students = Student::where('classroom_id', $course->classroom_id)->get();

        foreach ($students as $student) {
            // Check whether the student already has an attendance record for today.
            $hasAttendance = Attendance::where('attendable_type', Student::class)
                ->where('attendable_id', $student->id)
                ->where('date', date('Y-m-d'))
                ->exists();

            if (!$hasAttendance) {
                $schoolId = session('school_id') ?? auth()->user()?->school_id ?? $course->school_id ?? $student->school_id ?? \App\Core\Models\School::first()?->id;

                // Automatically record an absent ("alpha") entry for students who have not checked in.
                Attendance::create([
                    'uuid' => (string) Str::uuid(),
                    'school_id' => $schoolId,
                    'attendable_type' => Student::class,
                    'attendable_id' => $student->id,
                    'date' => date('Y-m-d'),
                    'status' => 'absent',
                    'notes' => 'Otomatis absen (alfa) karena sesi kelas ditutup oleh Guru.',
                    'created_by' => session('user_id') ?? auth()->id()
                ]);

                // Send a WhatsApp absence alert to the student's parent (or fallback to student phone).
                try {
                    $student->load(['user', 'parent']);
                    $phone = $student->parent?->phone ?? $student->user?->phone;
                    if ($phone) {
                        app(\App\Services\WhatsAppService::class)->sendAttendanceAlert(
                            to: $phone,
                            studentName: $student->user?->name ?? 'Siswa',
                            className: $course->classroom?->name ?? '-',
                            date: date('d F Y'),
                            status: 'absent'
                        );
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("Gagal mengirim WA alfa siswa: " . $e->getMessage());
                }
            }
        }

        return redirect()->back()->with('success', 'Sesi presensi untuk kelas ini berhasil ditutup. Siswa yang belum absen otomatis dicatat Alpha dan notifikasi WA dikirim.');
    }

    /**
     * Render the student attendance portal displaying today's schedule, active tokens, and status.
     *
     * Staff/teachers visiting this route are redirected to the attendance management page.
     *
     * @param Request $request
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function studentPortal(Request $request)
    {
        // Only students may view the portal; redirect staff to the admin/teacher attendance index.
        $role = session('role') ?? auth()->user()?->roles?->first()?->name;
        if (!in_array($role, ['Student', 'Siswa'])) {
            if (in_array($role, ['Admin', 'Super Admin', 'Kepala Sekolah', 'Teacher', 'Guru', 'Akademik'])) {
                return redirect()->route('attendances.index')->with('info', 'Halaman tersebut adalah Portal Khusus Siswa. Anda dialihkan ke Manajemen Presensi.');
            }
            abort(403, 'Akses ditolak. Fitur ini hanya untuk siswa.');
        }

        // Trigger auto-close for expired sessions before showing active attendance tokens.
        try {
            \Illuminate\Support\Facades\Artisan::call('attendance:auto-close');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Auto-close attendance warning: " . $e->getMessage());
        }

        // Load the current student's profile along with classroom and user relationships.
        $userId = session('user_id') ?? auth()->id();
        $student = Student::with(['classroom', 'user'])->where('user_id', $userId)->first();

        // Render an empty-state portal view if the student has not been assigned to a classroom yet.
        if (!$student || !$student->classroom_id) {
            $courses = collect();
            $schedules = collect();
            $attendance = null;

            return view('academic::attendances.student_portal', [
                'student' => $student ?: (object) ['user' => auth()->user(), 'classroom' => null],
                'courses' => $courses,
                'schedules' => $schedules,
                'attendance' => $attendance,
                'noClassroom' => true
            ]);
        }

        // Get all courses and any active attendance tokens for the student's classroom.
        $courses = Course::with(['subject', 'teacher.user', 'activeAttendanceToken'])
            ->where('classroom_id', $student->classroom_id)
            ->get();

        // Load today's class schedule grouped by subject ID.
        $dayOfWeek = date('l');
        $schedules = \App\Modules\Academic\Models\Schedule::where('classroom_id', $student->classroom_id)
            ->where('day', $dayOfWeek)
            ->get()
            ->groupBy('subject_id');

        // Check whether the student already has a recorded attendance entry for today.
        $attendance = Attendance::where('attendable_type', Student::class)
            ->where('attendable_id', $student->id)
            ->where('date', date('Y-m-d'))
            ->first();

        return view('academic::attendances.student_portal', compact('student', 'courses', 'schedules', 'attendance'));
    }
}
