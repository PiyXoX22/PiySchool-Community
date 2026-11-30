<?php

namespace App\Core\Traits;

use App\Core\Scopes\TenantScope;
use RuntimeException;

/**
 * Reusable Eloquent trait for models that belong to a specific school (tenant).
 *
 * Automatically attaches `TenantScope` to filter queries to the active school,
 * enforces strict `school_id` assignment during model creation, and provides
 * the `school()` Eloquent relationship.
 */
trait BelongsToSchool
{
    /**
     * Boot the BelongsToSchool trait for the model.
     * Automatically registers TenantScope and enforces strict tenant_id on creation.
     *
     * @return void
     * @throws RuntimeException When creating a model in a web request without a valid `school_id`.
     */
    protected static function bootBelongsToSchool(): void
    {
        // 1. Automatically apply TenantScope to isolate tenant queries.
        static::addGlobalScope(new TenantScope());

        // 2. Strict tenant resolution on model creation (no silent School::first fallback in web).
        static::creating(function ($model) {
            if (empty($model->school_id)) {
                // Resolve school_id from session, authenticated user, or container binding.
                $schoolId = session('school_id')
                    ?? (auth()->check() ? auth()->user()->school_id : null)
                    ?? (app()->bound('current_school_id') ? app('current_school_id') : null);

                // Allow CLI/seeder/testing fallback if explicitly in console or test environment.
                if (!$schoolId && (app()->runningInConsole() || app()->environment('testing'))) {
                    $schoolId = \App\Core\Models\School::first()?->id;
                }

                // Abort creation if no tenant context could be resolved to prevent orphan/cross-tenant records.
                if (!$schoolId) {
                    throw new RuntimeException(
                        "Strict Tenant Isolation Violation: Cannot create model [" . get_class($model) .
                        "] without a valid tenant context (school_id is unresolved). Silent fallback to first school is disabled."
                    );
                }

                $model->school_id = $schoolId;
            }
        });
    }

    /**
     * Relationship to the owning School model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function school()
    {
        return $this->belongsTo(\App\Core\Models\School::class, 'school_id');
    }
}
