<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Attendance;
use App\Modules\Academic\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * Service class responsible for managing student attendance records.
 *
 * Handles fetching daily attendance lists per classroom and saving/updating
 * attendance statuses with optional WhatsApp notifications to parents.
 */
class AttendanceService
{
    /**
     * Retrieve all students in a classroom alongside their attendance records for a given date.
     *
     * @param int|string $classroomId The ID of the classroom to fetch students from.
     * @param string $date The target attendance date (e.g., 'Y-m-d').
     * @return array{students: \Illuminate\Database\Eloquent\Collection, attendances: \Illuminate\Database\Eloquent\Collection}
     */
    public function getAttendanceForClassroomAndDate($classroomId, $date)
    {
        // Load all students in the selected classroom along with their linked user profile
        $students = Student::with('user')
            ->where('classroom_id', $classroomId)
            ->get();

        // Fetch existing polymorphic attendance records for these students on the target date,
        // keyed by student ID (attendable_id) for quick O(1) lookup in the view
        $attendances = Attendance::where('attendable_type', Student::class)
            ->whereIn('attendable_id', $students->pluck('id'))
            ->where('date', $date)
            ->get()
            ->keyBy('attendable_id');

        return [
            'students' => $students,
            'attendances' => $attendances
        ];
    }

    /**
     * Save or update student attendance records for a specific date inside a database transaction.
     *
     * Validates that each student belongs to the current school (unless Super Admin),
     * persists the attendance status, and dispatches WhatsApp alerts when enabled.
     *
     * @param array<int|string, string> $attendanceData Map of student IDs to attendance statuses (e.g., 'present', 'absent', 'late', 'sick', 'permission').
     * @param string $date The attendance date string to record.
     * @return bool Returns true once all valid attendance records are saved.
     */
    public function saveAttendance(array $attendanceData, $date)
    {
        // Wrap all database writes in a transaction so partial updates are rolled back on failure
        return DB::transaction(function () use ($attendanceData, $date) {
            // Resolve the WhatsApp notification service and format the date for human-readable messages
            $waService = app(\App\Services\WhatsAppService::class);
            $formattedDate = \Carbon\Carbon::parse($date)->format('d F Y');

            // Determine the active school context and verify which submitted student IDs belong to it
            $schoolId = session('school_id') ?? auth()->user()?->school_id;
            $validStudentIds = Student::whereIn('id', array_keys($attendanceData))
                ->when(session('role') !== 'Super Admin' && $schoolId, function ($q) use ($schoolId) {
                    $q->where('school_id', $schoolId);
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($attendanceData as $studentId => $status) {
                // Skip any student ID that is invalid or belongs to a different school (tenant isolation check)
                if (!in_array((int) $studentId, $validStudentIds, true)) {
                    continue;
                }

                // Create a new attendance record or update the existing one for this student and date
                Attendance::updateOrCreate([
                        'attendable_type' => Student::class,
                        'attendable_id' => $studentId,
                        'date' => $date
                    ],
                    [
                        'school_id' => $schoolId,
                        'status' => $status,
                        'created_by' => session('user_id')
                    ]
                );

                // Send a WhatsApp notification to parents if the channel is enabled (disabled by default to prevent WhatsApp spam)
                if ($waService->isChannelEnabled('attendance_alerts') && in_array($status, ['absent', 'late', 'sick', 'permission'])) {
                    try {
                        // Load student with user, parent, and classroom relations to gather notification details
                        $student = Student::with(['user', 'parent', 'classroom'])->find($studentId);
                        if ($student) {
                            // Prefer the parent's phone number, falling back to the student's phone if unavailable
                            $parentPhone = $student->parent?->phone ?? $student->user?->phone;
                            if ($parentPhone) {
                                $waService->sendAttendanceAlert(
                                    to: $parentPhone,
                                    studentName: $student->user?->name ?? 'Siswa',
                                    className: $student->classroom?->name ?? '-',
                                    date: $formattedDate,
                                    status: $status
                                );
                            }
                        }
                    } catch (\Throwable $e) {
                        // Log WhatsApp delivery failures without rolling back the saved attendance record
                        \Illuminate\Support\Facades\Log::warning("Gagal mengirim WA presensi siswa: " . $e->getMessage());
                    }
                }
            }
            return true;
        });
    }
}
