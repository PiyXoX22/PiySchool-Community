<?php

namespace App\Modules\Academic\Controllers;

use App\Core\Models\School;
use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Course;
use App\Modules\Academic\Models\Grade;
use App\Modules\Academic\Models\Semester;
use App\Modules\Academic\Models\Student;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Teacher;
use App\Modules\Academic\Services\GradeService;
use Barryvdh\DomPDF\Facade\Pdf as DomPDF;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing student academic grades and E-Report Cards (E-Rapor).
 *
 * Supports grade entry by teachers/staff (scoped to taught/homeroom classes for teachers),
 * audit logging when overriding locked semesters, and PDF report card viewing/downloading
 * for staff, students, and parents.
 */
class GradeController extends Controller implements HasMiddleware
{
    /**
     * Service layer instance for querying and saving student grades.
     *
     * @var GradeService
     */
    protected GradeService $gradeService;

    /**
     * Define controller-level middleware for role-based access control.
     *
     * Students and Parents are permitted only on the `reportCards` and `printReportCard` actions.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                $role = session('role') ?? auth()->user()?->roles->first()?->name;
                $allowed = ['Kepala Sekolah', 'Admin', 'Akademik', 'Guru', 'Teacher', 'Student', 'Siswa', 'Parent', 'Wali', 'Orang Tua'];
                $hasRole = in_array($role, $allowed, true)
                    || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());

                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan nilai rapor hanya dapat diakses oleh pihak yang berwenang.');
                }

                // Students and Parents may only access the E-Report Card list and PDF print views for themselves/their children.
                if (in_array($role, ['Student', 'Siswa', 'Parent', 'Wali', 'Orang Tua'], true)) {
                    $action = $request->route()->getActionMethod();
                    if (!in_array($action, ['reportCards', 'printReportCard'], true)) {
                        abort(403, 'Akses ditolak.');
                    }
                }

                return $next($request);
            }),
        ];
    }

    /**
     * Inject the GradeService dependency.
     *
     * @param GradeService $gradeService
     */
    public function __construct(GradeService $gradeService)
    {
        $this->gradeService = $gradeService;
    }

