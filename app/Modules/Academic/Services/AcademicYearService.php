<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\AcademicYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service class handling business logic for AcademicYear management.
 *
 * Centralizes listing, filtering, sorting, and transactional CRUD operations,
 * including ensuring only one academic year is active at a time and updating
 * graduated students when an active academic year is closed.
 */
class AcademicYearService
{
    /**
     * Retrieve a paginated list of academic years with optional search and sorting.
     *
     * @param string|null $search    Optional keyword to filter academic years by name.
     * @param string      $sort      Column name to sort by ('name', 'status', or 'created_at').
     * @param string      $direction Sort direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated academic year records.
     */
    public function getAll($search = null, $sort = 'name', $direction = 'asc')
    {
        // Start a base Eloquent query for AcademicYear.
        $query = AcademicYear::query();

        // Filter by academic year name when a search term is provided.
        if ($search) {
            $query->where('name', 'like', '%' . $search . '%');
        }

        // Whitelist allowed sort columns and directions to prevent invalid SQL order clauses.
        $allowedSort = ['name', 'status', 'created_at'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'name';
        $direction = in_array($direction, ['asc', 'desc']) ? $direction : 'asc';

        // Apply ordering and return 10 records per page.
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Create a new academic year inside a database transaction.
     *
     * If the new academic year is marked active, all currently active academic
     * years are automatically deactivated first.
     *
     * @param array<string, mixed> $data Validated academic year attributes.
     * @return AcademicYear The newly created AcademicYear model instance.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Attach the school_id from payload, active session, or authenticated user.
            $data['school_id'] = $data['school_id'] ?? session('school_id') ?? auth()->user()?->school_id;

            // Enforce single-active-year rule by deactivating existing active years before creating an active one.
            if ($data['status'] === 'active') {
                AcademicYear::where('status', 'active')->update(['status' => 'inactive']);
            }

            // Generate a unique UUID identifier and persist the academic year record.
            $data['uuid'] = (string) Str::uuid();
            return AcademicYear::create($data);
        });
    }

    /**
     * Update an existing academic year and handle status transition side effects.
     *
     * @param int|string           $id   Primary key ID of the academic year to update.
     * @param array<string, mixed> $data Validated academic year attributes.
     * @return AcademicYear The updated AcademicYear model instance.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the academic year ID does not exist.
     */
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            // Fetch the target academic year or fail with 404 if not found.
            $academicYear = AcademicYear::findOrFail($id);
            $schoolId = session('school_id') ?? auth()->user()?->school_id ?? $academicYear->school_id;

            // Automatically deactivate other academic years if this one is being activated.
            if ($data['status'] === 'active' && $academicYear->status !== 'active') {
                AcademicYear::where('status', 'active')->update(['status' => 'inactive']);
            }

            // Graduation hook: when the Headmaster explicitly closes/deactivates an active academic year,
            // mark students in this school with promotion_status 'Lulus' (graduated) as 'inactive'.
            if ($academicYear->status === 'active' && $data['status'] === 'inactive') {
                if ($schoolId) {
                    \App\Modules\Academic\Models\Student::where('school_id', $schoolId)
                        ->where('promotion_status', 'Lulus')
                        ->update(['status' => 'inactive']);
                }
            }

            // Save the updated academic year fields and return the refreshed instance.
            $academicYear->update($data);
            return $academicYear;
        });
    }

    /**
     * Delete an academic year inside a database transaction.
     *
     * @param int|string $id Primary key ID of the academic year to delete.
     * @return bool Returns true once the record has been deleted.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If the academic year ID does not exist.
     */
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            // Locate the academic year or throw ModelNotFoundException, then delete it.
            $academicYear = AcademicYear::findOrFail($id);
            $academicYear->delete();
            return true;
        });
    }
}
