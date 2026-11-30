<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\ScheduleRequest;
use App\Modules\Academic\Services\ScheduleService;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Class ScheduleController
 *
 * Manages CRUD operations for class lesson schedules (jadwal pelajaran) in the Academic module.
 * Coordinates with ScheduleService for persistence and loads related academic reference data
 * (academic years, semesters, classrooms, subjects, and active teachers) for schedule forms.
 */
class ScheduleController extends Controller implements HasMiddleware
{
    /**
     * Service layer handling schedule business logic and database queries.
     *
     * @var ScheduleService
     */
    protected ScheduleService $scheduleService;

    /**
     * Define route middleware attached to this controller.
     *
     * Viewing the schedule list (index) is open to authenticated users reaching the route,
     * while write operations (create, store, edit, update, destroy) are restricted to
     * authorized administrative and academic staff roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            // Restrict schedule creation, editing, and deletion to management and academic roles.
            (new Middleware(function ($request, $next) {
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Owner', 'Yayasan'];
                // Check either the active session role or the user's assigned database roles.
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan jadwal pelajaran hanya untuk Admin dan Akademik.');
                }
                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    /**
     * Inject the ScheduleService dependency via Laravel's service container.
     *
     * @param ScheduleService $scheduleService Service handling schedule operations.
     */
    public function __construct(ScheduleService $scheduleService)
    {
        $this->scheduleService = $scheduleService;
    }

    /**
     * Display a paginated, searchable, and sortable list of lesson schedules.
     *
     * @param Request $request Incoming HTTP request containing optional search, sort, and direction query params.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Fetch paginated schedules using query filters with defaults (sorted by day ascending).
        $schedules = $this->scheduleService->getAllPaginated(
            $request->get('search'),
            $request->get('sort', 'day'),
            $request->get('direction', 'asc')
        );

        return view('academic::schedules.index', compact('schedules'));
    }

    /**
     * Show the form for creating a new lesson schedule.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Load dropdown options needed to assign a schedule slot.
        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $semesters = Semester::with('academicYear')->get();
        $classrooms = Classroom::orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $teachers = Teacher::with('user')->where('status', 'active')->get();

        return view('academic::schedules.create', compact('academicYears', 'semesters', 'classrooms', 'subjects', 'teachers'));
    }

    /**
     * Validate and store a newly created lesson schedule.
     *
     * @param ScheduleRequest $request Validated form request containing schedule fields.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(ScheduleRequest $request)
    {
        // Persist the validated schedule data via the service layer.
        $this->scheduleService->create($request->validated());
        return redirect()->route('schedules.index')->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing lesson schedule.
     *
     * @param int|string $id Primary key or identifier of the schedule record.
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Retrieve the target schedule and all reference lists for the edit dropdowns.
        $schedule = $this->scheduleService->findById($id);
        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $semesters = Semester::with('academicYear')->get();
        $classrooms = Classroom::orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $teachers = Teacher::with('user')->where('status', 'active')->get();

        return view('academic::schedules.edit', compact('schedule', 'academicYears', 'semesters', 'classrooms', 'subjects', 'teachers'));
    }

    /**
     * Validate and update an existing lesson schedule.
     *
     * @param ScheduleRequest $request Validated form request containing updated schedule fields.
     * @param int|string $id Primary key or identifier of the schedule to update.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(ScheduleRequest $request, $id)
    {
        // Apply the validated changes to the existing schedule record.
        $this->scheduleService->update($id, $request->validated());
        return redirect()->route('schedules.index')->with('success', 'Jadwal pelajaran berhasil diperbarui.');
    }

    /**
     * Delete a lesson schedule from the database.
     *
     * @param int|string $id Primary key or identifier of the schedule to delete.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Remove the schedule record and redirect back with a confirmation message.
        $this->scheduleService->delete($id);
        return redirect()->route('schedules.index')->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }
}
