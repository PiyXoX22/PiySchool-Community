<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\CurriculumRequest;
use App\Modules\Academic\Services\CurriculumService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing Curriculums (Kurikulum) in the Academic module.
 *
 * Provides paginated listing and CRUD actions for curriculum definitions
 * (e.g., Kurikulum Merdeka, K13), with write access limited to admins and academic staff.
 */
class CurriculumController extends Controller implements HasMiddleware
{
    /**
     * Service layer instance handling curriculum persistence and queries.
     *
     * @var CurriculumService
     */
    protected CurriculumService $curriculumService;

    /**
     * Define controller-level middleware restricting mutations to authorized roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            (new Middleware(function ($request, $next) {
                // Verify whether the user holds a permitted management role in session or database.
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Owner', 'Yayasan'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan kurikulum hanya untuk Admin dan Akademik.');
                }
                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    /**
     * Inject the CurriculumService dependency.
     *
     * @param CurriculumService $curriculumService
     */
    public function __construct(CurriculumService $curriculumService)
    {
        $this->curriculumService = $curriculumService;
    }

    /**
     * Display a paginated, searchable, and sortable list of curriculums.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Query paginated curriculums sorted by code ascending by default.
        $curriculums = $this->curriculumService->getAllPaginated(
            $request->get('search'),
            $request->get('sort', 'code'),
            $request->get('direction', 'asc')
        );

        return view('academic::curriculums.index', compact('curriculums'));
    }

    /**
     * Show the form for creating a new curriculum.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('academic::curriculums.create');
    }

    /**
     * Validate and store a newly created curriculum.
     *
     * @param CurriculumRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(CurriculumRequest $request)
    {
        // Persist validated curriculum fields via the service layer.
        $this->curriculumService->create($request->validated());
        return redirect()->route('curriculums.index')->with('success', 'Kurikulum berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing curriculum.
     *
     * @param int|string $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Retrieve the requested curriculum or fail if not found.
        $curriculum = $this->curriculumService->findById($id);
        return view('academic::curriculums.edit', compact('curriculum'));
    }

    /**
     * Validate and update an existing curriculum.
     *
     * @param CurriculumRequest $request
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(CurriculumRequest $request, $id)
    {
        // Update the curriculum record via the service layer.
        $this->curriculumService->update($id, $request->validated());
        return redirect()->route('curriculums.index')->with('success', 'Kurikulum berhasil diperbarui.');
    }

    /**
     * Delete a curriculum record.
     *
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Remove the curriculum record via the service layer.
        $this->curriculumService->delete($id);
        return redirect()->route('curriculums.index')->with('success', 'Kurikulum berhasil dihapus.');
    }
}
