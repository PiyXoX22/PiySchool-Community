<?php

namespace App\Core\Scopes;

use App\Core\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Eloquent Global Scope that enforces multi-tenant `school_id` isolation.
 *
 * Automatically attached to tenant-owned models via the `BelongsToSchool` trait
 * so every SELECT/UPDATE/DELETE query is restricted to the active school context.
 */
class TenantScope implements Scope
{
    /**
     * Apply stateless-first multi-tenant isolation using TenantContext (Octane/Queue/API safe).
     *
     * @param Builder $builder The Eloquent query builder instance being executed.
     * @param Model $model The Eloquent model the scope is applied to.
     * @return void
     */
    public function apply(Builder $builder, Model $model): void
    {
        // Retrieve the request-scoped TenantContext if it has been registered in the container.
        $ctx = app()->bound(TenantContext::class) ? app(TenantContext::class) : null;

        // Allow global bypass during console execution or migrations unless a specific tenant is bound.
        if (
            app()->runningInConsole()
            && (!$ctx || !$ctx->isInitialized())
            && !app()->bound('current_school_id')
            && !(app()->bound('session') && session()->isStarted() && session()->has('school_id'))
        ) {
            return;
        }

        // Priority 1: Request-scoped TenantContext (preferred stateless source of truth).
        if ($ctx && $ctx->isInitialized()) {
            // Super Admins may operate without a school filter unless a target school is selected.
            if ($ctx->isSuperAdmin()) {
                if ($ctx->schoolId()) {
                    $builder->where($model->qualifyColumn('school_id'), $ctx->schoolId());
                }
                return;
            }

            // Standard users are scoped to the context's school ID.
            if ($ctx->schoolId()) {
                $builder->where($model->qualifyColumn('school_id'), $ctx->schoolId());
            }
            return;
        }

        // Priority 2: Legacy session / auth fallback when TenantContext is not initialized.
        $authUser = auth()->hasUser() ? auth()->user() : null;
        $isSuperAdmin = (app()->bound('session') && session()->isStarted() && session('role') === 'Super Admin')
            || ($authUser && method_exists($authUser, 'hasRole') && ($authUser->hasRole('Super Admin') || $authUser->hasRole('super_admin')));

        if ($isSuperAdmin) {
            // Apply school filter only if the Super Admin has explicitly switched into a school session.
            $activeSchoolId = (app()->bound('session') && session()->isStarted()) ? session('school_id') : null;
            if ($activeSchoolId) {
                $builder->where($model->qualifyColumn('school_id'), $activeSchoolId);
            }
            return;
        }

        // Resolve school ID from active session, authenticated user, or container binding.
        $schoolId = ((app()->bound('session') && session()->isStarted()) ? session('school_id') : null)
            ?? $authUser?->school_id
            ?? (app()->bound('current_school_id') ? app('current_school_id') : null);

        if ($schoolId) {
            $builder->where($model->qualifyColumn('school_id'), $schoolId);
        }
    }
}
