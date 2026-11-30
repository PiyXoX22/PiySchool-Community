<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Assignment Model
 *
 * Represents a homework task or class assignment published under a specific course.
 * Each assignment can receive multiple student submissions and is automatically
 * scoped to its owning school.
 */
class Assignment extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'assignments';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'uuid',
        'course_id',
        'title',
        'description',
        'due_date'
    ];

    /**
     * Attribute type casting definitions.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'due_date' => 'datetime'
    ];

    /**
     * Register model lifecycle hooks for generating a default UUID.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Automatically assign a UUID before inserting a new assignment record.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Get the course that this assignment belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function course()
    {
        // Inverse one-to-many relationship back to the parent Course.
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * Get all student submissions uploaded for this assignment.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function submissions()
    {
        // One assignment can have many student submissions.
        return $this->hasMany(AssignmentSubmission::class, 'assignment_id');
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

            // Read the user's role and resolve their school ID from session or auth user.
            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins can access all schools; other roles are restricted to their school.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Filter assignments by the current user's school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed outside unit tests if school context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
