<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Global HTTP security middleware that blocks probing for sensitive files
 * and attaches defensive security headers (CSP, HSTS, X-Frame-Options, etc.)
 * to every outgoing response.
 */
class SecurityHeaders
{
    /**
     * Handle an incoming request, reject probes for sensitive artifacts,
     * and append security headers to the response.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @param  \Closure                  $next     Next middleware/handler in the pipeline.
     * @return mixed Response with security headers applied.
     */
    public function handle(Request $request, Closure $next)
    {
        // 1. Block direct URL probing for environment files, git metadata, dumps, logs, and debug scripts.
        $uri = rawurldecode($request->getRequestUri());
        if (preg_match('/(?:\.env|\.git|\.aws|\.docker|composer\.(?:json|lock)|package\.(?:json|lock)|artisan|phpunit\.xml|routes\.json|schema\.json|drop_tables|poc_|dump\.php|diagnostic\.php|get_db_details|\.sql$|\.sqlite$|\.log$|\.bak$|\.old$)/i', $uri)) {
            abort(404);
        }

        // Forward the request through the rest of the application pipeline.
        $response = $next($request);

        // 2. Attach enterprise browser security headers when the response supports ->header().
        if (method_exists($response, 'header')) {
            // Prevent clickjacking, MIME-sniffing, and cross-domain Adobe policy loading.
            $response->header('X-Frame-Options', 'DENY');
            $response->header('X-Content-Type-Options', 'nosniff');
            $response->header('X-XSS-Protection', '1; mode=block');
            $response->header('X-Permitted-Cross-Domain-Policies', 'none');
            $response->header('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
            $response->header('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(self), payment=(self)');
            $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

            // Automatically upgrade insecure HTTP subresources when served over HTTPS or behind a TLS tunnel.
            $upgradeInsecure = ($request->isSecure() || $request->header('x-forwarded-proto') === 'https' || str_contains($request->getHttpHost(), 'trycloudflare.com')) ? 'upgrade-insecure-requests; ' : '';

            // Build the Content-Security-Policy allowing trusted CDNs, Google Fonts, and YouTube embeds.
            $csp = $upgradeInsecure
                 . "default-src 'self' 'unsafe-inline' 'unsafe-eval' https://fonts.googleapis.com https://fonts.gstatic.com https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; "
                 . "frame-src 'self' https://www.youtube.com https://youtube.com https://www.youtube-nocookie.com; "
                 . "connect-src 'self' blob: data: https: https://www.youtube.com https://youtube.com; "
                 . "img-src 'self' data: blob: https: https://i.ytimg.com https://img.youtube.com; "
                 . "media-src 'self' blob: data: https:; "
                 . "worker-src 'self' blob:; "
                 . "object-src 'none'; "
                 . "base-uri 'self';";

            $response->header('Content-Security-Policy', $csp);
            $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        return $response;
    }
}
