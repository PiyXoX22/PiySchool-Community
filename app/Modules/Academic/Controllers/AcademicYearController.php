<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\AcademicYearRequest;
use App\Modules\Academic\Services\AcademicYearService;
use App\Modules\Academic\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing Academic Years (Tahun Ajaran) in the Academic module.
 *
 * Handles listing, creating, editing, updating, and deleting academic year records.
 * Write operations are restricted to school administrators and academic staff via middleware.
 */
class AcademicYearController extends Controller implements HasMiddleware
{
    /**
     * Service layer instance for handling academic year business logic.
     *
     * @var AcademicYearService
     */
    private $academicYearService;

    /**
     * Define controller-level middleware for role-based access control.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            (new Middleware(function ($request, $next) {
                // Check the active session role or fall back to checking the user's assigned database roles.
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Owner', 'Yayasan'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());

                // Deny access with HTTP 403 if the user does not hold an authorized management role.
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan tahun akademik hanya untuk Admin dan Akademik.');
                }

                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    /**
     * Inject the AcademicYearService dependency into the controller.
     *
     * @param AcademicYearService $academicYearService
     */
    public function __construct(AcademicYearService $academicYearService)
    {
        $this->academicYearService = $academicYearService;
    }

    /**
     * Display a searchable and sortable list of academic years.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Read optional search keyword and sorting preferences from query parameters.
        $search = $request->input('search');
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');

        // Retrieve filtered and sorted academic years through the service layer.
        $academicYears = $this->academicYearService->getAll($search, $sort, $direction);

        return view('academic::academic_years.index', compact('academicYears'));
    }

    /**
     * Show the form for creating a new academic year.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('academic::academic_years.create');
    }

    /**
     * Validate and store a newly created academic year record.
     *
     * @param AcademicYearRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(AcademicYearRequest $request)
    {
        // Persist the validated academic year data using the service layer.
        $this->academicYearService->create($request->validated());

        // Redirect back to the index page with a success flash message.
        return redirect()->route('academic-years.index')
            ->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing academic year.
     *
     * @param int|string $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Look up the academic year or automatically return a 404 page if not found.
        $academicYear = AcademicYear::findOrFail($id);

        return view('academic::academic_years.edit', compact('academicYear'));
    }

    /**
     * Validate and update an existing academic year record.
     *
     * @param AcademicYearRequest $request
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(AcademicYearRequest $request, $id)
    {
        // Delegate the update logic (such as active year toggling) to the service layer.
        $this->academicYearService->update($id, $request->validated());

        return redirect()->route('academic-years.index')
            ->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    /**
     * Remove an academic year record from the database.
     *
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Delete the specified academic year via the service layer.
        $this->academicYearService->delete($id);

        return redirect()->route('academic-years.index')
            ->with('success', 'Tahun ajaran berhasil dihapus.');
    }
}
