<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Department;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service class responsible for managing academic departments (majors/programs).
 *
 * Provides paginated search/sort retrieval and transactional CRUD operations.
 */
class DepartmentService
{
    /**
     * Retrieve a paginated list of departments with optional search and sorting.
     *
     * @param string|null $search Optional keyword to filter by department code or name.
     * @param string $sort Column name to sort by (whitelist-validated: 'code', 'name', 'created_at').
     * @param string $direction Sort order direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated collection of Department models.
     */
    public function getAll($search = null, $sort = 'name', $direction = 'asc')
    {
        $query = Department::query();

        // Filter departments by code or name when a search string is supplied
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%');
            });
        }

        // Whitelist sort column and direction to prevent invalid or unsafe ordering
        $allowedSort = ['code', 'name', 'created_at'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'name';
        $direction = in_array($direction, ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 departments per page
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Create a new department record inside a database transaction.
     *
     * @param array<string, mixed> $data Validated department attributes.
     * @return \App\Modules\Academic\Models\Department The newly created department instance.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Generate a UUID and attach the current school context
            $data['uuid'] = (string) Str::uuid();
            $data['school_id'] = $data['school_id'] ?? session('school_id') ?? auth()->user()?->school_id;
            return Department::create($data);
        });
    }

    /**
     * Update an existing department record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the department to update.
     * @param array<string, mixed> $data Validated attributes to update.
     * @return \App\Modules\Academic\Models\Department The updated department model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the department is not found.
     */
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            // Find the department or fail with 404, then apply updates
            $department = Department::findOrFail($id);
            $department->update($data);
            return $department;
        });
    }

    /**
     * Delete a department record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the department to delete.
     * @return bool Returns true after the department is deleted.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the department is not found.
     */
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            // Find the department or fail with 404, then delete it
            $department = Department::findOrFail($id);
            $department->delete();
            return true;
        });
    }
}
