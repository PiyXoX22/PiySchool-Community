<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\DepartmentRequest;
use App\Modules\Academic\Services\DepartmentService;
use App\Modules\Academic\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing Academic Departments / Majors (Jurusan) such as IPA, IPS, or RPL.
 *
 * Handles CRUD operations for departments while restricting write actions to
 * administrators and academic personnel.
 */
class DepartmentController extends Controller implements HasMiddleware
{
    /**
     * Service layer instance for department business operations.
     *
     * @var DepartmentService
     */
    private $departmentService;

    /**
     * Define controller-level middleware for role-based authorization.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            (new Middleware(function ($request, $next) {
                // Verify whether the current user has an allowed admin or academic role.
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Owner', 'Yayasan'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan data jurusan hanya untuk Admin dan Akademik.');
                }
                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    /**
     * Inject the DepartmentService dependency.
     *
     * @param DepartmentService $departmentService
     */
    public function __construct(DepartmentService $departmentService)
    {
        $this->departmentService = $departmentService;
    }

    /**
     * Display a searchable and sortable list of departments.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Extract optional search and sorting query parameters.
        $search = $request->input('search');
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');

        // Fetch departments using the service layer.
        $departments = $this->departmentService->getAll($search, $sort, $direction);

        return view('academic::departments.index', compact('departments'));
    }

    /**
     * Show the form for creating a new department.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('academic::departments.create');
    }

    /**
     * Validate and store a newly created department.
     *
     * @param DepartmentRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(DepartmentRequest $request)
    {
        // Save the validated department data via the service layer.
        $this->departmentService->create($request->validated());

        return redirect()->route('departments.index')
            ->with('success', 'Jurusan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing department.
     *
     * @param int|string $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Locate the department record or return 404 if it does not exist.
        $department = Department::findOrFail($id);

        return view('academic::departments.edit', compact('department'));
    }

    /**
     * Validate and update an existing department.
     *
     * @param DepartmentRequest $request
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(DepartmentRequest $request, $id)
    {
        // Delegate department update persistence to the service layer.
        $this->departmentService->update($id, $request->validated());

        return redirect()->route('departments.index')
            ->with('success', 'Jurusan berhasil diperbarui.');
    }

    /**
     * Delete a department record.
     *
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Delete the specified department via the service layer.
        $this->departmentService->delete($id);

        return redirect()->route('departments.index')
            ->with('success', 'Jurusan berhasil dihapus.');
    }
}
