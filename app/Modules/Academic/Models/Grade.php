<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Grade Model
 *
 * Stores a student's academic scores (knowledge, skill, final score, and letter
 * predicate) for a given subject, academic year, and semester. Automatically
 * populates UUID and fallback `school_id` on creation and applies school scoping.
 */
class Grade extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'grades';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'uuid',
        'student_id',
        'subject_id',
        'academic_year_id',
        'semester_id',
        'score_knowledge',
        'score_skill',
        'final_score',
        'predicate',
        'notes'
    ];

    /**
     * Register model lifecycle hooks for generating defaults before saving.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Populate missing UUID and school_id before inserting a new grade record.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                // Generate a unique UUID identifier for the grade record.
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->school_id)) {
                // Resolve school_id from session, authenticated user, linked student, or default school.
                $model->school_id = session('school_id') ?? auth()->user()?->school_id ?? $model->student?->school_id ?? \App\Core\Models\School::first()?->id;
            }
        });
    }

    /**
     * Get the student who earned this grade.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function student()
    {
        // Links this grade record to the Student model.
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * Get the subject that this grade was awarded for.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function subject()
    {
        // Links this grade record to the Subject model.
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /**
     * Get the academic year associated with this grade.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function academicYear()
    {
        // Links this grade record to the AcademicYear model.
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    /**
     * Get the semester associated with this grade.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function semester()
    {
        // Links this grade record to the Semester model.
        return $this->belongsTo(Semester::class, 'semester_id');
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

            // Super Admins can access grades across all schools; other roles are scoped.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Filter grade records by the current user's school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed outside unit tests if school context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
