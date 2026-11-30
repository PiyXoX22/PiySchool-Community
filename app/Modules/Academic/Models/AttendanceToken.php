<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * AttendanceToken Model
 *
 * Represents a time-bound check-in token generated for a course on a specific date.
 * Students submit this token to prove they are present in the class session.
 */
class AttendanceToken extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'attendance_tokens';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'uuid',
        'course_id',
        'date',
        'token',
        'is_active'
    ];

    /**
     * Attribute type casting definitions.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Register model lifecycle hooks for generating a default UUID.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Automatically assign a UUID when creating a new attendance token.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Get the course associated with this attendance token.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function course()
    {
        // Links this token back to the Course it validates attendance for.
        return $this->belongsTo(Course::class, 'course_id');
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

            // Super Admins can view tokens across all schools; other roles are scoped.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Restrict query results to the user's school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed outside unit tests if school context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
