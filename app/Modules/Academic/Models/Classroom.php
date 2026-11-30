<?php

namespace App\Modules\Academic\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Classroom Model
 *
 * Represents a physical or homeroom class group (e.g., "X RPL 1") belonging to a
 * department and grade level, led by a homeroom teacher and containing students
 * and scheduled courses. Uses soft deletes and per-school global scoping.
 */
class Classroom extends Model
{
    use SoftDeletes, HasUuid;

    /**
     * Bootstrap the model: assign default department/grade level on creation and
     * apply the multi-tenant `school` global scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Ensure every new classroom has valid fallback department and grade level foreign keys.
        static::creating(function ($model) {
            if (empty($model->department_id)) {
                // Fall back to a default "General" ("Umum") department if none was specified.
                $dept = Department::firstOrCreate(
                    ['code' => 'GEN'],
                    ['uuid' => (string) Str::uuid(), 'name' => 'Umum']
                );
                $model->department_id = $dept->id;
            }
            if (empty($model->grade_level_id)) {
                // Fall back to grade level "X" ("Kelas X") if none was specified.
                $gl = GradeLevel::firstOrCreate(
                    ['level' => 'X'],
                    ['name' => 'Kelas X']
                );
                $model->grade_level_id = $gl->id;
            }
        });

        // Automatically restrict queries to the active user's school for tenant isolation.
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no authenticated session is active.
            if (!session('logged_in')) {
                return;
            }

            // Read the user's role and resolve their school ID from session or auth user.
            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins can view classrooms across all schools; other users are scoped.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Filter classrooms by the authenticated user's school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed outside unit tests if school context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'classrooms';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'school_id', // V-003 SECURITY PATCH: Explicitly allow school_id assignment for tenant isolation
        'department_id',
        'grade_level_id',
        'homeroom_teacher_id',
        'name'
    ];

    /**
     * Get the academic department/major that this classroom belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function department()
    {
        // Links this classroom to its parent Department.
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the grade level (e.g., X, XI, XII) of this classroom.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function gradeLevel()
    {
        // Links this classroom to its GradeLevel record.
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * Get the teacher assigned as the homeroom teacher for this classroom.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function homeroomTeacher()
    {
        // Links `homeroom_teacher_id` to the Teacher model.
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    /**
     * Get all students enrolled in this classroom.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function students()
    {
        // One classroom contains many students.
        return $this->hasMany(Student::class, 'classroom_id');
    }

    /**
     * Get all courses taught in this classroom.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function courses()
    {
        // One classroom has many scheduled courses.
        return $this->hasMany(Course::class, 'classroom_id');
    }
}
