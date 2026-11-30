<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Course;
use App\Modules\Academic\Models\Assignment;
use App\Modules\Academic\Models\AssignmentSubmission;
use App\Modules\Academic\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing course assignments and grading student submissions.
 *
 * Allows teachers and admins to create, edit, and delete assignments within a course,
 * view student submission statuses, and record grades. Students can view assignments
 * for the classroom they belong to.
 */
class AssignmentController extends Controller implements HasMiddleware
{
    /**
     * Register role-based access middleware for assignment management actions.
     *
     * All methods except `index` are restricted to Teachers and School Admins.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            (new Middleware(function ($request, $next) {
                // Verify the current user has a teaching or administrative role.
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Teacher', 'Guru'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan dan penilaian tugas hanya dapat dilakukan oleh Guru.');
                }
                return $next($request);
            }))->except(['index']),
        ];
    }

    /**
     * Display all assignments belonging to a specific e-learning course.
     *
     * @param int|string $courseId
     * @return \Illuminate\View\View
     */
    public function index($courseId)
    {
        // Eager-load the course's subject and classroom for header context.
        $course = Course::with(['subject', 'classroom'])->findOrFail($courseId);

        // If the viewer is a student, ensure they are enrolled in this course's classroom.
        if (in_array(session('role'), ['Student', 'Siswa'])) {
            $student = Student::where('user_id', auth()->id() ?? session('user_id'))->first();
            if (!$student || $student->classroom_id !== $course->classroom_id) {
                abort(403, 'Akses ditolak. Anda tidak terdaftar di kelas untuk tugas ini.');
            }
        }

        // Retrieve assignments sorted chronologically by their due date.
        $assignments = Assignment::where('course_id', $courseId)->orderBy('due_date', 'asc')->get();

        return view('academic::assignments.index', compact('course', 'assignments'));
    }

    /**
     * Show the form for creating a new assignment inside a course.
     *
     * @param int|string $courseId
     * @return \Illuminate\View\View
     */
    public function create($courseId)
    {
        $course = Course::findOrFail($courseId);
        return view('academic::assignments.create', compact('course'));
    }

    /**
     * Validate and store a newly created assignment for a course.
     *
     * @param Request $request
     * @param int|string $courseId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, $courseId)
    {
        $course = Course::findOrFail($courseId);

        // Ensure teachers can only create assignments for courses they are assigned to teach.
        if (in_array(session('role'), ['Teacher', 'Guru'])) {
            $teacher = \App\Modules\Academic\Models\Teacher::where('user_id', auth()->id() ?? session('user_id'))->first();
            if (!$teacher || $course->teacher_id !== $teacher->id) {
                abort(403, 'Akses ditolak. Anda bukan guru pengampu untuk kelas ini.');
            }
        }

        // Validate assignment title, optional instructions, and due date.
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'required|date'
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'due_date.required' => 'Tenggat waktu wajib diisi.'
        ]);

        // Determine the tenant school ID from session, authenticated user, or course record.
        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? $course->school_id;

        // Create the assignment with a generated UUID.
        Assignment::create([
            'uuid' => (string) Str::uuid(),
            'school_id' => $schoolId,
            'course_id' => $courseId,
            'title' => $request->title,
            'description' => $request->description,
            'due_date' => $request->due_date
        ]);

        return redirect()->route('assignments.index', $courseId)->with('success', 'Tugas berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing assignment.
     *
     * @param int|string $courseId
     * @param int|string $id
     * @return \Illuminate\View\View
     */
    public function edit($courseId, $id)
    {
        // Scope the assignment query to the specified course to prevent cross-course tampering.
        $course = Course::findOrFail($courseId);
        $assignment = Assignment::where('id', $id)->where('course_id', $courseId)->firstOrFail();

        return view('academic::assignments.edit', compact('course', 'assignment'));
    }

