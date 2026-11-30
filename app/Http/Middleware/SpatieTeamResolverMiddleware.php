<?php

namespace App\Http\Middleware;

use App\Core\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Synchronizes TenantContext (and Spatie Permission team ID if installed) for web requests.
 *
 * Ensures multi-tenant school scoping and team-scoped role/permission checks always
 * reflect the active school and user on every incoming web request.
 */
class SpatieTeamResolverMiddleware
{
    /**
     * Populate TenantContext and Spatie's active team ID before handling the request.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @param  \Closure                  $next     Next middleware/handler in the pipeline.
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Read the active school ID from the session if present.
        $schoolId = session('school_id') ? (int) session('school_id') : null;

        // Check whether a user is currently authenticated on the 'web' guard without triggering extra queries.
        $webUser = auth('web')->hasUser() ? auth('web')->user() : null;

        // Prefer hydrating TenantContext from the full User model; otherwise fall back to raw session values.
        if ($webUser instanceof \App\Core\Models\User) {
            app(TenantContext::class)->setFromUser(
                $webUser,
                $schoolId,
                session('role') ?: null
            );
        } elseif ($schoolId) {
            app(TenantContext::class)->set(
                $schoolId,
                session('user_id') ? (int) session('user_id') : null,
                session('role') ?: null
            );
        }

        // If Spatie Laravel Permission is installed, scope permission/role lookups to the active school ID.
        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($schoolId);
        }

        return $next($request);
    }
}
