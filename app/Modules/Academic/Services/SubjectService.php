<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service class responsible for managing school subjects.
 *
 * Handles searching, sorting, pagination, and transactional CRUD operations
 * for academic subjects.
 */
class SubjectService
{
    /**
     * Retrieve a paginated list of subjects with optional search and sorting.
     *
     * @param string|null $search Optional keyword to filter by subject code or name.
     * @param string $sort Column name to sort by (whitelist-validated: 'code', 'name', 'created_at').
     * @param string $direction Sort order direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated collection of Subject models.
     */
    public function getAll($search = null, $sort = 'name', $direction = 'asc')
    {
        $query = Subject::query();

        // Filter subjects by code or name when a search keyword is given
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%');
            });
        }

        // Whitelist sort column and direction to guard against invalid sorting
        $allowedSort = ['code', 'name', 'created_at'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'name';
        $direction = in_array($direction, ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 subjects per page
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Create a new subject record inside a database transaction.
     *
     * @param array<string, mixed> $data Validated subject attributes.
     * @return \App\Modules\Academic\Models\Subject The newly created subject model.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Generate a UUID and attach the active school context
            $data['uuid'] = (string) Str::uuid();
            $data['school_id'] = $data['school_id'] ?? session('school_id') ?? auth()->user()?->school_id;
            return Subject::create($data);
        });
    }

    /**
     * Update an existing subject record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the subject to update.
     * @param array<string, mixed> $data Validated attributes to update.
     * @return \App\Modules\Academic\Models\Subject The updated subject model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the subject is not found.
     */
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            // Retrieve the subject or fail with 404, then update its fields
            $subject = Subject::findOrFail($id);
            $subject->update($data);
            return $subject;
        });
    }

    /**
     * Delete a subject record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the subject to delete.
     * @return bool Returns true after deletion succeeds.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the subject is not found.
     */
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            // Retrieve the subject or fail with 404, then delete it
            $subject = Subject::findOrFail($id);
            $subject->delete();
            return true;
        });
    }
}
