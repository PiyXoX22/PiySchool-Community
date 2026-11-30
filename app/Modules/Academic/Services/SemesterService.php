<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Semester;
use Illuminate\Support\Facades\DB;

/**
 * Service class responsible for managing academic semesters.
 *
 * Handles searching, pagination, CRUD operations, and ensures that activating
 * a semester deactivates previous active semesters and resets attendance data.
 */
class SemesterService
{
    /**
     * Retrieve a paginated list of semesters with optional search and sorting.
     *
     * @param string|null $search Optional keyword matching semester name or academic year name.
     * @param string $sort Column name to sort by (whitelist-validated: 'name', 'status', 'academic_year_id').
     * @param string $direction Sort order direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated collection of Semester models.
     */
    public function getAll($search = null, $sort = 'name', $direction = 'asc')
    {
        // Eager load the parent academicYear relation to prevent N+1 queries
        $query = Semester::with('academicYear');

        // Filter by semester name or its associated academic year name
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('academicYear', function ($ayQuery) use ($search) {
                        $ayQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Whitelist sort column and direction
        $allowedSort = ['name', 'status', 'academic_year_id'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'name';
        $direction = in_array($direction, ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 semesters per page
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Create a new semester inside a database transaction.
     *
     * When created with status 'active', deactivates other active semesters and
     * clears school attendance records and QR tokens for the new term.
     *
     * @param array<string, mixed> $data Validated semester attributes.
     * @return \App\Modules\Academic\Models\Semester The newly created semester model.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Resolve school context from input, session, or authenticated user
            $schoolId = $data['school_id'] ?? session('school_id') ?? auth()->user()?->school_id;
            $data['school_id'] = $schoolId;

            if ($data['status'] === 'active') {
                // Ensure only one semester is active at a time
                Semester::where('status', 'active')->update(['status' => 'inactive']);

                // Reset attendance data when active semester shifts
                if ($schoolId) {
                    DB::table('attendances')->where('school_id', $schoolId)->delete();
                    DB::table('attendance_tokens')->where('school_id', $schoolId)->delete();
                } else {
                    DB::table('attendances')->delete();
                    DB::table('attendance_tokens')->delete();
                }
            }
            return Semester::create($data);
        });
    }

    /**
     * Update an existing semester inside a database transaction.
     *
     * When transitioning a semester to 'active', deactivates other active semesters
     * and resets attendance records and tokens for the school.
     *
     * @param int|string $id The primary key ID of the semester to update.
     * @param array<string, mixed> $data Validated attributes to update.
     * @return \App\Modules\Academic\Models\Semester The updated semester model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the semester is not found.
     */
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $semester = Semester::findOrFail($id);
            $schoolId = session('school_id') ?? auth()->user()?->school_id ?? $semester->school_id;

            // Only trigger semester-shift cleanup when changing status from non-active to active
            if ($data['status'] === 'active' && $semester->status !== 'active') {
                Semester::where('status', 'active')->update(['status' => 'inactive']);

                // Reset attendance data when active semester shifts
                if ($schoolId) {
                    DB::table('attendances')->where('school_id', $schoolId)->delete();
                    DB::table('attendance_tokens')->where('school_id', $schoolId)->delete();
                } else {
                    DB::table('attendances')->delete();
                    DB::table('attendance_tokens')->delete();
                }
            }

            $semester->update($data);
            return $semester;
        });
    }

    /**
     * Delete a semester record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the semester to delete.
     * @return bool Returns true after deletion succeeds.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the semester is not found.
     */
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $semester = Semester::findOrFail($id);
            $semester->delete();
            return true;
        });
    }
}
