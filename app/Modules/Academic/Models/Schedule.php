<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing a weekly class timetable slot (schedule entry).
 *
 * Links an academic year, semester, classroom, subject, and teacher to a specific
 * day of the week and time window (`start_time` to `end_time`), scoped per school.
 */
class Schedule extends Model
{
    /** @var string The database table associated with this model. */
    protected $table = 'schedules';

    /** @var array<int, string> Mass-assignable attributes for class schedule entries. */
    protected $fillable = [
        'school_id',
        'academic_year_id',
        'semester_id',
        'classroom_id',
        'subject_id',
        'teacher_id',
        'day',
        'start_time',
        'end_time'
    ];

    /**
     * Get the academic year associated with this schedule slot.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Get the semester associated with this schedule slot.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_id');
    }

    /**
     * Get the classroom where this scheduled lesson takes place.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function classroom()
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    /**
     * Get the subject taught during this scheduled time slot.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * Get the teacher assigned to teach this scheduled slot.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * Bootstrap the model and register the multi-tenant global school scope.
     *
     * Restricts queries to the logged-in user's school unless the user is a Super Admin.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no web session is active.
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Restrict non-Super Admin queries to the active school_id.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows when school_id is missing outside tests.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }
}
