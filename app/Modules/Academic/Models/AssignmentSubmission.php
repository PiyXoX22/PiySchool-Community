<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AssignmentSubmission Model
 *
 * Represents a student's submitted work for a specific assignment, including
 * the uploaded file path, submission timestamp, and awarded grade.
 */
class AssignmentSubmission extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'assignment_submissions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'assignment_id',
        'student_id',
        'file_path',
        'submitted_at',
        'grade'
    ];

    /**
     * Attribute type casting definitions.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'submitted_at' => 'datetime'
    ];

    /**
     * Get the assignment that this submission answers.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function assignment()
    {
        // Links this submission back to its parent Assignment record.
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    /**
     * Get the student who submitted this assignment.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function student()
    {
        // Links this submission to the submitting Student record.
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Bootstrap the model and register the multi-tenant `school` global scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Automatically restrict queries to the active user's school for tenant isolation.
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no authenticated session is active.
            if (!session('logged_in')) {
                return;
            }

            // Read the current role and resolve the school ID from session or auth user.
            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins can view all schools; non-admin roles are scoped to their school.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Restrict query results to the user's school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning no rows when school context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
