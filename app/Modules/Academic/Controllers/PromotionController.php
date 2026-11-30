<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Student;
use App\Modules\Academic\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing student grade promotion and graduation statuses (Kenaikan Kelas & Kelulusan).
 *
 * Allows teachers, principals, and academic staff to record each student's promotion
 * decision while an Academic Year cycle is active.
 */
class PromotionController extends Controller implements HasMiddleware
{
    /**
     * Register controller middleware restricting promotion actions to authorized teaching and admin roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                // Verify the active user holds an authorized role.
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Teacher', 'Guru'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan kenaikan kelas dan kelulusan hanya untuk Guru dan Kepala Sekolah.');
                }
                return $next($request);
            }),
        ];
    }

    /**
     * Display the student promotion and graduation management table.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // The promotion cycle is locked in the UI if no active Academic Year exists.
        $activeYear = AcademicYear::where('status', 'active')->first();

        // Fetch paginated students ordered by classroom and student ID number (NIS).
        $students = Student::with('classroom')->orderBy('classroom_id')->orderBy('nis')->paginate(20)->withQueryString();

        return view('academic::promotions.index', compact('students', 'activeYear'));
    }

    /**
     * Save bulk student promotion and graduation statuses into the database.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // Ensure an active Academic Year exists before allowing promotion status updates.
        $activeYear = AcademicYear::where('status', 'active')->first();

        if (!$activeYear) {
            return redirect()->back()->with('error', 'PENOLAKAN AKSES: Siklus Tahun Akademik saat ini berstatus Tidak Aktif / Ditutup oleh Kepala Sekolah.');
        }

        // Retrieve submitted promotion statuses keyed by student ID (e.g. [student_id => 'Naik Kelas']).
        $promotions = $request->input('promotions', []); // Format: [student_id => 'Naik Kelas']

        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        // Update each student's promotion status only if the submitted value is in the allowed whitelist.
        foreach ($promotions as $student_id => $status) {
            if (in_array($status, ['Naik Kelas', 'Tinggal Kelas', 'Lulus', 'Belum Ditentukan'])) {
                $query = Student::where('id', $student_id);
                if ($schoolId) {
                    $query->where('school_id', $schoolId);
                }
                $query->update(['promotion_status' => $status]);
            }
        }

        return redirect()->route('promotions.index')->with('success', 'Rekapitulasi Kenaikan Kelas & Kelulusan berhasil diamankan ke dalam basis data.');
    }
}
