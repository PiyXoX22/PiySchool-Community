<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\SemesterRequest;
use App\Modules\Academic\Services\SemesterService;
use App\Modules\Academic\Models\Semester;
use App\Modules\Academic\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Class SemesterController
 *
 * Manages CRUD operations for academic semesters (e.g., Ganjil / Genap) linked to academic years.
 * Delegates business logic and queries to SemesterService while enforcing role-based access
 * for write actions.
 */
class SemesterController extends Controller implements HasMiddleware
{
    /**
     * Service layer handling semester retrieval, creation, updates, and deletion.
     *
     * @var SemesterService
     */
    private $semesterService;

    /**
     * Define middleware for this controller.
     *
     * Creating, editing, and deleting semesters are restricted to administrative and academic roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            // Restrict write operations to authorized school management and academic roles.
            (new Middleware(function ($request, $next) {
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Owner', 'Yayasan'];
                // Verify authorization via active session role or assigned database roles.
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan semester hanya untuk Admin dan Akademik.');
                }
                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    /**
     * Inject the SemesterService dependency.
     *
     * @param SemesterService $semesterService Service responsible for semester operations.
     */
    public function __construct(SemesterService $semesterService)
    {
        $this->semesterService = $semesterService;
    }

    /**
     * Display a list of semesters with optional search and sorting.
     *
     * @param Request $request Incoming HTTP request containing optional search, sort, and direction inputs.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Extract search and sorting parameters from the request with sensible defaults.
        $search = $request->input('search');
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');

        // Retrieve filtered and sorted semesters from the service layer.
        $semesters = $this->semesterService->getAll($search, $sort, $direction);

        return view('academic::semesters.index', compact('semesters'));
    }

    /**
     * Show the form to create a new semester.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Load academic years in descending order so the latest year appears first.
        $academicYears = AcademicYear::orderByDesc('name')->get();
        return view('academic::semesters.create', compact('academicYears'));
    }

    /**
     * Validate and store a newly created semester.
     *
     * @param SemesterRequest $request Validated request containing semester data.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(SemesterRequest $request)
    {
        // Save the validated semester record using the service layer.
        $this->semesterService->create($request->validated());

        return redirect()->route('semesters.index')
            ->with('success', 'Semester berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing semester.
     *
     * @param int|string $id Primary key of the semester record.
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Find the requested semester (or return 404) and fetch academic years for selection.
        $semester = Semester::findOrFail($id);
        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('academic::semesters.edit', compact('semester', 'academicYears'));
    }

    /**
     * Validate and update an existing semester.
     *
     * @param SemesterRequest $request Validated request containing updated semester fields.
     * @param int|string $id Primary key of the semester to update.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(SemesterRequest $request, $id)
    {
        // Update the semester record via the service layer.
        $this->semesterService->update($id, $request->validated());

        return redirect()->route('semesters.index')
            ->with('success', 'Semester berhasil diperbarui.');
    }

    /**
     * Remove a semester from storage.
     *
     * @param int|string $id Primary key of the semester to delete.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Delete the semester and redirect to the index page with a flash message.
        $this->semesterService->delete($id);

        return redirect()->route('semesters.index')
            ->with('success', 'Semester berhasil dihapus.');
    }
}
