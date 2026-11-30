<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\CourseRequest;
use App\Modules\Academic\Services\CourseService;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Teacher;
use Illuminate\Http\Request;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing E-Learning Courses (Kelas Pembelajaran) in the Academic module.
 *
 * Connects subjects, classrooms, and teachers into e-learning course spaces
 * where materials, assignments, and token-based attendance are hosted.
 */
class CourseController extends Controller implements HasMiddleware
{
    /**
     * Service layer instance for course CRUD and pagination queries.
     *
     * @var CourseService
     */
    protected CourseService $courseService;

    /**
     * Inject the CourseService dependency.
     *
     * @param CourseService $courseService
     */
    public function __construct(CourseService $courseService)
    {
        $this->courseService = $courseService;
    }

    /**
     * Register controller middleware restricting write operations to authorized roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                // Determine the active role and the currently invoked controller method.
                $role = session('role');
                $action = $request->route()->getActionMethod();

                // Restrict creation, editing, and deletion to admins and academic coordinators.
                if (in_array($action, ['create', 'store', 'edit', 'update', 'destroy'])) {
                    $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik'];
                    $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                    if (!$hasRole) {
                        abort(403, 'Aksi ini tidak diizinkan untuk peran Anda.');
                    }
                }

                return $next($request);
            }),
        ];
    }

    /**
     * Display a paginated, searchable, and sortable list of e-learning courses.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Retrieve paginated courses filtered by query parameters.
        $courses = $this->courseService->getAllPaginated(
            $request->get('search'),
            $request->get('sort', 'id'),
            $request->get('direction', 'asc')
        );

        return view('academic::courses.index', compact('courses'));
    }

    /**
     * Show the form for creating a new e-learning course.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Load subjects, classrooms, and active teachers for dropdown selection.
        $subjects = Subject::orderBy('name')->get();
        $classrooms = Classroom::orderBy('name')->get();
        $teachers = Teacher::with('user')->where('status', 'active')->get();

        return view('academic::courses.create', compact('subjects', 'classrooms', 'teachers'));
    }

    /**
     * Validate and store a newly created e-learning course.
     *
     * @param CourseRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(CourseRequest $request)
    {
        // Create the course record using validated request data.
        $this->courseService->create($request->validated());
        return redirect()->route('courses.index')->with('success', 'Kelas E-learning berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing e-learning course.
     *
     * @param int|string $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Load the course and dropdown options for subjects, classrooms, and active teachers.
        $course = $this->courseService->findById($id);
        $subjects = Subject::orderBy('name')->get();
        $classrooms = Classroom::orderBy('name')->get();
        $teachers = Teacher::with('user')->where('status', 'active')->get();

        return view('academic::courses.edit', compact('course', 'subjects', 'classrooms', 'teachers'));
    }

    /**
     * Validate and update an existing e-learning course.
     *
     * @param CourseRequest $request
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(CourseRequest $request, $id)
    {
        // Delegate course update logic to the service layer.
        $this->courseService->update($id, $request->validated());
        return redirect()->route('courses.index')->with('success', 'Kelas E-learning berhasil diperbarui.');
    }

    /**
     * Delete an e-learning course record.
     *
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Delete the course via the service layer.
        $this->courseService->delete($id);
        return redirect()->route('courses.index')->with('success', 'Kelas E-learning berhasil dihapus.');
    }
}
