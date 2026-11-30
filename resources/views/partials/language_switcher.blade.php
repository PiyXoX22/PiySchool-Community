{{--
    Multi-Language Switcher Partial
    Purpose: Renders a language selector supporting 6 locales (ID, EN, ZH, FR, ES, RU) across three UI layout variants.
    Key variables:
      - $variant: Display mode passed by the parent view ('mobile', 'public', or 'dashboard' default).
      - $currentLocale: Active Laravel locale code (defaults to 'id').
      - $locales: Map of supported locale codes, display names, and inline SVG flags.
      - $active: Metadata array for the currently active locale.
      - $switchLabel: Localized "Choose Language" label matching the active locale.
    Main user actions:
      - Open the dropdown (or tap a grid pill on mobile) and click a locale link (route 'lang.switch') to switch the session language.
--}}
@php
    // Determine the active locale and UI variant ('dashboard' is the fallback default)
    $currentLocale = app()->getLocale() ?: 'id';
    $variant = $variant ?? 'dashboard';

    // Supported languages with short code, native display name, and inline flag SVG
    $locales = [
        'id' => [
            'code' => 'ID',
            'name' => 'Bahasa Indonesia',
            'svg' => '<svg class="w-5 h-3.5 rounded-[2px] shadow-xs shrink-0 overflow-hidden inline-block border border-slate-200/70" viewBox="0 0 640 480" aria-hidden="true"><path fill="#e70011" d="M0 0h640v240H0z"/><path fill="#ffffff" d="M0 240h640v240H0z"/></svg>',
        ],
        'en' => [
            'code' => 'EN',
            'name' => 'English',
            'svg' => '<svg class="w-5 h-3.5 rounded-[2px] shadow-xs shrink-0 overflow-hidden inline-block border border-slate-200/70" viewBox="0 0 60 30" aria-hidden="true"><rect width="60" height="30" fill="#012169"/><path d="M0 0 L60 30 M60 0 L0 30" stroke="#fff" stroke-width="6"/><path d="M0 0 L60 30 M60 0 L0 30" stroke="#C8102E" stroke-width="3"/><path d="M30 0 v30 M0 15 h60" stroke="#fff" stroke-width="10"/><path d="M30 0 v30 M0 15 h60" stroke="#C8102E" stroke-width="6"/></svg>',
        ],
        'zh' => [
            'code' => 'ZH',
            'name' => '中文 (Mandarin)',
            'svg' => '<svg class="w-5 h-3.5 rounded-[2px] shadow-xs shrink-0 overflow-hidden inline-block border border-slate-200/70" viewBox="0 0 640 480" aria-hidden="true"><path fill="#de2910" d="M0 0h640v480H0z"/><path fill="#ffde00" d="M128 64l14.8 45.6h47.9l-38.8 28.2 14.8 45.6-38.7-28.1-38.8 28.1 14.8-45.6-38.8-28.2h47.9z"/><path fill="#ffde00" d="M256 32l4.6 14.3h15l-12.1 8.8 4.6 14.3-12.1-8.8-12.1 8.8 4.6-14.3-12.1-8.8h15z"/><path fill="#ffde00" d="M304 80l4.6 14.3h15l-12.1 8.8 4.6 14.3-12.1-8.8-12.1 8.8 4.6-14.3-12.1-8.8h15z"/><path fill="#ffde00" d="M304 144l4.6 14.3h15l-12.1 8.8 4.6 14.3-12.1-8.8-12.1 8.8 4.6-14.3-12.1-8.8h15z"/><path fill="#ffde00" d="M256 192l4.6 14.3h15l-12.1 8.8 4.6 14.3-12.1-8.8-12.1 8.8 4.6-14.3-12.1-8.8h15z"/></svg>',
        ],
        'fr' => [
            'code' => 'FR',
            'name' => 'Français',
            'svg' => '<svg class="w-5 h-3.5 rounded-[2px] shadow-xs shrink-0 overflow-hidden inline-block border border-slate-200/70" viewBox="0 0 640 480" aria-hidden="true"><path fill="#002395" d="M0 0h213.3v480H0z"/><path fill="#ffffff" d="M213.3 0h213.4v480H213.3z"/><path fill="#ed2939" d="M426.7 0H640v480H426.7z"/></svg>',
        ],
        'es' => [
            'code' => 'ES',
            'name' => 'Español',
            'svg' => '<svg class="w-5 h-3.5 rounded-[2px] shadow-xs shrink-0 overflow-hidden inline-block border border-slate-200/70" viewBox="0 0 640 480" aria-hidden="true"><path fill="#aa151b" d="M0 0h640v120H0z"/><path fill="#f1bf00" d="M0 120h640v240H0z"/><path fill="#aa151b" d="M0 360h640v120H0z"/><rect x="145" y="175" width="76" height="130" rx="14" fill="#aa151b" stroke="#8a1116" stroke-width="8"/><rect x="163" y="195" width="40" height="45" fill="#f1bf00"/><circle cx="183" cy="268" r="14" fill="#0039f0"/></svg>',
        ],
        'ru' => [
            'code' => 'RU',
            'name' => 'Русский',
            'svg' => '<svg class="w-5 h-3.5 rounded-[2px] shadow-xs shrink-0 overflow-hidden inline-block border border-slate-200/70" viewBox="0 0 640 480" aria-hidden="true"><path fill="#ffffff" d="M0 0h640v160H0z"/><path fill="#0039a6" d="M0 160h640v160H0z"/><path fill="#d52b1e" d="M0 320h640v160H0z"/></svg>',
        ],
    ];

    // Fallback to Indonesian if the active locale is not in the supported list
    $active = $locales[$currentLocale] ?? $locales['id'];

    // Localized prompt text shown in the mobile header and button tooltips
    $switchLabel = match ($currentLocale) {
        'en' => 'Choose Language',
        'zh' => '语言选择',
        'fr' => 'Choisir la langue',
        'es' => 'Elegir idioma',
        'ru' => 'Выбор языка',
        default => 'Pilih Bahasa',
    };