    /**
     * Display the filter selection screen for entering or viewing class grades.
     *
     * When logged in as a teacher, classrooms and subjects are scoped to those
     * they teach or serve as homeroom teacher for.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $role = session('role');
        $isTeacher = in_array($role, ['Teacher', 'Guru'], true);

        if ($isTeacher) {
            // Restrict filter dropdowns to classrooms and subjects assigned to this teacher.
            $teacher = Teacher::where('user_id', session('user_id'))->first();
            if ($teacher) {
                $taughtClassroomIds = Course::where('teacher_id', $teacher->id)->pluck('classroom_id');
                $homeroomClassroomIds = Classroom::where('homeroom_teacher_id', $teacher->id)->pluck('id');
                $classroomIds = $taughtClassroomIds->merge($homeroomClassroomIds)->unique()->filter();

                $taughtSubjectIds = Course::where('teacher_id', $teacher->id)->pluck('subject_id')->unique()->filter();

                $classrooms = Classroom::when($classroomIds->isNotEmpty(), function ($q) use ($classroomIds) {
                    $q->whereIn('id', $classroomIds);
                })->orderBy('name', 'asc')->get();

                $subjects = Subject::when($taughtSubjectIds->isNotEmpty(), function ($q) use ($taughtSubjectIds) {
                    $q->whereIn('id', $taughtSubjectIds);
                })->orderBy('name', 'asc')->get();
            } else {
                // Fall back to all classrooms and subjects if no teacher profile is linked.
                $classrooms = Classroom::orderBy('name', 'asc')->get();
                $subjects = Subject::orderBy('name', 'asc')->get();
            }
        } else {
            // Admin and academic staff can select any classroom and subject.
            $classrooms = Classroom::orderBy('name', 'asc')->get();
            $subjects = Subject::orderBy('name', 'asc')->get();
        }

        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $semesters = Semester::orderBy('name', 'asc')->get();

        return view('academic::grades.index', compact('classrooms', 'subjects', 'academicYears', 'semesters'));
    }

    /**
     * Display the grade input sheet for a chosen classroom, subject, academic year, and semester.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function manage(Request $request)
    {
        // Validate that all four registry filter parameters exist in the database.
        $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'subject_id' => 'required|exists:subjects,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:semesters,id',
        ]);

        $classroomId = $request->classroom_id;
        $subjectId = $request->subject_id;
        $academicYearId = $request->academic_year_id;
        $semesterId = $request->semester_id;

        // Load reference models for display in the grade sheet header.
        $classroom = Classroom::findOrFail($classroomId);
        $subject = Subject::findOrFail($subjectId);
        $academicYear = AcademicYear::findOrFail($academicYearId);
        $semester = Semester::findOrFail($semesterId);

        // Fetch student roster and existing grades via the service layer.
        $data = $this->gradeService->getGradesForRegistry($classroomId, $subjectId, $academicYearId, $semesterId);
        $students = $data['students'];
        $grades = $data['grades'];

        return view('academic::grades.manage', compact(
            'classroom',
            'subject',
            'academicYear',
            'semester',
            'students',
            'grades'
        ));
    }

    /**
     * Validate, authorize, audit, and store student grades for a subject and semester.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // Validate grade input payload (knowledge and skill scores must be 0-100).
        $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'subject_id' => 'required|exists:subjects,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'semester_id' => 'required|exists:semesters,id',
            'grades' => 'required|array',
            'grades.*.score_knowledge' => 'nullable|numeric|min:0|max:100',
            'grades.*.score_skill' => 'nullable|numeric|min:0|max:100',
            'grades.*.notes' => 'nullable|string',
        ]);

        $classroom = Classroom::findOrFail($request->classroom_id);
        $semester = Semester::findOrFail($request->semester_id);

        // Authorize via GradePolicy (checks teacher assignment and semester lock rules).
        $this->authorize('manageForClass', [Grade::class, $classroom, (int) $request->subject_id, $semester]);

        // Record a warning audit log whenever an authorized user overrides a locked semester.
        if ((bool) ($semester->is_locked ?? false)) {
            app(\App\Core\Security\SecurityAuditService::class)->logSensitiveMutation(
                action: 'grade.locked_semester_override',
                user: auth()->user(),
                resource: $semester,
                metadata: ['classroom_id' => $classroom->id, 'subject_id' => (int) $request->subject_id],
                severity: 'warning'
            );
        }

        // Persist all student grades through the grade service.
        $this->gradeService->saveGrades(
            $request->input('grades'),
            $request->subject_id,
            $request->academic_year_id,
            $request->semester_id
        );

        return redirect()->route('grades.manage', [
            'classroom_id' => $request->classroom_id,
            'subject_id' => $request->subject_id,
            'academic_year_id' => $request->academic_year_id,
            'semester_id' => $request->semester_id,
        ])->with('success', 'Nilai rapor berhasil disimpan.');
    }

    /**
     * Display the E-Report Card directory page.
     *
     * Supports Staff/Teachers filtering by classroom, Students viewing their own
     * report card, and Parents viewing report cards for their linked children.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function reportCards(Request $request)
    {
        $role = session('role') ?? auth()->user()?->roles->first()?->name;
        $userId = (int) (session('user_id') ?? auth()->id());

        $academicYears = AcademicYear::orderBy('id', 'desc')->get();
        $semesters = Semester::orderBy('id', 'asc')->get();

        // Default to the requested period, or fall back to the active academic year and semester.
        $selectedYearId = $request->academic_year_id ?? $academicYears->firstWhere('status', 'active')?->id ?? $academicYears->first()?->id;
        $selectedSemesterId = $request->semester_id ?? $semesters->firstWhere('status', 'active')?->id ?? $semesters->first()?->id;

        $isStudent = in_array($role, ['Student', 'Siswa'], true);
        $isParent = in_array($role, ['Parent', 'Wali', 'Orang Tua'], true);
        $isPortalView = $isStudent || $isParent;

        // Classroom filter is only shown to staff/teachers, not in student/parent portal mode.
        $classrooms = $isPortalView ? collect() : Classroom::orderBy('name', 'asc')->get();
        $selectedClassroomId = $isPortalView ? null : ($request->classroom_id ?? $classrooms->first()?->id);

        // Fetch the appropriate set of students based on the viewer's role.
        if ($isStudent) {
            $students = Student::with(['user', 'classroom'])
                ->where('user_id', $userId)
                ->get();
        } elseif ($isParent) {
            $students = Student::with(['user', 'classroom'])
                ->where('parent_user_id', $userId)
                ->orderBy('nis', 'asc')
                ->get();
        } elseif ($selectedClassroomId) {
            $students = Student::with(['user', 'classroom'])
                ->where('classroom_id', $selectedClassroomId)
                ->orderBy('nis', 'asc')
                ->get();
        } else {
            $students = collect();
        }

        return view('academic::grades.report_cards', compact(
            'classrooms',
            'academicYears',
            'semesters',
            'selectedClassroomId',
            'selectedYearId',
            'selectedSemesterId',
            'students',
            'isPortalView'
        ));
    }

    /**
     * Generate and stream or download the official student E-Report Card as a PDF.
     *
     * @param Request $request
     * @param int|string $studentId
     * @return \Illuminate\Http\Response
     */
    public function printReportCard(Request $request, $studentId)
    {
        // Load student along with user, homeroom teacher, and grade level metadata.
        $student = Student::with(['user', 'classroom.homeroomTeacher.user', 'classroom.gradeLevel'])->findOrFail($studentId);

        // Authorize report card access via GradePolicy (allows staff, homeroom/subject teacher, the student, or their parent).
        $this->authorize('printReportCard', [Grade::class, $student]);

        // Resolve academic year and semester from query params or fall back to active/latest records.
        $academicYearId = $request->query('academic_year_id');
        $semesterId = $request->query('semester_id');

        $academicYear = $academicYearId
            ? AcademicYear::find($academicYearId)
            : (AcademicYear::where('status', 'active')->first() ?? AcademicYear::latest('id')->first());
        $semester = $semesterId
            ? Semester::find($semesterId)
            : (Semester::where('status', 'active')->first() ?? Semester::first());

        // Resolve school metadata for the PDF header and signature block.
        $schoolId = $student->school_id ?? session('school_id');
        $school = $schoolId ? School::find($schoolId) : School::first();

        // Fetch all subject grades for this student filtered by academic year and semester.
        $grades = Grade::with('subject')
            ->where('student_id', $student->id)
            ->when($academicYear, fn ($q) => $q->where('academic_year_id', $academicYear->id))
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->get();

        // Aggregate attendance counts across both English and Indonesian status conventions.
        $attendancesSummary = [
            'sakit' => $student->attendances()->whereIn('status', ['sick', 'sakit'])->count(),
            'izin' => $student->attendances()->whereIn('status', ['permission', 'izin'])->count(),
            'alpha' => $student->attendances()->whereIn('status', ['absent', 'alpha', 'alpa'])->count(),
            'hadir' => $student->attendances()->whereIn('status', ['present', 'hadir'])->count(),
            'terlambat' => $student->attendances()->whereIn('status', ['late', 'terlambat'])->count(),
        ];

        // Render the A4 portrait PDF report card using DomPDF.
        $pdf = DomPDF::loadView('exports.student_report_card_pdf', compact(
            'student',
            'school',
            'academicYear',
            'semester',
            'grades',
            'attendancesSummary'
        ))->setPaper('a4', 'portrait');

        // Sanitize the student's name for a safe download filename.
        $cleanStudentName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $student->user->name ?? 'Siswa');
        $fileName = "E-Rapor_{$student->nis}_{$cleanStudentName}.pdf";

        // Trigger file download if `?download=1` is passed; otherwise stream inline in the browser.
        if ($request->query('download') == '1') {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }
}
