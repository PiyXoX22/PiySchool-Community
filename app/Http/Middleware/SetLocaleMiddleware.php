<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves and applies the active application and Carbon date locale for each request.
 *
 * Priority order: explicit user preference (session or cookie) -> GeoIP country header
 * or cached public IP lookup -> browser Accept-Language header -> default app locale.
 */
class SetLocaleMiddleware
{
    /**
     * List of locale codes supported by PiySchool Community Edition.
     *
     * @var array<int, string>
     */
    public const SUPPORTED_LOCALES = ['id', 'en', 'zh', 'fr', 'es', 'ru'];

    /**
     * ISO 3166-1 alpha-2 country codes mapped to supported application locales.
     *
     * @var array<string, string>
     */
    private const COUNTRY_LOCALE_MAP = [
        // Indonesia
        'ID' => 'id',

        // Mandarin (Chinese)
        'CN' => 'zh',
        'TW' => 'zh',
        'HK' => 'zh',
        'MO' => 'zh',

        // French (Francophone countries & territories)
        'FR' => 'fr',
        'MC' => 'fr',
        'LU' => 'fr',
        'CI' => 'fr',
        'SN' => 'fr',
        'CM' => 'fr',
        'CD' => 'fr',
        'CG' => 'fr',
        'MG' => 'fr',
        'ML' => 'fr',
        'BF' => 'fr',
        'NE' => 'fr',
        'TD' => 'fr',
        'GN' => 'fr',
        'BJ' => 'fr',
        'TG' => 'fr',
        'GA' => 'fr',
        'HT' => 'fr',
        'RE' => 'fr',
        'GP' => 'fr',
        'MQ' => 'fr',
        'GF' => 'fr',
        'PF' => 'fr',
        'NC' => 'fr',

        // Spanish (Hispanophone countries)
        'ES' => 'es',
        'MX' => 'es',
        'AR' => 'es',
        'CO' => 'es',
        'PE' => 'es',
        'VE' => 'es',
        'CL' => 'es',
        'EC' => 'es',
        'GT' => 'es',
        'CU' => 'es',
        'BO' => 'es',
        'DO' => 'es',
        'HN' => 'es',
        'PY' => 'es',
        'SV' => 'es',
        'NI' => 'es',
        'CR' => 'es',
        'PA' => 'es',
        'UY' => 'es',
        'PR' => 'es',
        'GQ' => 'es',

        // Russian (Russophone & CIS countries)
        'RU' => 'ru',
        'BY' => 'ru',
        'KZ' => 'ru',
        'KG' => 'ru',
        'TJ' => 'ru',
        'UZ' => 'ru',
        'AM' => 'ru',
        'AZ' => 'ru',
        'MD' => 'ru',

        // English-speaking countries
        'US' => 'en',
        'GB' => 'en',
        'UK' => 'en',
        'AU' => 'en',
        'NZ' => 'en',
        'IE' => 'en',
        'PH' => 'en',
        'IN' => 'en',
        'ZA' => 'en',
        'NG' => 'en',
        'KE' => 'en',
        'GH' => 'en',
        'MY' => 'en',
    ];

    /**
     * Multilingual countries where browser Accept-Language refines the choice.
     *
     * @var array<string, array<int, string>>
     */
    private const MULTILINGUAL_COUNTRIES = [
        'CA' => ['fr', 'en'],
        'BE' => ['fr', 'en'],
        'CH' => ['fr', 'en'],
        'SG' => ['zh', 'en', 'id'],
    ];

    /**
     * Determine and apply the request's locale on both Laravel's translator and Carbon.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @param  \Closure                  $next     Next middleware/handler in the pipeline.
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Explicit user preference (session or cookie) always takes highest priority.
        $locale = session('locale') ?? $request->cookie('piyschool_locale');

        // 2. First-time visitor: auto-detect language from visitor's country/region and cache it in session.
        if (!is_string($locale) || !in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = $this->detectLocaleFromRegion($request);

            if ($request->hasSession()) {
                session([
                    'locale' => $locale,
                    'locale_auto_detected' => true,
                ]);
            }
        }

        // 3. Final safety guard: ensure the resolved locale is supported before applying it.
        if (!is_string($locale) || !in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = config('app.locale', 'id');
        }

        // Apply the locale globally to Laravel translations and Carbon date formatting.
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    /**
     * Detect visitor's best locale from CDN/Proxy GeoIP headers, cached IP geolocation,
     * and browser Accept-Language header.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @return string Two-letter supported locale code.
     */
    protected function detectLocaleFromRegion(Request $request): string
    {
        $countryCode = $this->detectCountryCode($request);
        $browserLocale = $this->detectFromAcceptLanguage($request);

        if ($countryCode !== null) {
            // For multilingual countries (CA, BE, CH, SG), prefer matching browser language.
            if (isset(self::MULTILINGUAL_COUNTRIES[$countryCode])) {
                $allowed = self::MULTILINGUAL_COUNTRIES[$countryCode];
                if ($browserLocale !== null && in_array($browserLocale, $allowed, true)) {
                    return $browserLocale;
                }
                return 'en';
            }

            // Direct country -> locale mapping.
            if (isset(self::COUNTRY_LOCALE_MAP[$countryCode])) {
                return self::COUNTRY_LOCALE_MAP[$countryCode];
            }

            // Other international countries: use browser language if supported, otherwise English.
            return $browserLocale ?? 'en';
        }

        // No GeoIP country header/lookup available: fall back to browser Accept-Language.
        if ($browserLocale !== null) {
            return $browserLocale;
        }

        return (string) config('app.locale', 'id');
    }

