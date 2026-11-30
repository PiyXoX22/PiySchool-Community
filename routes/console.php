<?php

/**
 * Artisan Console Commands for PiySchool Community Edition.
 *
 * Defines scheduled/manual CLI commands including the default `inspire` quote
 * command and `attendance:auto-close` for closing expired class attendance sessions.
 */

use App\Modules\Academic\Models\Attendance;
use App\Modules\Academic\Models\AttendanceToken;
use App\Modules\Academic\Models\Course;
use App\Modules\Academic\Models\Schedule;
use App\Modules\Academic\Models\Student;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

// Built-in Laravel sample Artisan command that prints an inspiring quote to the console.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily attendance auto-close command: deactivates expired 6-character tokens and marks missing students absent.
Artisan::command('attendance:auto-close', function () {
    // Capture current date, weekday name (e.g. 'Monday'), time, and timestamp once for consistency.
    $today = now()->toDateString();
    $dayOfWeek = now()->format('l');
    $nowTime = now()->format('H:i:s');
    $nowTimestamp = now();

    /**
     * Deactivate an attendance token and bulk-insert 'absent' records for all students
     * in the token's classroom who do not yet have an attendance entry on $targetDate.
     *
     * @param AttendanceToken $token      Active token session to close.
     * @param string          $targetDate Attendance date in YYYY-MM-DD format.
     * @param string          $note       Explanation stored in the `notes` column for auto-absent rows.
     * @return int Number of absent attendance records inserted.
     */
    $bulkCloseCourseAttendance = function (AttendanceToken $token, string $targetDate, string $note) use ($nowTimestamp): int {
        // Mark the token inactive first so students can no longer submit it.
        $token->is_active = false;
        $token->save();

        // Bypass the global school scope because Artisan CLI commands run without a logged-in user session.
        $course = Course::withoutGlobalScope('school')->find($token->course_id);
        if (!$course || !$course->classroom_id) {
            return 0;
        }

        // Load all students currently assigned to the course's classroom.
        $students = Student::withoutGlobalScope('school')
            ->where('classroom_id', $course->classroom_id)
            ->get(['id', 'school_id']);

        if ($students->isEmpty()) {
            return 0;
        }

        $studentIds = $students->pluck('id')->all();

        // Find students who already checked in (or were marked sick/permission/present) on $targetDate.
        $existingStudentIds = Attendance::withoutGlobalScope('school')
            ->where('attendable_type', Student::class)
            ->whereIn('attendable_id', $studentIds)
            ->where('date', $targetDate)
            ->pluck('attendable_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Convert to a hash-map lookup (array_flip) for fast O(1) membership checks in the loop below.
        $existingLookup = array_flip($existingStudentIds);
        $fallbackSchoolId = $course->school_id ?? \App\Core\Models\School::value('id');

        $rowsToInsert = [];
        foreach ($students as $student) {
            if (isset($existingLookup[(int) $student->id])) {
                continue;
            }
            $rowsToInsert[] = [
                'uuid' => (string) Str::uuid(),
                'school_id' => $course->school_id ?? $student->school_id ?? $fallbackSchoolId,
                'attendable_type' => Student::class,
                'attendable_id' => $student->id,
                'date' => $targetDate,
                'status' => 'absent',
                'notes' => $note,
                'created_by' => null,
                'created_at' => $nowTimestamp,
                'updated_at' => $nowTimestamp,
            ];
        }

        // Insert missing absent rows in chunks of 500 to avoid exceeding SQL parameter limits.
        if (!empty($rowsToInsert)) {
            foreach (array_chunk($rowsToInsert, 500) as $chunk) {
                Attendance::withoutGlobalScope('school')->insert($chunk);
            }
        }

        return count($rowsToInsert);
    };

    // 1. Close any active tokens left open from previous days in batch.
    $pastActiveTokens = AttendanceToken::withoutGlobalScope('school')
        ->where('date', '<', $today)
        ->where('is_active', true)
        ->get();

    foreach ($pastActiveTokens as $token) {
        $bulkCloseCourseAttendance(
            $token,
            (string) $token->date,
            'Otomatis absen (alfa) harian karena sesi kelas ditutup sistem.'
        );
    }

    // 2. Close today's active tokens once the class schedule's end_time (or 18:00:00 fallback) has passed.
    $activeTokens = AttendanceToken::withoutGlobalScope('school')
        ->where('date', $today)
        ->where('is_active', true)
        ->get();

    foreach ($activeTokens as $token) {
        $course = Course::withoutGlobalScope('school')->find($token->course_id);
        if (!$course) {
            continue;
        }

        // Look up the latest scheduled end time for this classroom, subject, and weekday.
        $maxEndTime = Schedule::withoutGlobalScope('school')
            ->where('classroom_id', $course->classroom_id)
            ->where('subject_id', $course->subject_id)
            ->where('day', $dayOfWeek)
            ->max('end_time');

        // Fall back to 18:00:00 if no timetable entry exists for today.
        $shouldClose = $maxEndTime ? ($nowTime > $maxEndTime) : ($nowTime > '18:00:00');

        if ($shouldClose) {
            $bulkCloseCourseAttendance(
                $token,
                $today,
                'Otomatis absen (alfa) harian karena waktu jam pelajaran habis.'
            );
        }
    }
})->purpose('Auto-close expired class attendance sessions daily (bulk optimized)');
