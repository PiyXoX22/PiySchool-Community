<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Curriculum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service class responsible for managing school curricula.
 *
 * Handles searching, pagination, CRUD operations, and enforces that only
 * one curriculum is marked as 'active' at a time.
 */
class CurriculumService
{
    /**
     * Retrieve a paginated list of curricula with optional search and sorting.
     *
     * @param string|null $search Optional search term matching curriculum code or name.
     * @param string $sort Column name to sort by (whitelist-validated: 'code', 'name', 'status').
     * @param string $direction Sort order direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated collection of Curriculum models.
     */
    public function getAllPaginated(?string $search = null, string $sort = 'code', string $direction = 'asc')
    {
        $query = Curriculum::query();

        // Filter by curriculum code or name if a search keyword is provided
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        // Whitelist sort column and normalize direction to prevent invalid queries
        $allowedSort = ['code', 'name', 'status'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'code';
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 curricula per page
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Find a single curriculum record by its primary key ID.
     *
     * @param int|string $id The primary key ID of the curriculum.
     * @return \App\Modules\Academic\Models\Curriculum The matched curriculum model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the curriculum is not found.
     */
    public function findById($id): Curriculum
    {
        return Curriculum::findOrFail($id);
    }

    /**
     * Create a new curriculum inside a database transaction.
     *
     * If the new curriculum has status 'active', any previously active curricula
     * are deactivated first so only one curriculum remains active.
     *
     * @param array<string, mixed> $data Validated curriculum attributes.
     * @return \App\Modules\Academic\Models\Curriculum The newly created curriculum model.
     */
    public function create(array $data): Curriculum
    {
        return DB::transaction(function () use ($data) {
            // Generate a UUID and attach the current school context
            $data['uuid'] = (string) Str::uuid();
            $data['school_id'] = $data['school_id'] ?? session('school_id') ?? auth()->user()?->school_id;

            // Ensure only one curriculum is active by deactivating existing active ones
            if (($data['status'] ?? 'inactive') === 'active') {
                Curriculum::where('status', 'active')->update(['status' => 'inactive']);
            }

            return Curriculum::create($data);
        });
    }

    /**
     * Update an existing curriculum inside a database transaction.
     *
     * If the curriculum is being activated, previously active curricula are deactivated first.
     *
     * @param int|string $id The primary key ID of the curriculum to update.
     * @param array<string, mixed> $data Validated attributes to update.
     * @return \App\Modules\Academic\Models\Curriculum The updated curriculum model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the curriculum is not found.
     */
    public function update($id, array $data): Curriculum
    {
        return DB::transaction(function () use ($id, $data) {
            $curriculum = $this->findById($id);

            // Deactivate other active curricula only when transitioning this record to 'active'
            if (isset($data['status']) && $data['status'] === 'active' && $curriculum->status !== 'active') {
                Curriculum::where('status', 'active')->update(['status' => 'inactive']);
            }

            $curriculum->update($data);
            return $curriculum;
        });
    }

    /**
     * Delete a curriculum record by its ID inside a database transaction.
     *
     * @param int|string $id The primary key ID of the curriculum to delete.
     * @return bool True if deletion succeeded, false otherwise.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the curriculum is not found.
     */
    public function delete($id): bool
    {
        return DB::transaction(function () use ($id) {
            $curriculum = $this->findById($id);
            return $curriculum->delete();
        });
    }
}