    /**
     * Resolve ISO 3166-1 alpha-2 country code via reverse-proxy headers or cached IP lookup.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @return string|null Two-letter uppercase country code, or null if unavailable.
     */
    protected function detectCountryCode(Request $request): ?string
    {
        // Layer 1: Instant CDN / Reverse Proxy GeoIP headers (Cloudflare, Vercel, CloudFront, Nginx).
        $geoHeaders = [
            'CF-IPCountry',
            'X-Vercel-IP-Country',
            'CloudFront-Viewer-Country',
            'X-Country-Code',
            'GeoIP-Country-Code',
            'X-Geo-Country',
        ];

        foreach ($geoHeaders as $header) {
            $val = strtoupper(trim((string) $request->header($header, '')));
            // Exclude unknown ('XX') and Tor exit node ('T1') sentinel values.
            if (preg_match('/^[A-Z]{2}$/', $val) && !in_array($val, ['XX', 'T1'], true)) {
                return $val;
            }
        }

        // Layer 2: Cached public IP geolocation (skipped for localhost, private LAN IPs, and unit tests).
        if (app()->runningUnitTests()) {
            return null;
        }

        $ip = $request->ip();
        if (!is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        // Cache the resolved country per IP for 24 hours (86400 seconds) to avoid repeated HTTP lookups.
        return Cache::remember("geoip_country:{$ip}", 86400, function () use ($ip): ?string {
            // Primary GeoIP lookup via ip-api.com with short timeouts.
            try {
                $res = Http::timeout(1.2)->connectTimeout(0.8)->get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'status,countryCode',
                ]);
                if ($res->successful() && ($res->json('status') === 'success')) {
                    $code = strtoupper(trim((string) $res->json('countryCode', '')));
                    if (preg_match('/^[A-Z]{2}$/', $code)) {
                        return $code;
                    }
                }
            } catch (\Throwable $e) {
                // Silent fallback so page load is never delayed or broken.
            }

            // Secondary GeoIP fallback via ipwho.is if primary service fails or times out.
            try {
                $res = Http::timeout(1.2)->connectTimeout(0.8)->get("https://ipwho.is/{$ip}");
                if ($res->successful() && $res->json('success') === true) {
                    $code = strtoupper(trim((string) $res->json('country_code', '')));
                    if (preg_match('/^[A-Z]{2}$/', $code)) {
                        return $code;
                    }
                }
            } catch (\Throwable $e) {
                // Silent fallback so page load continues smoothly.
            }

            return null;
        });
    }

    /**
     * Parse RFC 9110 Accept-Language header sorted by quality weight (q).
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @return string|null Best matching supported locale, or null if none matched.
     */
    protected function detectFromAcceptLanguage(Request $request): ?string
    {
        $header = trim((string) $request->header('Accept-Language', ''));
        if ($header === '') {
            return null;
        }

        // Ignore Symfony's synthetic default Accept-Language in automated unit tests.
        if (app()->runningUnitTests() && strtolower($header) === 'en-us,en;q=0.5') {
            return null;
        }

        // Split comma-separated language tags and extract each item's quality factor (q).
        $candidates = [];
        foreach (explode(',', $header) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $segments = explode(';', $part);
            $tag = strtolower(trim($segments[0]));
            $q = 1.0;
            for ($i = 1; $i < count($segments); $i++) {
                $seg = trim($segments[$i]);
                if (str_starts_with(strtolower($seg), 'q=')) {
                    $q = (float) substr($seg, 2);
                }
            }
            if ($q > 0) {
                // Extract primary language subtag (e.g., "en-US" -> "en").
                $primary = explode('-', str_replace('_', '-', $tag))[0];
                // Normalize legacy/variant ISO codes (Indonesian 'in', Chinese variants).
                if ($primary === 'in') {
                    $primary = 'id';
                } elseif (in_array($primary, ['zh', 'cmn', 'yue'], true)) {
                    $primary = 'zh';
                }
                $candidates[] = ['lang' => $primary, 'q' => $q];
            }
        }

        // Sort language candidates from highest quality weight to lowest.
        usort($candidates, fn ($a, $b) => $b['q'] <=> $a['q']);

        // Return the highest-priority language supported by this application.
        foreach ($candidates as $cand) {
            if (in_array($cand['lang'], self::SUPPORTED_LOCALES, true)) {
                return $cand['lang'];
            }
        }

        return null;
    }
}
