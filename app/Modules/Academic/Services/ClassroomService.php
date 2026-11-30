<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Classroom;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service class responsible for managing school classrooms.
 *
 * Handles searching, sorting, pagination, creation, updates, and deletion
 * of classroom records along with their department and grade level relationships.
 */
class ClassroomService
{
    /**
     * Retrieve a paginated list of classrooms with optional search and sorting.
     *
     * @param string|null $search Optional keyword to filter by classroom name, department, or grade level.
     * @param string $sort Column name to sort by (whitelist-validated: 'name', 'department_id', 'grade_level_id').
     * @param string $direction Sort order direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated collection of Classroom models.
     */
    public function getAll($search = null, $sort = 'name', $direction = 'asc')
    {
        // Eager load department and gradeLevel relationships to prevent N+1 query issues
        $query = Classroom::with(['department', 'gradeLevel']);

        // Apply search filters across classroom name, department name/code, and grade level name/level
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('department', function ($deptQuery) use ($search) {
                        $deptQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('code', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('gradeLevel', function ($glQuery) use ($search) {
                        $glQuery->where('name', 'like', '%' . $search . '%')
                            ->orWhere('level', 'like', '%' . $search . '%');
                    });
            });
        }

        // Whitelist sort column and direction to guard against SQL injection
        $allowedSort = ['name', 'department_id', 'grade_level_id'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'name';
        $direction = in_array($direction, ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 classrooms per page
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Create a new classroom record inside a database transaction.
     *
     * @param array<string, mixed> $data Validated classroom attributes.
     * @return \App\Modules\Academic\Models\Classroom The newly created classroom instance.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Generate a unique UUID and enforce tenant isolation by attaching the authenticated user's school ID
            $data['uuid'] = (string) Str::uuid();
            $data['school_id'] = auth()->user()->school_id; // V-003 SECURITY PATCH
            return Classroom::create($data);
        });
    }

    /**
     * Update an existing classroom record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the classroom to update.
     * @param array<string, mixed> $data Validated attributes to update.
     * @return \App\Modules\Academic\Models\Classroom The updated classroom model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the classroom does not exist.
     */
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            // Find the classroom or throw a 404 ModelNotFoundException, then apply updates
            $classroom = Classroom::findOrFail($id);
            $classroom->update($data);
            return $classroom;
        });
    }

    /**
     * Delete a classroom record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the classroom to delete.
     * @return bool Returns true after the classroom is deleted.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the classroom does not exist.
     */
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            // Find the classroom or throw a 404 ModelNotFoundException, then delete it
            $classroom = Classroom::findOrFail($id);
            $classroom->delete();
            return true;
        });
    }
}
