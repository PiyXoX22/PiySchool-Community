<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Teacher;
use App\Modules\Academic\Models\TeacherEvaluation;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Class TeacherEvaluationController
 *
 * Manages teacher performance evaluation and coaching notes (catatan evaluasi kinerja guru).
 * Provides a self-service portal view for teachers to read and acknowledge published evaluations,
 * as well as a management view for principals, admins, and foundation leadership to filter and create evaluations.
 */
class TeacherEvaluationController extends Controller implements HasMiddleware
{
    /**
     * Define middleware protecting all evaluation routes.
     *
     * Only school leadership, admins, and teachers can access evaluation records.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Principal', 'Admin', 'Teacher', 'Guru', 'Owner', 'Yayasan'];
                // Verify authorization via active session role or user's assigned database roles.
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());

                if (!$hasRole) {
                    abort(403, 'Akses catatan evaluasi kinerja guru ditolak.');
                }
                return $next($request);
            }),
        ];
    }

    /**
     * Display teacher evaluation notes based on the viewer's role.
     *
     * - If logged in as a Teacher: displays published evaluation notes belonging to that teacher.
     * - If logged in as Principal/Admin/Foundation: displays filterable evaluation history across all teachers.
     *
     * @param Request $request Incoming HTTP request with optional teacher_id, type, and search filters.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $role = session('role');
        $userId = session('user_id') ?? auth()->id();

        // Teacher portal view: show only non-draft evaluations addressed to the authenticated teacher.
        if (in_array($role, ['Teacher', 'Guru'])) {
            $teacher = Teacher::where('user_id', $userId)->first();
            if (!$teacher) {
                // Return an empty collection gracefully if the user has no linked teacher profile yet.
                return view('academic::evaluations.teacher_portal', [
                    'evaluations' => collect([]),
                    'teacher' => null
                ]);
            }

            $evaluations = TeacherEvaluation::with('evaluator')
                ->where('teacher_id', $teacher->id)
                ->where('status', '!=', 'draft')
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            return view('academic::evaluations.teacher_portal', compact('evaluations', 'teacher'));
        }

        // Principal / Admin / Foundation view: query all evaluations with optional filters.
        $query = TeacherEvaluation::with(['teacher.user', 'evaluator'])->orderBy('created_at', 'desc');

        // Filter by specific teacher when selected.
        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }
        // Filter by evaluation category (e.g., pembinaan, teguran, apresiasi).
        if ($request->filled('type')) {
            $query->where('evaluation_type', $request->type);
        }
        // Filter by evaluation title or teacher name.
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhereHas('teacher.user', function ($tq) use ($search) {
                      $tq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Paginate results while preserving active filter query parameters.
        $evaluations = $query->paginate(10)->withQueryString();
        $teachers = Teacher::with('user')->where('status', 'active')->get();

        return view('academic::evaluations.index', compact('evaluations', 'teachers'));
    }

    /**
     * Show the form for creating a new teacher performance evaluation note.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Restrict creation form access strictly to principal and leadership roles.
        $role = session('role');
        if (!in_array($role, ['Kepala Sekolah', 'Principal', 'Super Admin', 'Admin', 'Owner', 'Yayasan'])) {
            abort(403, 'Hanya Kepala Sekolah dan Pimpinan yang berhak memberikan catatan evaluasi guru.');
        }

        // Load active teachers for the evaluation target dropdown.
        $teachers = Teacher::with('user')->where('status', 'active')->get();

        return view('academic::evaluations.create', compact('teachers'));
    }

    /**
     * Validate and publish a new teacher evaluation or coaching note.
     *
     * @param Request $request Incoming HTTP request containing evaluation details, rating, and action plan.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // Ensure only principal and management roles can submit evaluations.
        $role = session('role');
        if (!in_array($role, ['Kepala Sekolah', 'Principal', 'Super Admin', 'Admin', 'Owner', 'Yayasan'])) {
            abort(403, 'Hanya Kepala Sekolah dan Pimpinan yang berhak memberikan catatan evaluasi guru.');
        }

        // Validate all evaluation fields, including allowed evaluation types and 1-5 star rating.
        $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'title' => 'required|string|max:255',
            'evaluation_type' => 'required|in:pembinaan,kinerja_buruk,teguran,evaluasi_rutin,apresiasi',
            'rating' => 'nullable|integer|between:1,5',
            'academic_year' => 'nullable|string|max:20',
            'semester' => 'nullable|string|max:20',
            'notes' => 'required|string',
            'action_plan' => 'nullable|string',
        ]);

        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        // Verify that the target teacher belongs to the same school (unless Super Admin).
        $targetTeacher = Teacher::where('id', $request->teacher_id)
            ->when($role !== 'Super Admin', fn($q) => $q->where('school_id', $schoolId))
            ->firstOrFail();

        // Publish the evaluation immediately so the target teacher can view it in their portal.
        TeacherEvaluation::create([
            'school_id' => $schoolId,
            'teacher_id' => $request->teacher_id,
            'evaluated_by' => session('user_id') ?? auth()->id(),
            'title' => $request->title,
            'evaluation_type' => $request->evaluation_type,
            'rating' => $request->rating,
            'academic_year' => $request->academic_year ?? date('Y'),
            'semester' => $request->semester ?? 'Ganjil',
            'notes' => $request->notes,
            'action_plan' => $request->action_plan,
            'status' => 'published',
        ]);

        return redirect()->route('teacher-evaluations.index')
            ->with('success', 'Catatan evaluasi kinerja guru berhasil diterbitkan dan langsung dapat dibaca oleh guru bersangkutan.');
    }

    /**
     * Allow a teacher to confirm/acknowledge that they have read an evaluation note.
     *
     * @param string $uuid Public UUID of the TeacherEvaluation record to acknowledge.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function acknowledge($uuid)
    {
        $userId = session('user_id') ?? auth()->id();
        // Resolve the currently logged-in teacher profile.
        $teacher = Teacher::where('user_id', $userId)->firstOrFail();

        // Scope the lookup by both UUID and teacher_id so teachers can only acknowledge their own notes.
        $eval = TeacherEvaluation::where('uuid', $uuid)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        // Mark the evaluation as acknowledged and record the timestamp.
        $eval->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
        ]);

        return back()->with('success', 'Anda telah membaca dan mengonfirmasi catatan pembinaan kinerja dari Kepala Sekolah.');
    }
}
