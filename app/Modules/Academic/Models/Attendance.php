<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Attendance Model
 *
 * Records daily attendance entries using a polymorphic relationship (`attendable`),
 * allowing attendance tracking for students, teachers, or other attendable entities.
 */
class Attendance extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'attendances';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'uuid',
        'attendable_type',
        'attendable_id',
        'date',
        'status',
        'notes',
        'created_by'
    ];

    /**
     * Register model lifecycle hooks for generating a default UUID.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Automatically generate a UUID when a new attendance record is created.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Get the owning attendable model (e.g., Student or Teacher).
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function attendable()
    {
        // Polymorphic relation resolved via `attendable_type` and `attendable_id`.
        return $this->morphTo();
    }

    /**
     * Get the associated student record when `attendable_id` references a Student.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function student()
    {
        // Convenience relation mapping `attendable_id` directly to the Student model.
        return $this->belongsTo(Student::class, 'attendable_id');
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

            // Read the user's role and resolve the school ID from session or auth user.
            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins can access all schools; other roles are restricted to their school.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Filter attendance records by the active school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed outside unit tests if no school ID is available.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
