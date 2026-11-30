<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing an academic semester (e.g., Odd/Even semester) within an academic year.
 *
 * Tracks the active status and lock state (`is_locked`) used to freeze grading or
 * academic edits after a term ends. Supports multi-tenant scoping via TenantContext
 * or session fallback.
 */
class Semester extends Model
{
    /** @var string The database table associated with this model. */
    protected $table = 'semesters';

    /** @var array<int, string> Mass-assignable attributes for semester records. */
    protected $fillable = [
        'academic_year_id',
        'school_id',
        'name',
        'status',
        'is_locked',
    ];

    /** @var array<string, string> Attribute type casts. */
    protected $casts = [
        'is_locked' => 'boolean',
    ];

    /**
     * Get the parent academic year that this semester belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Bootstrap the model and register the multi-tenant global school scope.
     *
     * Prefers the initialized `TenantContext` service when bound; otherwise falls back
     * to the legacy session-based role and `school_id` check.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('school', function (Builder $builder) {
            // Primary path: use the centralized TenantContext service if bound and initialized.
            if (app()->bound(\App\Core\Tenancy\TenantContext::class)) {
                $ctx = app(\App\Core\Tenancy\TenantContext::class);
                if ($ctx->isInitialized()) {
                    if (!$ctx->isSuperAdmin()) {
                        if ($ctx->schoolId()) {
                            $builder->where('school_id', $ctx->schoolId());
                        } elseif (!app()->runningUnitTests()) {
                            // Fail closed when a non-Super Admin tenant context lacks a school ID.
                            $builder->whereRaw('1 = 0');
                        }
                    }
                    return;
                }
            }

            // Fallback path: skip filtering when no web session is logged in.
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Restrict non-Super Admin queries to the resolved session/user school_id.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows when school_id is unavailable outside tests.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }
}
