<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Course Model
 *
 * Represents a taught course instance linking a Subject, a Classroom, and a
 * Teacher together. Serves as the parent container for learning materials,
 * assignments, and daily attendance tokens.
 */
class Course extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'courses';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'school_id',
        'subject_id',
        'classroom_id',
        'teacher_id'
    ];

    /**
     * Register model lifecycle hooks for generating a default UUID.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Automatically generate a UUID when a new course record is created.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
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

            // Super Admins can view courses across all schools; other roles are scoped.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Filter courses by the current user's school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed outside unit tests if school context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get the subject taught in this course.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function subject()
    {
        // Links this course to its Subject definition.
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * Get the classroom enrolled in this course.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function classroom()
    {
        // Links this course to the Classroom taking it.
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    /**
     * Get the teacher instructing this course.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function teacher()
    {
        // Links this course to the assigned Teacher.
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * Get all learning materials uploaded for this course.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function materials()
    {
        // One course can have many uploaded study materials.
        return $this->hasMany(Material::class, 'course_id');
    }

    /**
     * Get all assignments published under this course.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function assignments()
    {
        // One course can have many homework/exam assignments.
        return $this->hasMany(Assignment::class, 'course_id');
    }

    /**
     * Get the currently active attendance token for today's date, if any.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function activeAttendanceToken()
    {
        // Retrieve today's active token so students can check in for the current session.
        return $this->hasOne(AttendanceToken::class, 'course_id')->where('date', date('Y-m-d'))->where('is_active', true);
    }
}
