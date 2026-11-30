<?php

/**
 * Laravel 12 Application Bootstrap File.
 *
 * Configures the application base path, HTTP/console routing files, health-check
 * endpoint, global/web middleware pipeline, and exception handling hooks before
 * returning the booted Application instance.
 */

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    // Register web routes, Artisan console commands, and the built-in `/up` health check.
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    // Configure global, route-aliased, and web-group middleware behavior.
    ->withMiddleware(function (Middleware $middleware) {
        // Trust reverse proxies (Nginx, Cloudflare Tunnel, Load Balancers) for accurate HTTPS & client IP detection.
        $middleware->trustProxies(at: '*');

        // Prepend global security headers and block access to sensitive dotfiles (.env, .git).
        $middleware->prepend(\App\Http\Middleware\SecurityHeaders::class);

        // Register custom route middleware aliases used by authenticated application routes.
        $middleware->alias([
            'auth.session' => \App\Http\Middleware\AuthSession::class,
        ]);

        // Append localization and Spatie permission team/school context resolution to all web requests.
        $middleware->web(append: [
            \App\Http\Middleware\SetLocaleMiddleware::class,
            \App\Http\Middleware\SpatieTeamResolverMiddleware::class,
        ]);
    })
    // Register custom exception rendering or reporting callbacks if needed.
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
