<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Schedule;
use Illuminate\Support\Facades\DB;

/**
 * Service class responsible for managing class lesson schedules.
 *
 * Handles searching, sorting, pagination, day-name normalization (Indonesian to English),
 * and transactional CRUD operations for schedules.
 */
class ScheduleService
{
    /**
     * Retrieve a paginated list of lesson schedules with optional search and sorting.
     *
     * @param string|null $search Optional keyword matching classroom name, subject name/code, teacher name, or day.
     * @param string $sort Column name to sort by (whitelist-validated: 'day', 'start_time', 'end_time').
     * @param string $direction Sort order direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated collection of Schedule models.
     */
    public function getAllPaginated(?string $search = null, string $sort = 'day', string $direction = 'asc')
    {
        // Eager load related academic context and teaching entities to avoid N+1 queries
        $query = Schedule::with(['academicYear', 'semester', 'classroom', 'subject', 'teacher.user']);

        // Apply search across classroom, subject, teacher's user name, and day of week
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('classroom', function ($roomQuery) use ($search) {
                    $roomQuery->where('name', 'like', "%{$search}%");
                })
                    ->orWhereHas('subject', function ($subjQuery) use ($search) {
                        $subjQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('teacher.user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhere('day', 'like', "%{$search}%");
            });
        }

        // Whitelist sort column and normalize direction
        $allowedSort = ['day', 'start_time', 'end_time'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'day';
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 schedules per page
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Find a specific schedule by its ID with all related models eager-loaded.
     *
     * @param int|string $id The primary key ID of the schedule.
     * @return \App\Modules\Academic\Models\Schedule The matched schedule model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the schedule is not found.
     */
    public function findById($id): Schedule
    {
        return Schedule::with(['academicYear', 'semester', 'classroom', 'subject', 'teacher.user'])->findOrFail($id);
    }

    /**
     * Normalize Indonesian day names (e.g., 'Senin') to canonical English day names (e.g., 'Monday').
     *
     * @param array<string, mixed> $data Input data array that may contain a 'day' key.
     * @return array<string, mixed> The data array with 'day' normalized if applicable.
     */
    protected function normalizeDay(array $data): array
    {
        if (isset($data['day'])) {
            $map = [
                'senin' => 'Monday',
                'selasa' => 'Tuesday',
                'rabu' => 'Wednesday',
                'kamis' => 'Thursday',
                'jumat' => 'Friday',
                'jum\'at' => 'Friday',
                'sabtu' => 'Saturday',
                'minggu' => 'Sunday'
            ];
            $lower = strtolower(trim($data['day']));
            if (isset($map[$lower])) {
                $data['day'] = $map[$lower];
            }
        }
        return $data;
    }

    /**
     * Create a new schedule record inside a database transaction.
     *
     * @param array<string, mixed> $data Validated schedule attributes.
     * @return \App\Modules\Academic\Models\Schedule The newly created schedule model.
     */
    public function create(array $data): Schedule
    {
        return DB::transaction(function () use ($data) {
            // Normalize day name and attach the current school context
            $data = $this->normalizeDay($data);
            $data['school_id'] = $data['school_id'] ?? session('school_id') ?? auth()->user()?->school_id;
            return Schedule::create($data);
        });
    }

    /**
     * Update an existing schedule record inside a database transaction.
     *
     * @param int|string $id The primary key ID of the schedule to update.
     * @param array<string, mixed> $data Validated attributes to update.
     * @return \App\Modules\Academic\Models\Schedule The updated schedule model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the schedule is not found.
     */
    public function update($id, array $data): Schedule
    {
        return DB::transaction(function () use ($id, $data) {
            // Normalize day name before updating the existing schedule
            $data = $this->normalizeDay($data);
            $schedule = $this->findById($id);
            $schedule->update($data);
            return $schedule;
        });
    }

    /**
     * Delete a schedule record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the schedule to delete.
     * @return bool True if deletion succeeded, false otherwise.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the schedule is not found.
     */
    public function delete($id): bool
    {
        return DB::transaction(function () use ($id) {
            $schedule = $this->findById($id);
            return $schedule->delete();
        });
    }
}
