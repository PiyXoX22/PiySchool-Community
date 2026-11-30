<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Ensures the visitor has an active authenticated session, keeps Laravel's
 * `web` guard synchronized with session state, blocks inactive accounts, and
 * populates the multi-tenant `TenantContext` for the current request.
 */
class AuthSession
{
    /**
     * Handle an incoming HTTP request and validate user session & tenant state.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @param  \Closure                  $next     Next middleware/handler in the pipeline.
     * @return mixed Response from downstream handler, JSON 401/403, or redirect to login.
     */
    public function handle(Request $request, Closure $next)
    {
        // Step 1: Verify the session is marked as logged in; recover from `web` guard if already authenticated.
        if (!session('logged_in')) {
            if (auth('web')->check() && auth('web')->user() instanceof \App\Core\Models\User) {
                session([
                    'logged_in' => true,
                    'user_id' => auth('web')->id(),
                    'role' => session('role') ?? auth('web')->user()->roles?->first()?->name,
                    'school_id' => session('school_id') ?? auth('web')->user()->school_id,
                ]);
            } else {
                // Return 401 JSON for API/AJAX clients, or redirect browser users to the login page.
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Silakan masuk (login) ke akun sekolah terlebih dahulu.',
                        'redirect_url' => route('login'),
                    ], 401);
                }
                return redirect()->guest('/login');
            }
        }

        // Step 2: Sync Auth::guard('web') with session('user_id') if they are out of sync (e.g., session-based login).
        if (session('user_id') && (!auth('web')->check() || !(auth('web')->user() instanceof \App\Core\Models\User) || (int) auth('web')->id() !== (int) session('user_id'))) {
            $sessionUser = \App\Core\Models\User::withoutGlobalScope('school')
                ->with('roles')
                ->find((int) session('user_id'));

            if ($sessionUser) {
                \Illuminate\Support\Facades\Auth::guard('web')->setUser($sessionUser);
            } else {
                // User no longer exists in database: terminate session and redirect to login.
                \Illuminate\Support\Facades\Auth::guard('web')->logout();
                session()->flush();
                return redirect('/login');
            }
        }

        // Step 3: Validate account status and hydrate session/TenantContext for downstream controllers.
        $user = auth('web')->user();
        if ($user instanceof \App\Core\Models\User) {
            // Immediately log out deactivated accounts and inform the caller.
            if (isset($user->status) && $user->status !== 'active') {
                \Illuminate\Support\Facades\Auth::logout();
                session()->flush();
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun Anda telah dinonaktifkan.',
                        'redirect_url' => route('login'),
                    ], 403);
                }
                return redirect('/login')->with('error', 'Akun Anda telah dinonaktifkan oleh administrator.');
            }

            // Backfill missing role or school_id keys in the session from the user model.
            if (!session('role') && $user->roles()->exists()) {
                session(['role' => $user->roles()->first()->name]);
            }

            if (!session('school_id') && $user->school_id) {
                session([
                    'school_id' => $user->school_id,
                    'tenant_id' => $user->school_id,
                ]);
            }

            // Bind the active school and role into TenantContext so global scopes work automatically.
            app(\App\Core\Tenancy\TenantContext::class)->setFromUser(
                $user,
                session('school_id') ? (int) session('school_id') : ($user->school_id ? (int) $user->school_id : null),
                session('role') ?: null
            );
        }

        return $next($request);
    }
}
