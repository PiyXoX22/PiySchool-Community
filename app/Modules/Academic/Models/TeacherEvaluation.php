<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use App\Core\Models\School;
use App\Core\Models\User;

/**
 * Eloquent model representing a formal performance evaluation or supervision record for a teacher.
 *
 * Captures the evaluation period, rating score, qualitative notes, follow-up action plan,
 * and acknowledgment timestamp, scoped per school (tenant).
 */
class TeacherEvaluation extends Model
{
    /** @var string The database table associated with this model. */
    protected $table = 'teacher_evaluations';

    /** @var array<int, string> Mass-assignable attributes for teacher evaluation records. */
    protected $fillable = [
        'school_id',
        'uuid',
        'teacher_id',
        'evaluated_by',
        'academic_year',
        'semester',
        'evaluation_type',
        'rating',
        'title',
        'notes',
        'action_plan',
        'status',
        'acknowledged_at',
    ];

    /** @var array<string, string> Attribute type casts for numeric ratings and timestamps. */
    protected $casts = [
        'rating' => 'integer',
        'acknowledged_at' => 'datetime',
    ];

    /**
     * Register Eloquent model boot hooks.
     *
     * Automatically generates a UUID before creating a new evaluation record if missing.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Assign a public-safe UUID automatically on initial creation.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Bootstrap the model and register the multi-tenant global school scope.
     *
     * Qualifies `teacher_evaluations.school_id` explicitly to prevent ambiguous column
     * errors during joins with teachers or users.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('school', function (Builder $builder) {
            // Skip tenant filtering when no web session is logged in.
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Restrict non-Super Admin queries to the active school using a table-qualified column.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('teacher_evaluations.school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows when school_id cannot be determined.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get the school (tenant) associated with this evaluation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Get the teacher being evaluated.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }

    /**
     * Get the user (e.g., principal or supervisor) who conducted the evaluation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function evaluator()
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
