<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocaleMiddleware;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\File;

/**
 * Manages application localization (language switching and JSON dictionary delivery).
 *
 * Supports Indonesian (`id`), English (`en`), Mandarin (`zh`), French (`fr`),
 * Spanish (`es`), and Russian (`ru`), persisting the user's choice in both
 * the session and a long-lived cookie.
 */
class LanguageController extends Controller
{
    /**
     * Switch the active application language (`id` / `en` / `zh` / `fr` / `es` / `ru`).
     *
     * Validates the requested locale against {@see SetLocaleMiddleware::SUPPORTED_LOCALES},
     * updates the session, Laravel's translator locale, Carbon's date locale, and queues
     * a 1-year cookie. Returns JSON for AJAX requests or redirects back for standard requests.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request.
     * @param  string                    $locale   Requested 2-letter locale code.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function switch(Request $request, string $locale)
    {
        // Normalize the locale string and fall back to Indonesian ('id') if unsupported.
        $locale = strtolower(trim($locale));
        if (!in_array($locale, SetLocaleMiddleware::SUPPORTED_LOCALES, true)) {
            $locale = 'id';
        }

        // Persist the user's manual choice in session so auto-detection will not override it.
        session([
            'locale' => $locale,
            'locale_auto_detected' => false,
        ]);
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        // Queue a 365-day cookie so the preference survives across sessions.
        Cookie::queue(Cookie::make('piyschool_locale', $locale, 60 * 24 * 365, '/', null, false, false));

        // Respond with JSON metadata if requested asynchronously by frontend scripts.
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'locale' => $locale,
                'label' => match ($locale) {
                    'en' => 'English',
                    'zh' => '中文 (Mandarin)',
                    'fr' => 'Français',
                    'es' => 'Español',
                    'ru' => 'Русский',
                    default => 'Bahasa Indonesia',
                },
            ]);
        }

        // Redirect back to the previous page (or '/' if no Referer header is present).
        return redirect()->back(302, [], url('/'));
    }

    /**
     * Serve the JSON language dictionary for frontend/SPA translation.
     *
     * Reads `lang/{locale}.json` and returns it with a 1-hour public cache header.
     *
     * @param  string  $locale  Requested 2-letter locale code.
     * @return \Illuminate\Http\JsonResponse
     */
    public function dictionary(string $locale)
    {
        // Normalize the locale and fall back to 'id' if not in the supported list.
        $locale = strtolower(trim($locale));
        if (!in_array($locale, SetLocaleMiddleware::SUPPORTED_LOCALES, true)) {
            $locale = 'id';
        }

        // Return an empty JSON object if the language file does not exist yet.
        $path = lang_path("{$locale}.json");
        if (!File::exists($path)) {
            return response()->json((object) []);
        }

        // Decode and re-encode with unescaped Unicode/slashes and HTTP caching headers.
        $decoded = json_decode(File::get($path), true) ?: [];

        return response()->json($decoded, 200, [
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
