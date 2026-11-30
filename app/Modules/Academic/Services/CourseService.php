<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Course;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service class responsible for managing academic courses (subject-classroom-teacher assignments).
 *
 * Provides role-filtered paginated listings as well as CRUD operations
 * wrapped in database transactions.
 */
class CourseService
{
    /**
     * Retrieve a paginated list of courses filtered by user role, search keyword, and sorting options.
     *
     * Teachers only see courses assigned to them; Students only see courses for their classroom.
     *
     * @param string|null $search Optional search term matching subject name/code, classroom name, or teacher name.
     * @param string $sort Column name to sort by (whitelist-validated: 'id', 'subject_id', 'classroom_id', 'teacher_id').
     * @param string $direction Sort order direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated collection of Course models.
     */
    public function getAllPaginated($search = null, $sort = 'id', $direction = 'asc')
    {
        // Eager load subject, classroom, and teacher's user profile to prevent N+1 queries
        $query = Course::with(['subject', 'classroom', 'teacher.user']);

        // Role-based course filtration: scope results to the current teacher or student if applicable
        if (session('role') === 'Teacher') {
            $teacher = \App\Modules\Academic\Models\Teacher::where('user_id', session('user_id'))->first();
            $query->where('teacher_id', $teacher ? $teacher->id : 0);
        } elseif (session('role') === 'Student') {
            $student = \App\Modules\Academic\Models\Student::where('user_id', session('user_id'))->first();
            $query->where('classroom_id', $student ? $student->classroom_id : 0);
        }

        // Apply keyword search across related subject, classroom, and teacher records
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('subject', function ($subjQuery) use ($search) {
                    $subjQuery->where('name', 'like', '%' . $search . '%')
                        ->orWhere('code', 'like', '%' . $search . '%');
                })
                    ->orWhereHas('classroom', function ($classQuery) use ($search) {
                        $classQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('teacher.user', function ($tQuery) use ($search) {
                        $tQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        // Whitelist sort column and direction to prevent arbitrary SQL sorting
        $allowedSort = ['id', 'subject_id', 'classroom_id', 'teacher_id'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'id';
        $direction = in_array($direction, ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 courses per page
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Create a new course record inside a database transaction.
     *
     * @param array<string, mixed> $data Validated course attributes.
     * @return \App\Modules\Academic\Models\Course The newly created course instance.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Assign a generated UUID and resolve the school_id from input, session, or authenticated user
            $data['uuid'] = (string) Str::uuid();
            $data['school_id'] = $data['school_id'] ?? session('school_id') ?? auth()->user()?->school_id;
            return Course::create($data);
        });
    }

    /**
     * Find a specific course by ID with its subject, classroom, and teacher relations loaded.
     *
     * @param int|string $id The primary key ID of the course.
     * @return \App\Modules\Academic\Models\Course The matched course model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the course is not found.
     */
    public function findById($id)
    {
        return Course::with(['subject', 'classroom', 'teacher.user'])->findOrFail($id);
    }

    /**
     * Update an existing course record inside a database transaction.
     *
     * @param int|string $id The primary key ID of the course to update.
     * @param array<string, mixed> $data Validated attributes to update.
     * @return \App\Modules\Academic\Models\Course The updated course model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the course is not found.
     */
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            // Retrieve the course or fail, then update its attributes
            $course = Course::findOrFail($id);
            $course->update($data);
            return $course;
        });
    }

    /**
     * Delete a course record inside a database transaction.
     *
     * @param int|string $id The primary key ID of the course to delete.
     * @return bool Returns true after the course is deleted.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the course is not found.
     */
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            // Retrieve the course or fail, then delete it
            $course = Course::findOrFail($id);
            $course->delete();
            return true;
        });
    }
}
