{{--
    Client-Side Internationalization (i18n) Bootstrap Partial
    Purpose: Exposes the active locale and translation dictionary to window globals and loads the client-side translation engine for non-default locales.
    Key variables:
      - $activeErpLocale: Currently active application locale code (defaults to 'id').
      - $erpDictPayload: Decoded associative array of translated strings from lang/{locale}.json.
    Main behavior:
      - Sets window.__ERP_LOCALE__ on every page; when the locale is not 'id', also injects window.__ERP_DICT__ and loads public/assets/i18n-engine.js.
--}}
@php
    // Resolve active locale (Indonesian 'id' is the base source language)
    $activeErpLocale = app()->getLocale() ?: 'id';
    $erpDictPayload = [];

    // Load the JSON translation dictionary only when a non-default locale is active
    if ($activeErpLocale !== 'id') {
        $dictPath = lang_path("{$activeErpLocale}.json");
        if (is_file($dictPath)) {
            $erpDictPayload = json_decode((string) file_get_contents($dictPath), true) ?: [];
        }
    }
@endphp

{{-- Expose active locale and translation dictionary globals for client-side scripts --}}
<script>
    // Active language code used by JS helpers (e.g. toast notifications and export queue)
    window.__ERP_LOCALE__ = @json($activeErpLocale);
    @if($activeErpLocale !== 'id')
    // Key-value translation lookup table consumed by window.erpTranslateText
    window.__ERP_DICT__ = @json($erpDictPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @endif
</script>

{{-- Load the DOM translation engine script only when translating away from the default 'id' locale --}}
@if($activeErpLocale !== 'id')
<script defer src="{{ asset('assets/i18n-engine.js') }}?v={{ @filemtime(public_path('assets/i18n-engine.js')) ?: time() }}"></script>
@endif