    /**
     * Validate and update an existing assignment.
     *
     * @param Request $request
     * @param int|string $courseId
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $courseId, $id)
    {
        // Validate the updated assignment fields.
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'required|date'
        ], [
            'title.required' => 'Judul tugas wajib diisi.',
            'due_date.required' => 'Tenggat waktu wajib diisi.'
        ]);

        // Fetch the assignment scoped by course and update its details.
        $assignment = Assignment::where('id', $id)->where('course_id', $courseId)->firstOrFail();
        $assignment->update([
            'title' => $request->title,
            'description' => $request->description,
            'due_date' => $request->due_date
        ]);

        return redirect()->route('assignments.index', $courseId)->with('success', 'Tugas berhasil diperbarui.');
    }

    /**
     * Delete an assignment from a course.
     *
     * @param int|string $courseId
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($courseId, $id)
    {
        // Ensure the assignment belongs to the given course before deleting.
        $assignment = Assignment::where('id', $id)->where('course_id', $courseId)->firstOrFail();
        $assignment->delete();

        return redirect()->route('assignments.index', $courseId)->with('success', 'Tugas berhasil dihapus.');
    }

    /**
     * Display the submission list for a specific assignment across all students in the classroom.
     *
     * @param int|string $courseId
     * @param int|string $assignmentId
     * @return \Illuminate\View\View
     */
    public function submissions($courseId, $assignmentId)
    {
        $course = Course::with(['subject', 'classroom'])->findOrFail($courseId);
        $assignment = Assignment::where('id', $assignmentId)->where('course_id', $courseId)->firstOrFail();

        // Get all students in the classroom (paginated) so teachers can see both submitted and unsubmitted students.
        $students = Student::with('user')
            ->where('classroom_id', $course->classroom_id)
            ->paginate(15)->withQueryString();

        // Key existing submissions by student_id for O(1) lookup inside the Blade view.
        $submissions = AssignmentSubmission::where('assignment_id', $assignmentId)
            ->get()
            ->keyBy('student_id');

        return view('academic::assignments.submissions', compact('course', 'assignment', 'students', 'submissions'));
    }

    /**
     * Save or update a student's numeric grade for an assignment submission.
     *
     * @param Request $request
     * @param int|string $courseId
     * @param int|string $assignmentId
     * @param int|string $studentId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function gradeSubmission(Request $request, $courseId, $assignmentId, $studentId)
    {
        // Validate that the grade is a number between 0 and 100.
        $request->validate([
            'grade' => 'required|numeric|min:0|max:100'
        ], [
            'grade.required' => 'Nilai wajib diisi.',
            'grade.numeric' => 'Nilai harus berupa angka.'
        ]);

        // Enforce school isolation unless the user is a Super Admin.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $course = Course::where('id', $courseId)
            ->when(session('role') !== 'Super Admin', fn($q) => $q->where('school_id', $schoolId))
            ->firstOrFail();

        // Verify the assignment belongs to the resolved course.
        $assignment = Assignment::where('id', $assignmentId)
            ->where('course_id', $course->id)
            ->firstOrFail();

        // Verify the student belongs to the course's classroom and school.
        $student = Student::where('id', $studentId)
            ->where('classroom_id', $course->classroom_id)
            ->where('school_id', $schoolId)
            ->firstOrFail();

        /** @var \App\Modules\Academic\Models\AssignmentSubmission|null $submission */
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        if (!$submission) {
            $schoolId = session('school_id') ?? auth()->user()?->school_id ?? $course->school_id;
            // Teachers can create a submission record with a grade directly even if no file was uploaded online.
            AssignmentSubmission::create([
                'uuid' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'assignment_id' => $assignmentId,
                'student_id' => $studentId,
                'submitted_at' => now(),
                'grade' => $request->grade
            ]);
        } else {
            // Update the grade on the existing student submission.
            $submission->update([
                'grade' => $request->grade
            ]);
        }

        return redirect()->route('assignments.submissions', [$courseId, $assignmentId])->with('success', 'Nilai berhasil disimpan.');
    }
}