@endphp

{{-- Variant 1: Mobile Drawer 3-Column Grid Switcher --}}
@if($variant === 'mobile')
    <div class="px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 space-y-2.5" data-no-i18n>
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-600 dark:text-slate-300 flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-brand-900 dark:text-blue-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m10.5 21 5.25-11.25L21 21m-9-3h7.5M3 5.621a48.474 48.474 0 0 1 6-.371m0 0c1.12 0 2.233.038 3.334.114M9 5.25V3m3.334 2.364C11.176 10.658 7.69 15.08 3 17.502m9.334-12.138c.896.061 1.785.147 2.666.257m-4.589 8.495a18.023 18.023 0 0 1-3.827-5.802" />
                </svg>
                <span>{{ $switchLabel }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-brand-900 dark:text-blue-400">
                {!! $active['svg'] !!}
                <span>{{ $active['name'] }}</span>
            </span>
        </div>
        <div class="grid grid-cols-3 gap-1.5">
            @foreach($locales as $locCode => $locInfo)
                <a href="{{ route('lang.switch', $locCode) }}" data-no-spa title="{{ $locInfo['name'] }}"
                    class="inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg text-xs font-bold border transition {{ $currentLocale === $locCode ? 'bg-brand-900 text-white border-brand-900 shadow-sm' : 'bg-white dark:bg-slate-700 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-600 hover:border-brand-300 hover:text-brand-900 dark:hover:text-white' }}">
                    {!! $locInfo['svg'] !!}
                    <span>{{ $locInfo['code'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
{{-- Variant 2: Public Pages / Auth Rounded-XL Dropdown Switcher --}}
@elseif($variant === 'public')
    <div class="relative inline-block shrink-0" data-lang-dropdown data-no-i18n>
        <button type="button" onclick="window.__toggleLangDropdown(this)" aria-haspopup="true" aria-expanded="false"
            title="{{ $switchLabel }} ({{ $active['name'] }})"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-slate-100/95 dark:bg-slate-800/95 hover:bg-slate-200/80 dark:hover:bg-slate-700/80 border border-slate-200/90 dark:border-slate-700 text-slate-800 dark:text-slate-200 text-xs font-extrabold tracking-wide shadow-xs transition-all cursor-pointer">
            {!! $active['svg'] !!}
            <span class="text-[11px]">{{ $active['code'] }}</span>
            <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400 transition-transform duration-150" data-lang-chevron fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
            </svg>
        </button>

        <div data-lang-menu
            class="hidden absolute right-0 mt-2 w-48 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 shadow-xl shadow-slate-900/10 dark:shadow-slate-950/50 p-1.5 z-[70]">
            @foreach($locales as $locCode => $locInfo)
                <a href="{{ route('lang.switch', $locCode) }}" data-no-spa title="{{ $locInfo['name'] }}"
                    class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ $currentLocale === $locCode ? 'bg-blue-50 dark:bg-slate-800 text-brand-900 dark:text-blue-400 font-bold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white' }}">
                    <span class="inline-flex items-center gap-2.5">
                        {!! $locInfo['svg'] !!}
                        <span>{{ $locInfo['name'] }}</span>
                    </span>
                    @if($currentLocale === $locCode)
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
{{-- Variant 3: Dashboard Topbar Pill Dropdown Switcher (Default) --}}
@else
    <div class="relative inline-block shrink-0" data-lang-dropdown data-no-i18n>
        <button type="button" onclick="window.__toggleLangDropdown(this)" aria-haspopup="true" aria-expanded="false"
            title="{{ $switchLabel }} ({{ $active['name'] }})"
            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200/80 dark:bg-slate-800 dark:hover:bg-slate-700 border border-slate-200/80 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-extrabold tracking-wide shadow-xs transition-all cursor-pointer">
            {!! $active['svg'] !!}
            <span class="text-[11px]">{{ $active['code'] }}</span>
            <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400 transition-transform duration-150" data-lang-chevron fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
            </svg>
        </button>

        <div data-lang-menu
            class="hidden absolute right-0 mt-2 w-48 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-700 shadow-xl shadow-slate-900/15 p-1.5 z-[70]">
            @foreach($locales as $locCode => $locInfo)
                <a href="{{ route('lang.switch', $locCode) }}" data-no-spa title="{{ $locInfo['name'] }}"
                    class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold transition-colors {{ $currentLocale === $locCode ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 font-bold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span class="inline-flex items-center gap-2.5">
                        {!! $locInfo['svg'] !!}
                        <span>{{ $locInfo['name'] }}</span>
                    </span>
                    @if($currentLocale === $locCode)
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
@endif

{{-- Dropdown Toggle & Auto-Close Script (rendered once per page even if partial is included multiple times) --}}
@once
<script>
    if (typeof window.__toggleLangDropdown !== 'function') {
        // Toggle the clicked language dropdown and close any other open language dropdowns
        window.__toggleLangDropdown = function (btn) {
            var wrap = btn.closest('[data-lang-dropdown]');
            if (!wrap) return;
            var menu = wrap.querySelector('[data-lang-menu]');
            var chevron = wrap.querySelector('[data-lang-chevron]');
            if (!menu) return;

            var isOpening = menu.classList.contains('hidden');

            // Close all other open language menus before opening the target one
            document.querySelectorAll('[data-lang-dropdown]').forEach(function (other) {
                if (other !== wrap) {
                    var om = other.querySelector('[data-lang-menu]');
                    var oc = other.querySelector('[data-lang-chevron]');
                    var ob = other.querySelector('button[aria-haspopup]');
                    if (om) om.classList.add('hidden');
                    if (oc) oc.style.transform = '';
                    if (ob) ob.setAttribute('aria-expanded', 'false');
                }
            });

            if (isOpening) {
                menu.classList.remove('hidden');
                if (chevron) chevron.style.transform = 'rotate(180deg)';
                btn.setAttribute('aria-expanded', 'true');
            } else {
                menu.classList.add('hidden');
                if (chevron) chevron.style.transform = '';
                btn.setAttribute('aria-expanded', 'false');
            }
        };

        // Close all open language dropdowns when clicking outside
        document.addEventListener('click', function (e) {
            if (!e.target.closest('[data-lang-dropdown]')) {
                document.querySelectorAll('[data-lang-dropdown]').forEach(function (wrap) {
                    var m = wrap.querySelector('[data-lang-menu]');
                    var c = wrap.querySelector('[data-lang-chevron]');
                    var b = wrap.querySelector('button[aria-haspopup]');
                    if (m) m.classList.add('hidden');
                    if (c) c.style.transform = '';
                    if (b) b.setAttribute('aria-expanded', 'false');
                });
            }
        });

        // Close all open language dropdowns when pressing the Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('[data-lang-dropdown]').forEach(function (wrap) {
                    var m = wrap.querySelector('[data-lang-menu]');
                    var c = wrap.querySelector('[data-lang-chevron]');
                    var b = wrap.querySelector('button[aria-haspopup]');
                    if (m) m.classList.add('hidden');
                    if (c) c.style.transform = '';
                    if (b) b.setAttribute('aria-expanded', 'false');
                });
            }
        });
    }
</script>
@endonce
