<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\ClassroomRequest;
use App\Modules\Academic\Services\ClassroomService;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Department;
use App\Modules\Academic\Models\GradeLevel;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing Classrooms (Rombongan Belajar / Kelas) in the Academic module.
 *
 * Provides CRUD endpoints for school classrooms, associating them with departments
 * and standardized grade levels. Write operations are guarded by role middleware.
 */
class ClassroomController extends Controller implements HasMiddleware
{
    /**
     * Service layer instance for classroom operations.
     *
     * @var ClassroomService
     */
    private $classroomService;

    /**
     * Register role-based access middleware for classroom modification actions.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            (new Middleware(function ($request, $next) {
                // Allow only authorized admin, academic, or administrative staff roles.
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Tata Usaha', 'Owner', 'Yayasan'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan data kelas hanya untuk Admin dan Staf Akademik.');
                }
                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    /**
     * Inject the ClassroomService dependency.
     *
     * @param ClassroomService $classroomService
     */
    public function __construct(ClassroomService $classroomService)
    {
        $this->classroomService = $classroomService;
    }

    /**
     * Display a searchable and sortable list of classrooms.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Read filtering and sorting query parameters with sensible defaults.
        $search = $request->input('search');
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');

        // Fetch paginated or filtered classrooms through the service layer.
        $classrooms = $this->classroomService->getAll($search, $sort, $direction);

        return view('academic::classrooms.index', compact('classrooms'));
    }

    /**
     * Show the form for creating a new classroom.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Load departments and ensure standard grade levels exist for the current school.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $departments = Department::orderBy('name')->get();
        $groupedGradeLevels = GradeLevel::ensureStandardLevelsForSchool($schoolId ? (int) $schoolId : null);
        $gradeLevels = collect($groupedGradeLevels)->flatten(1);

        return view('academic::classrooms.create', compact('departments', 'gradeLevels', 'groupedGradeLevels'));
    }

    /**
     * Validate and store a newly created classroom.
     *
     * @param ClassroomRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(ClassroomRequest $request)
    {
        // Save the validated classroom fields via the service layer.
        $this->classroomService->create($request->validated());

        return redirect()->route('classrooms.index')
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing classroom.
     *
     * @param int|string $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Fetch the target classroom along with reference lists for departments and grade levels.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $classroom = Classroom::findOrFail($id);
        $departments = Department::orderBy('name')->get();
        $groupedGradeLevels = GradeLevel::ensureStandardLevelsForSchool($schoolId ? (int) $schoolId : null);
        $gradeLevels = collect($groupedGradeLevels)->flatten(1);

        return view('academic::classrooms.edit', compact('classroom', 'departments', 'gradeLevels', 'groupedGradeLevels'));
    }

    /**
     * Validate and update an existing classroom.
     *
     * @param ClassroomRequest $request
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(ClassroomRequest $request, $id)
    {
        // Delegate update persistence to the service layer.
        $this->classroomService->update($id, $request->validated());

        return redirect()->route('classrooms.index')
            ->with('success', 'Kelas berhasil diperbarui.');
    }

    /**
     * Delete a classroom record.
     *
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Remove the classroom using the service layer.
        $this->classroomService->delete($id);

        return redirect()->route('classrooms.index')
            ->with('success', 'Kelas berhasil dihapus.');
    }
}
