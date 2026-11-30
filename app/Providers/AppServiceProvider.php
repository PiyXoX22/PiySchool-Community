<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Main application service provider for PiySchool Community Edition.
 *
 * Registers core singletons/scoped services, configures HTTPS and pagination,
 * defines security rate limiters, registers Policies & Gates, and dynamically
 * loads modular features (Academic, Library, Arsip) from `app/Modules`.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services into the Laravel service container.
     *
     * @return void
     */
    public function register(): void
    {
        // Bind TenantContext per HTTP request/lifecycle so tenant state never leaks across requests.
        $this->app->scoped(\App\Core\Tenancy\TenantContext::class);

        // Register security services as singletons for shared, stateless access within the app.
        $this->app->singleton(\App\Core\Security\AccessControlService::class);
        $this->app->singleton(\App\Core\Security\SecurityAuditService::class);

        // Load custom number formatting helpers early if present.
        if (file_exists(app_path('Helpers/NumberHelper.php'))) {
            require_once app_path('Helpers/NumberHelper.php');
        }
    }

    /**
     * Bootstrap application services after all providers have been registered.
     *
     * @return void
     */
    public function boot(): void
    {
        // Enforce HTTPS when running in production or behind an SSL-terminating reverse proxy
        // (such as Nginx SSL, Cloudflare Tunnel, or load balancers).
        if (
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
            app()->environment('production')
        ) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Use Tailwind-styled pagination templates across the entire application.
        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.tailwind');
        \Illuminate\Pagination\Paginator::defaultSimpleView('vendor.pagination.tailwind');

        // Ensure custom number helpers are loaded during boot as well.
        if (file_exists(app_path('Helpers/NumberHelper.php'))) {
            require_once app_path('Helpers/NumberHelper.php');
        }

        // Register Core Community Policies & Gates.
        $this->registerAccessControlPolicies();

        // Configure login rate limiter (max 5 attempts per minute per identifier+IP) to mitigate brute-force attacks.
        RateLimiter::for('login-limiter', function (\Illuminate\Http\Request $request) {
            $identifier = $request->input('email') ?: $request->input('username');
            $key = $identifier
                ? strtolower(trim((string) $identifier)) . '|' . $request->ip()
                : $request->ip();

            return \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($key)->response(function (\Illuminate\Http\Request $request, array $headers) {
                // Return structured JSON if the login request expects JSON (AJAX/API).
                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'rate_limited' => true,
                        'message' => 'Terlalu banyak percobaan login. Batas maksimal 5 kali per menit demi keamanan akun.',
                        'retry_after' => 60,
                    ], 429, $headers);
                }

                // Otherwise redirect back with flash messages for standard Blade forms.
                return back()
                    ->with('rate_limited', true)
                    ->with('retry_after', 60)
                    ->with('error', 'Terlalu banyak percobaan login. Batas maksimal 5 kali per menit demi keamanan akun.');
            });
        });

        // Limit export requests to 5 per minute per user (or IP if unauthenticated) to protect server resources.
        RateLimiter::for('exports', function (\Illuminate\Http\Request $request) {
            $userId = $request->user()?->id ?: session('user_id');
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($userId ?: $request->ip());
        });

        // Limit heavy background/import operations to 3 per minute per user or IP.
        RateLimiter::for('heavy-tasks', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(3)->by($request->user()?->id ?: $request->ip());
        });

        // Load Core database migrations from app/Core/Migrations.
        $coreMigrationPath = app_path('Core/Migrations');
        if (is_dir($coreMigrationPath)) {
            $this->loadMigrationsFrom($coreMigrationPath);
        }

        // Discover and bootstrap modular features under app/Modules (e.g., Academic, Library, Arsip).
        $modulesPath = app_path('Modules');
        if (is_dir($modulesPath)) {
            $modules = scandir($modulesPath);
            foreach ($modules as $module) {
                // Skip directory navigation entries and non-directory files.
                if ($module === '.' || $module === '..') {
                    continue;
                }
                $moduleDir = $modulesPath . '/' . $module;
                if (!is_dir($moduleDir)) {
                    continue;
                }

                // Load module configuration files into Laravel's config repository.
                $configDir = $moduleDir . '/Config';
                if (is_dir($configDir)) {
                    foreach (glob($configDir . '/*.php') as $configFile) {
                        $configKey = pathinfo($configFile, PATHINFO_FILENAME);
                        $this->mergeConfigFrom($configFile, $configKey);
                    }
                }

                // Register module database migrations so `php artisan migrate` picks them up.
                $migrationPath = $moduleDir . '/Migrations';
                if (is_dir($migrationPath)) {
                    $this->loadMigrationsFrom($migrationPath);
                }

                // Register module Blade views under a lowercase namespace (e.g., `academic::...`).
                $viewsPath = $moduleDir . '/Views';
                if (is_dir($viewsPath)) {
                    $this->loadViewsFrom($viewsPath, strtolower($module));
                }

                // Register module web routes wrapped in the standard `web` middleware group.
                $routesPath = $moduleDir . '/Routes/web.php';
                if (file_exists($routesPath)) {
                    Route::middleware('web')->group($routesPath);
                }
            }
        }
    }

    /**
     * Register Community Edition Policies, custom authorization Gates, and audit hooks.
     *
     * @return void
     */
    protected function registerAccessControlPolicies(): void
    {
        // Map Eloquent models to their corresponding Policy classes.
        Gate::policy(\App\Core\Models\School::class, \App\Policies\SchoolPolicy::class);
        Gate::policy(\App\Core\Models\User::class, \App\Policies\UserPolicy::class);
        Gate::policy(\App\Modules\Academic\Models\Grade::class, \App\Policies\GradePolicy::class);
        Gate::policy(\App\Modules\Arsip\Models\ArchiveDocument::class, \App\Policies\ArchiveDocumentPolicy::class);

        // Global Gate::after hook to log every authorization denial to the security audit log.
        Gate::after(function ($user, string $ability, $result, array $arguments) {
            if (!($user instanceof \App\Core\Models\User)) {
                return;
            }

            $isDenied = ($result === false)
                || ($result instanceof \Illuminate\Auth\Access\Response && $result->denied());

            if ($isDenied) {
                $resource = $arguments[0] ?? null;
                $reason = $result instanceof \Illuminate\Auth\Access\Response ? $result->message() : null;
                app(\App\Core\Security\SecurityAuditService::class)->logDenied($user, $ability, $resource, $reason);
            }
        });

        // Community Edition gate: all core modules are open (no paywall lock), provided the account is active.
        Gate::define('access-module', function (\App\Core\Models\User $user, string $module) {
            $ac = app(\App\Core\Security\AccessControlService::class);
            if (!$ac->isActiveAccount($user)) {
                return \Illuminate\Auth\Access\Response::deny('Akun Anda tidak aktif.');
            }
            return \Illuminate\Auth\Access\Response::allow();
        });

        // Parent-child relationship boundary gate: restricts parent access to their own linked students.
        Gate::define('parent.view-student', function (\App\Core\Models\User $user, int $studentUserId) {
            $ac = app(\App\Core\Security\AccessControlService::class);
            if (!$ac->isActiveAccount($user)) {
                return \Illuminate\Auth\Access\Response::deny('Akun Anda tidak aktif.');
            }
            // School admins may inspect any student record within their tenant.
            if ($ac->hasRoleGroup($user, 'school_admin')) {
                return \Illuminate\Auth\Access\Response::allow();
            }
            // Non-admin users must belong to the 'parent' role group.
            if (!$ac->hasRoleGroup($user, 'parent')) {
                return \Illuminate\Auth\Access\Response::deny('Akses khusus Orang Tua / Wali.');
            }
            // Verify that the requested student user ID is actually linked to this parent account.
            return $ac->parentOwnsStudentUser($user, $studentUserId)
                ? \Illuminate\Auth\Access\Response::allow()
                : \Illuminate\Auth\Access\Response::deny('Akses ditolak. Siswa ini tidak tertaut dengan akun Orang Tua Anda.');
        });
    }
}
