<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\StaffAttendance;
use App\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

/**
 * Class StaffAttendanceController
 *
 * Manages daily attendance for teachers and school staff members.
 * Supports viewing daily attendance summaries, batch attendance recording by school management,
 * and self-service check-in for individual employees.
 */
class StaffAttendanceController extends Controller implements HasMiddleware
{
    /**
     * Define middleware for staff attendance routes.
     *
     * Restricts access to internal school employees and management roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Tata Usaha', 'Teacher', 'Guru', 'Keuangan', 'Pustakawan', 'Petugas Arsip', 'Operator Simaset', 'Operator PPDB', 'Akademik', 'Owner', 'Yayasan'];
                // Allow access if the session role or any attached user role matches the employee list.
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());

                if (!$hasRole) {
                    abort(403, 'Akses presensi pegawai ditolak.');
                }
                return $next($request);
            }),
        ];
    }

    /**
     * Display the Teacher & Staff Attendance Dashboard for a selected date.
     *
     * Loads all active staff members in the school, matches their attendance records
     * for the target date, and computes daily summary counts per status.
     *
     * @param Request $request Incoming HTTP request with an optional 'date' parameter (defaults to today).
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $role = session('role');
        $date = $request->get('date', date('Y-m-d'));
        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        // Define all staff and teacher roles that should appear on the attendance sheet.
        $employeeRoles = [
            'Teacher', 'Guru', 'Admin', 'Keuangan', 'Petugas Arsip', 
            'Pustakawan', 'Operator Simaset', 'Operator PPDB', 'Tata Usaha', 'Kepala Sekolah'
        ];

        // Fetch active employees (excluding the default system super-admin email) scoped to the school.
        $users = User::whereHas('roles', function ($q) use ($employeeRoles) {
            $q->whereIn('name', $employeeRoles);
        })
        ->where('status', 'active')
        ->whereNotIn('email', ['admin@admin.com'])
        ->when($schoolId && $role !== 'Super Admin', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })
        ->with('roles')
        ->orderBy('name')
        ->get();

        // Fetch existing attendance records for these employees on the selected date, indexed by user_id.
        $attendances = StaffAttendance::where('date', $date)
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->keyBy('user_id');

        // Calculate daily attendance statistics across all status categories.
        $summary = [
            'total' => $users->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'sick' => $attendances->where('status', 'sick')->count(),
            'permission' => $attendances->where('status', 'permission')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
        ];
        // Compute how many active employees do not yet have an attendance entry for this date.
        $summary['unrecorded'] = max(0, $summary['total'] - $attendances->count());

        return view('academic::staff_attendances.index', compact('users', 'attendances', 'date', 'summary', 'role'));
    }

    /**
     * Save or update batch staff attendance submitted by School Management (Admin / Principal).
     *
     * @param Request $request HTTP request containing date, attendance statuses keyed by user ID, and optional notes/check-in times.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeBatch(Request $request)
    {
        // Only management roles are allowed to record attendance in bulk for other staff.
        $role = session('role');
        if (!in_array($role, ['Kepala Sekolah', 'Admin', 'Tata Usaha', 'Super Admin', 'Owner', 'Yayasan'])) {
            abort(403, 'Hanya Manajemen Sekolah yang dapat mengisi presensi masal pegawai.');
        }

        // Validate the date, status map, and optional per-user notes array.
        $request->validate([
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*' => 'required|in:present,late,sick,permission,absent',
            'notes' => 'nullable|array',
        ]);

        $date = $request->date;
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $recorderId = session('user_id') ?? auth()->id();

        // Verify that all submitted user IDs belong to the current school (unless Super Admin).
        $validUserIds = User::whereIn('id', array_keys($request->attendance))
            ->when($role !== 'Super Admin', fn($q) => $q->where('school_id', $schoolId))
            ->pluck('id')
            ->toArray();

        // Wrap all batch updates in a database transaction for atomicity.
        DB::transaction(function () use ($request, $date, $schoolId, $recorderId, $validUserIds) {
            foreach ($request->attendance as $userId => $status) {
                // Skip any user ID that does not belong to the authorized school scope.
                if (!in_array($userId, $validUserIds)) {
                    continue;
                }
                // Record check-in time only for 'present' or 'late' statuses; clear it otherwise.
                StaffAttendance::updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'user_id' => $userId,
                        'date' => $date,
                    ],
                    [
                        'status' => $status,
                        'check_in_time' => in_array($status, ['present', 'late']) ? ($request->input("check_in.{$userId}") ?: date('H:i:s')) : null,
                        'notes' => $request->input("notes.{$userId}"),
                        'recorded_by' => $recorderId,
                        'method' => 'manual',
                    ]
                );
            }
        });

        return back()->with('success', 'Presensi guru & karyawan tanggal ' . date('d F Y', strtotime($date)) . ' berhasil disimpan.');
    }

    /**
     * Record a self-service check-in for the currently logged-in teacher or staff member.
     *
     * Automatically marks the employee as 'late' if checked in after 07:15:00, or 'present' otherwise,
     * and prevents duplicate check-ins on the same day.
     *
     * @param Request $request Incoming HTTP request (used to capture client IP address).
     * @return \Illuminate\Http\RedirectResponse
     */
    public function selfCheckIn(Request $request)
    {
        $userId = session('user_id') ?? auth()->id();
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $today = date('Y-m-d');
        $currentTime = date('H:i:s');

        // Determine tardiness using the 07:15:00 check-in cutoff threshold.
        $isLate = strtotime($currentTime) > strtotime('07:15:00');
        $status = $isLate ? 'late' : 'present';

        // Check if the employee has already recorded a check-in time for today.
        $att = StaffAttendance::where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->where('date', $today)
            ->first();

        if ($att && $att->check_in_time) {
            return back()->with('error', 'Anda sudah melakukan absen masuk hari ini pada pukul ' . $att->check_in_time);
        }

        // Create or update today's attendance entry with self-check-in metadata.
        StaffAttendance::updateOrCreate(
            [
                'school_id' => $schoolId,
                'user_id' => $userId,
                'date' => $today,
            ],
            [
                'status' => $status,
                'check_in_time' => $currentTime,
                'ip_address' => $request->ip(),
                'method' => 'selfie',
                'recorded_by' => $userId,
            ]
        );

        // Build an informative confirmation message showing whether the check-in was on time or late.
        $msg = $isLate 
            ? 'Presensi mandiri berhasil tercatat: Terlambat pada pukul ' . $currentTime
            : 'Presensi mandiri berhasil tercatat: Hadir Tepat Waktu pada pukul ' . $currentTime;

        return back()->with('success', $msg);
    }
}
