<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\SubjectRequest;
use App\Modules\Academic\Services\SubjectService;
use App\Modules\Academic\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Class SubjectController
 *
 * Manages CRUD operations for school subjects (mata pelajaran) in the Academic module.
 * Delegates query filtering and persistence to SubjectService while restricting write
 * operations to administrative and academic roles.
 */
class SubjectController extends Controller implements HasMiddleware
{
    /**
     * Service layer handling subject retrieval, creation, updating, and deletion.
     *
     * @var SubjectService
     */
    private $subjectService;

    /**
     * Define route middleware attached to this controller.
     *
     * Write operations (create, store, edit, update, destroy) are restricted to
     * administrative and academic management roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            // Guard mutating endpoints against unauthorized user roles.
            (new Middleware(function ($request, $next) {
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Owner', 'Yayasan'];
                // Verify either the session role or any attached user role is permitted.
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan data mata pelajaran hanya untuk Admin dan Akademik.');
                }
                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    /**
     * Inject the SubjectService dependency.
     *
     * @param SubjectService $subjectService Service responsible for subject operations.
     */
    public function __construct(SubjectService $subjectService)
    {
        $this->subjectService = $subjectService;
    }

    /**
     * Display a searchable and sortable list of subjects.
     *
     * @param Request $request Incoming HTTP request with optional search, sort, and direction inputs.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Read filter and sort parameters with default alphabetical ordering by subject name.
        $search = $request->input('search');
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');

        // Retrieve matching subjects through the service layer.
        $subjects = $this->subjectService->getAll($search, $sort, $direction);

        return view('academic::subjects.index', compact('subjects'));
    }

    /**
     * Show the form for creating a new subject.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('academic::subjects.create');
    }

    /**
     * Validate and store a newly created subject.
     *
     * @param SubjectRequest $request Validated form request containing subject code and name.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(SubjectRequest $request)
    {
        // Persist the validated subject record.
        $this->subjectService->create($request->validated());

        return redirect()->route('subjects.index')
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing subject.
     *
     * @param int|string $id Primary key of the subject record.
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Fetch the subject or abort with 404 if not found.
        $subject = Subject::findOrFail($id);

        return view('academic::subjects.edit', compact('subject'));
    }

    /**
     * Validate and update an existing subject.
     *
     * @param SubjectRequest $request Validated request containing updated subject attributes.
     * @param int|string $id Primary key of the subject to update.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(SubjectRequest $request, $id)
    {
        // Apply validated changes via the service layer.
        $this->subjectService->update($id, $request->validated());

        return redirect()->route('subjects.index')
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    /**
     * Delete a subject record from the database.
     *
     * @param int|string $id Primary key of the subject to delete.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Remove the subject and redirect back to the subject list.
        $this->subjectService->delete($id);

        return redirect()->route('subjects.index')
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }
}
