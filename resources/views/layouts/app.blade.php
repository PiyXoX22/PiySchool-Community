{{--
    Master Authenticated Application Layout (PiySchool Community Edition)
    Purpose: Provides the global shell for all dashboard pages including dark/light theme, accent color presets,
             collapsible sidebar, top navigation bar, SPA page-swap engine, announcement banners, and global partials.
    Key variables:
      - $title: Optional page title override rendered in <title> and Open Graph meta tags.
      - $topSchoolId, $topActiveSchool: Active single-school record shown in the top bar badge.
      - $activeSchoolAnn: Most recent active internal school announcement matching the user's audience role.
      - $globalAnnouncement, $showAnnouncement: System-wide announcement modal shown once per user session.
    Main user actions:
      - Toggle dark mode, switch UI accent colors, switch language, collapse/expand sidebar, open profile menu,
        launch the role-based product tour, and navigate seamlessly via the SPA engine.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" x-data="{
    darkMode: localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches),

    init() {
        this.darkMode
            ? document.documentElement.classList.add('dark')
            : document.documentElement.classList.remove('dark');
        document.documentElement.setAttribute('data-accent', this.accentColor || 'blue');
    },

    toggleDarkMode() {
        this.darkMode = !this.darkMode;

        if (this.darkMode) {
            document.documentElement.classList.add('dark');
            localStorage.setItem('theme','dark');
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme','light');
        }
        window.dispatchEvent(new CustomEvent('erp-theme-change', { detail: { dark: this.darkMode } }));
    },

    accentColor: localStorage.getItem('simaset_accent') || 'blue',
    accentClasses: {
        blue: {
            bg: 'bg-blue-600 hover:bg-blue-700 text-white',
            solidBtn: 'bg-blue-600 hover:bg-blue-700 text-white shadow-sm',
            softBtn: 'bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 hover:bg-blue-100 dark:hover:bg-blue-900/60',
            badge: 'bg-blue-50 dark:bg-blue-950/50 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800/70',
            text: 'text-blue-600 dark:text-blue-400',
            textD: 'text-blue-700 dark:text-blue-300',
            activeBg: 'bg-blue-100 dark:bg-blue-950/50',
            border: 'border-blue-500 dark:border-blue-400',
            ring: 'ring-blue-500/30',
            glow: 'shadow-blue-500/25',
            focus: 'focus:ring-blue-500 focus:border-blue-500',
            from: 'from-blue-600',
            to: 'to-cyan-500',
            hoverText: 'hover:text-blue-600 dark:hover:text-blue-400',
            hoverBg: 'hover:bg-slate-100 dark:hover:bg-slate-800',
            subActive: 'text-blue-600 dark:text-blue-400 font-semibold bg-blue-50/50 dark:bg-blue-950/30'
        },
        indigo: {
            bg: 'bg-indigo-600 hover:bg-indigo-700 text-white',
            solidBtn: 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm',
            softBtn: 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100 dark:hover:bg-indigo-900/60',
            badge: 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-800/70',
            text: 'text-indigo-600 dark:text-indigo-400',
            textD: 'text-indigo-700 dark:text-indigo-300',
            activeBg: 'bg-indigo-100 dark:bg-indigo-950/50',
            border: 'border-indigo-500 dark:border-indigo-400',
            ring: 'ring-indigo-500/30',
            glow: 'shadow-indigo-500/25',
            focus: 'focus:ring-indigo-500 focus:border-indigo-500',
            from: 'from-indigo-600',
            to: 'to-purple-500',
            hoverText: 'hover:text-indigo-600 dark:hover:text-indigo-400',
            hoverBg: 'hover:bg-slate-100 dark:hover:bg-slate-800',
            subActive: 'text-indigo-600 dark:text-indigo-400 font-semibold bg-indigo-50/50 dark:bg-indigo-950/30'
        },
        emerald: {
            bg: 'bg-emerald-600 hover:bg-emerald-700 text-white',
            solidBtn: 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm',
            softBtn: 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/60',
            badge: 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/70',
            text: 'text-emerald-600 dark:text-emerald-400',
            textD: 'text-emerald-700 dark:text-emerald-300',
            activeBg: 'bg-emerald-100 dark:bg-emerald-950/50',
            border: 'border-emerald-500 dark:border-emerald-400',
            ring: 'ring-emerald-500/30',
            glow: 'shadow-emerald-500/25',
            focus: 'focus:ring-emerald-500 focus:border-emerald-500',
            from: 'from-emerald-600',
            to: 'to-teal-500',
            hoverText: 'hover:text-emerald-600 dark:hover:text-emerald-400',
            hoverBg: 'hover:bg-slate-100 dark:hover:bg-slate-800',
            subActive: 'text-emerald-600 dark:text-emerald-400 font-semibold bg-emerald-50/50 dark:bg-emerald-950/30'
        },
        amber: {
            bg: 'bg-amber-600 hover:bg-amber-700 text-white',
            solidBtn: 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm',
            softBtn: 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 hover:bg-amber-100 dark:hover:bg-amber-900/60',
            badge: 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/70',
            text: 'text-amber-600 dark:text-amber-400',
            textD: 'text-amber-700 dark:text-amber-300',
            activeBg: 'bg-amber-100 dark:bg-amber-950/50',
            border: 'border-amber-500 dark:border-amber-400',
            ring: 'ring-amber-500/30',
            glow: 'shadow-amber-500/25',
            focus: 'focus:ring-amber-500 focus:border-amber-500',
            from: 'from-amber-600',
            to: 'to-orange-500',
            hoverText: 'hover:text-amber-600 dark:hover:text-amber-400',
            hoverBg: 'hover:bg-slate-100 dark:hover:bg-slate-800',
            subActive: 'text-amber-600 dark:text-amber-400 font-semibold bg-amber-50/50 dark:bg-amber-950/30'
        },
        rose: {
            bg: 'bg-rose-600 hover:bg-rose-700 text-white',
            solidBtn: 'bg-rose-600 hover:bg-rose-700 text-white shadow-sm',
            softBtn: 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 hover:bg-rose-100 dark:hover:bg-rose-900/60',
            badge: 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/70',
            text: 'text-rose-600 dark:text-rose-400',
            textD: 'text-rose-700 dark:text-rose-300',
            activeBg: 'bg-rose-100 dark:bg-rose-950/50',
            border: 'border-rose-500 dark:border-rose-400',
            ring: 'ring-rose-500/30',
            glow: 'shadow-rose-500/25',
            focus: 'focus:ring-rose-500 focus:border-rose-500',
            from: 'from-rose-600',
            to: 'to-pink-500',
            hoverText: 'hover:text-rose-600 dark:hover:text-rose-400',
            hoverBg: 'hover:bg-slate-100 dark:hover:bg-slate-800',
            subActive: 'text-rose-600 dark:text-rose-400 font-semibold bg-rose-50/50 dark:bg-rose-950/30'
        },
        purple: {
            bg: 'bg-purple-600 hover:bg-purple-700 text-white',
            solidBtn: 'bg-purple-600 hover:bg-purple-700 text-white shadow-sm',
            softBtn: 'bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800 hover:bg-purple-100 dark:hover:bg-purple-900/60',
            badge: 'bg-purple-50 dark:bg-purple-950/50 text-purple-700 dark:text-purple-300 border border-purple-200/80 dark:border-purple-800/70',
            text: 'text-purple-600 dark:text-purple-400',
            textD: 'text-purple-700 dark:text-purple-300',
            activeBg: 'bg-purple-100 dark:bg-purple-950/50',
            border: 'border-purple-500 dark:border-purple-400',
            ring: 'ring-purple-500/30',
            glow: 'shadow-purple-500/25',
            focus: 'focus:ring-purple-500 focus:border-purple-500',
            from: 'from-purple-600',
            to: 'to-indigo-500',
            hoverText: 'hover:text-purple-600 dark:hover:text-purple-400',
            hoverBg: 'hover:bg-slate-100 dark:hover:bg-slate-800',
            subActive: 'text-purple-600 dark:text-purple-400 font-semibold bg-purple-50/50 dark:bg-purple-950/30'
        },
        /* Monochrome accent: preserve readable text contrast in both light and dark modes */
        mono: {
            bg: 'bg-slate-900 hover:bg-slate-800 dark:bg-slate-100 dark:hover:bg-white text-white dark:text-slate-900',
            solidBtn: 'bg-slate-900 hover:bg-slate-800 dark:bg-slate-100 dark:hover:bg-white text-white dark:text-slate-900 shadow-sm',
            softBtn: 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700',
            badge: 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-300 dark:border-slate-700',
            text: 'text-slate-900 dark:text-slate-100',
            textD: 'text-slate-800 dark:text-slate-200',
            activeBg: 'bg-slate-200/70 dark:bg-slate-800/60',
            border: 'border-slate-900 dark:border-slate-200',
            ring: 'ring-slate-500/30',
            glow: 'shadow-slate-500/20',
            focus: 'focus:ring-slate-900 dark:focus:ring-slate-100',
            from: 'from-slate-900 dark:from-slate-200',
            to: 'to-slate-500 dark:to-slate-400',
            hoverText: 'hover:text-slate-900 dark:hover:text-slate-100',
            hoverBg: 'hover:bg-slate-100 dark:hover:bg-slate-800/40',
            subActive: 'text-slate-900 dark:text-slate-100 font-semibold bg-slate-200/50 dark:bg-slate-800/40'
        },
    },
    changeAccent(color) {
        this.accentColor = color;
        document.documentElement.setAttribute('data-accent', color);
        localStorage.setItem('simaset_accent', color);
        window.dispatchEvent(new CustomEvent('erp-accent-change', { detail: { color } }));
    },
    menuOpen: {
        academic: {{ request()->routeIs('academic-years.*', 'semesters.*', 'departments.*', 'classrooms.*', 'subjects.*', 'curriculums.*', 'students.*', 'users.index-parent*', 'schedules.*', 'courses.*', 'materials.*', 'assignments.*', 'attendances.*', 'grades.*', 'promotions.*') ? 'true' : 'false' }},
        employee: {{ request()->routeIs('teachers.*', 'users.index-employee*', 'staff-attendances.*', 'teacher-evaluations.*') ? 'true' : 'false' }},
        library: {{ request()->routeIs('library.*') ? 'true' : 'false' }},
        arsip: {{ request()->routeIs('arsip.*') ? 'true' : 'false' }}
    },

    sidebarCollapsed: localStorage.getItem('sidebar_collapsed') === 'true',
    sidebarOpenMobile: false,
    toggleSidebar() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        localStorage.setItem('sidebar_collapsed', this.sidebarCollapsed);
    }
}">

{{-- Document Head: Pre-paint Theme Initialization, SEO/PWA Meta Tags, Fonts, Tailwind & Global Styles --}}
<head>
    <script>
        // Apply saved dark mode and accent attribute before first paint to avoid flash of unstyled content (FOUC)
        (function() {
            try {
                var theme = localStorage.getItem('theme');
                var accent = localStorage.getItem('simaset_accent') || 'blue';
                document.documentElement.setAttribute('data-accent', accent);
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (theme === 'dark' || (!theme && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(request()->isSecure() || str_contains(request()->url(), 'https://') || request()->header('x-forwarded-proto') === 'https' || str_contains(request()->getHttpHost(), 'trycloudflare.com'))
        <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    @endif
    <title>{{ $title ?? 'PiySchool Community — Sistem Informasi Sekolah Open Source' }}</title>
    <meta name="description" content="PiySchool Community Edition — Sistem Informasi Sekolah Single-School Open Source (AGPL-3.0) untuk akademik, presensi token, E-Rapor PDF, perpustakaan, dan arsip TU.">
    <meta name="keywords" content="PiySchool Community, Open Source School ERP, Sistem Informasi Sekolah, E-Rapor">
    <meta name="author" content="PiySchool">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/logo.png') }}">

    {{-- Open Graph / Facebook / WhatsApp Preview --}}
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title ?? 'PiySchool Community — Sistem Informasi Sekolah Open Source' }}">
    <meta property="og:description" content="PiySchool Community Edition — Sistem Informasi Sekolah Single-School Open Source (AGPL-3.0) untuk akademik, presensi token, E-Rapor PDF, perpustakaan, dan arsip TU.">
    <meta property="og:image" content="{{ asset('assets/logo.png') }}">
    <meta property="og:image:alt" content="PiySchool Community Edition">
    <meta property="og:site_name" content="PiySchool Community">
    <meta property="og:locale" content="id_ID">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary">
    <meta name="twitter:url" content="{{ url()->current() }}">
    <meta name="twitter:title" content="{{ $title ?? 'PiySchool Community — Sistem Informasi Sekolah Open Source' }}">
    <meta name="twitter:description" content="PiySchool Community Edition — Sistem Informasi Sekolah Single-School Open Source (AGPL-3.0).">
    <meta name="twitter:image" content="{{ asset('assets/logo.png') }}">

    {{-- PWA configuration tags (M12) --}}
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PiySchool">

    {{-- Register PWA Service Worker after page load for offline shell caching --}}
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').then((reg) => {
                    console.log('ServiceWorker registered:', reg.scope);
                }).catch((err) => {
                    console.error('ServiceWorker registration failed:', err);
                });
            });
        }
    </script>

    <!-- Google Fonts: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Free CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Tailwind Config -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Configure class-based dark mode, Outfit font, and CSS-variable-driven dynamic accent tokens
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            DEFAULT: 'var(--erp-accent, #2563eb)',
                            50: 'var(--erp-accent-50, #eff6ff)',
                            500: 'var(--erp-accent, #2563eb)',
                            600: 'var(--erp-accent, #2563eb)',
                            700: 'var(--erp-accent-hover, #1d4ed8)',
                        },
                        brand: {
                            50: 'var(--erp-accent-50, #eff6ff)',
                            100: 'var(--erp-accent-light, #dbeafe)',
                            200: 'rgba(var(--erp-accent-rgb, 37, 99, 235), 0.25)',
                            300: 'rgba(var(--erp-accent-rgb, 37, 99, 235), 0.4)',
                            400: 'rgba(var(--erp-accent-rgb, 37, 99, 235), 0.6)',
                            500: 'var(--erp-accent, #3b82f6)',
                            600: 'var(--erp-accent, #2563eb)',
                            700: 'var(--erp-accent-hover, #1d4ed8)',
                            800: 'var(--erp-accent-hover, #1e40af)',
                            900: '#0f172a',
                            950: '#020617',
                        }
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }

        /* Lock HTML & Body to strictly 100% height and prevent double scrollbars */
        html, body {
            height: 100% !important;
            max-height: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: hidden !important;
        }

        /* Allow natural page flow & unhide print contents when printing */
        @media print {
            html, body {
                height: auto !important;
                max-height: none !important;
                overflow: visible !important;
                background: #ffffff !important;
                color: #0f172a !important;
            }
            aside, header, #sidebar, #sidebar-backdrop, #topbar {
                display: none !important;
            }
        }

        /* Global Theme Foundation & Dark Mode Fallbacks */
        html.dark, html.dark body {
            background-color: #020617 !important;
            color: #f8fafc !important;
            color-scheme: dark;
        }

        html.dark #app-main-content {
            background-color: #020617;
            color: #f8fafc;
        }

        /* Universal dark mode fallbacks for panels, tables, and inputs */
        html.dark .bg-white {
            background-color: #0f172a !important;
        }

        html.dark .bg-slate-50, html.dark .bg-gray-50 {
            background-color: #090d16 !important;
        }

        html.dark .bg-slate-100, html.dark .bg-gray-100 {
            background-color: #1e293b !important;
        }

        html.dark .text-slate-900, html.dark .text-slate-800, html.dark .text-gray-900, html.dark .text-gray-800 {
            color: #f8fafc !important;
        }

        html.dark .text-slate-700, html.dark .text-slate-600, html.dark .text-gray-700, html.dark .text-gray-600 {
            color: #cbd5e1 !important;
        }

        html.dark .text-slate-500, html.dark .text-gray-500 {
            color: #94a3b8 !important;
        }

        html.dark .border-slate-200, html.dark .border-slate-100, html.dark .border-gray-200, html.dark .border-gray-100 {
            border-color: #1e293b !important;
        }

        html.dark input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="color"]),
        html.dark select,
        html.dark textarea {
            background-color: #1e293b !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }

        html.dark input::placeholder, html.dark textarea::placeholder {
            color: #64748b !important;
        }

        html.dark .shadow-sm, html.dark .shadow {
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.45), 0 1px 2px -1px rgba(0, 0, 0, 0.45) !important;
        }
        .fade-in,
        .animate-fade-in {
            animation: fadeIn 3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Dashboard Entrance Animations (3s smooth motion) */
        @keyframes dashboardEntrance {
            0% {
                opacity: 0;
                transform: translateY(32px) scale(0.96);
            }
            75% {
                opacity: 0.98;
                transform: translateY(-2px) scale(1.002);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .animate-entrance {
            animation: dashboardEntrance 3s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .stagger-1 { animation-delay: 0.15s; }
        .stagger-2 { animation-delay: 0.30s; }
        .stagger-3 { animation-delay: 0.45s; }
        .stagger-4 { animation-delay: 0.60s; }
        .stagger-5 { animation-delay: 0.75s; }
        .stagger-6 { animation-delay: 0.90s; }
        .stagger-7 { animation-delay: 1.05s; }
        .stagger-8 { animation-delay: 1.20s; }

        /* Input Validation Shake Animation */
        @keyframes inputShake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-6px); }
            40%, 80% { transform: translateX(6px); }
        }
        .animate-shake {
            animation: inputShake 0.4s ease-in-out;
        }

        #page-loader {
            opacity: 1;
            visibility: visible;
            transition: opacity .35s ease, visibility .35s ease;
        }

        #page-loader.hide {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }

        @keyframes loader {
            0% {
                width: 0%;
            }

            50% {
                width: 70%;
            }

            100% {
                width: 100%;
            }
        }

        .animate-loader {
            animation: loader 1.5s ease-in-out infinite;
        }

        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

    <link rel="stylesheet" href="{{ asset('assets/micro-interactions.css') }}?v={{ @filemtime(public_path('assets/micro-interactions.css')) ?: time() }}">

    @stack('styles')
</head>

<body
    class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 font-sans antialiased transition-colors duration-300">

    {{-- ================= ULTRA-SMOOTH SPA PROGRESS BAR ================= --}}
    <div id="spa-progress-bar"
        class="fixed top-0 left-0 h-[3px] w-0 z-[9999999] opacity-0 transition-all duration-200 pointer-events-none shadow-[0_0_10px_rgba(59,130,246,0.8)]"
        :class="'bg-gradient-to-r ' + accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to">
    </div>

    <div class="flex h-screen overflow-hidden relative">

        {{-- Mobile Sidebar Blur Backdrop Overlay --}}
        <div x-show="sidebarOpenMobile" @click="sidebarOpenMobile = false"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 lg:hidden">
        </div>

        {{-- ================= LEFT NAVIGATION SIDEBAR ================= --}}
        <aside
            class="fixed inset-y-0 left-0 lg:static z-50 flex flex-col bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 h-screen transition-all duration-300 flex-shrink-0"
            :class="{
           'w-72': !sidebarCollapsed,
           'w-20': sidebarCollapsed,
           'translate-x-0': sidebarOpenMobile,
           '-translate-x-full lg:translate-x-0': !sidebarOpenMobile
       }">

            <div class="flex-1 min-h-0 overflow-y-auto hide-scrollbar">
                {{-- Brand Logo Header --}}
                <div data-tour="sidebar-brand" class="p-6 border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 flex items-center justify-center flex-shrink-0">
                            <img src="{{ asset('assets/logo.png') }}" alt="Logo PiySchool" class="w-full h-full object-contain rounded-xl">
                        </div>
                        <div x-show="!sidebarCollapsed" x-transition.opacity.duration.200 class="min-w-0">
                            <h1 class="font-bold text-lg text-slate-900 dark:text-white tracking-tight leading-none">
                                PiySchool</h1>
                            <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">Community Edition</span>
                        </div>
                    </div>
                </div>

                {{-- Sidebar Navigation Links --}}
                <nav id="sidebar-nav" data-tour="sidebar-menu" class="px-4 py-6">

                    {{-- Desktop Sidebar Collapse Toggle Button --}}
                    <div class="hidden lg:flex items-center mb-6 px-3"
                        :class="sidebarCollapsed ? 'justify-center' : 'justify-start'">
                        <button @click="toggleSidebar()"
                            class="flex items-center gap-2.5 px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/50 transition duration-150 flex-shrink-0"
                            :title="sidebarCollapsed ? 'Expand Sidebar' : 'Collapse Sidebar'">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                stroke="currentColor" class="w-4 h-4 transition-transform duration-300"
                                :class="{ 'rotate-180': !sidebarCollapsed }">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M11.25 4.5l7.5 7.5-7.5 7.5m-6-15l7.5 7.5-7.5 7.5" />
                            </svg>
                            <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Collapse</span>
                        </button>
                    </div>

                    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
                        class="text-xs uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-4 px-3">
                        Menu</h3>

                    <div class="space-y-1">

                        {{-- Primary Dashboard Link --}}
                        <a href="{{ route('dashboard') }}" data-tour="sidebar-dashboard"
                            class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200"
                            :class="{{ request()->routeIs('dashboard') ? "'active'" : "'normal'" }} == 'active'
                        ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text
                        : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText"
                            :title="sidebarCollapsed ? 'Dashboard' : ''">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                                stroke="currentColor" class="w-5 h-5 flex-shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                            </svg>
                            <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Dashboard</span>
                        </a>

                        {{-- ================= ROLE-BASED SIDEBAR MENU ================= --}}
                        @include('layouts._role_menu')

                    </div>
                </nav>
            </div>

            {{-- Sidebar Footer: Authenticated User Summary & CSRF-Protected Logout Form --}}
            <div class="border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0">
                <div class="p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center min-w-0">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-base shadow-sm flex-shrink-0"
                                :class="accentClasses[accentColor].bg">
                                {{ strtoupper(substr(auth()->user()?->name ?? 'A', 0, 1)) }}
                            </div>
                            <div x-show="!sidebarCollapsed" x-transition.opacity.duration.200 class="ml-3 min-w-0">
                                <h3 class="text-sm font-semibold text-slate-800 dark:text-white truncate leading-tight">
                                    {{ auth()->user()?->name ?? 'Admin' }}
                                </h3>
                                <p class="text-xs text-slate-400 dark:text-slate-500 truncate">
                                    {{ session('role') ?? auth()->user()?->roles->first()?->name ?? 'Administrator' }}
                                </p>
                            </div>
                        </div>
                        {{-- V-009 Security Patch: POST Logout Form with CSRF Protection --}}
                        <form action="{{ route('logout') }}" method="POST" x-show="!sidebarCollapsed"
                            x-transition.opacity.duration.200>
                            @csrf
                            <button type="submit"
                                class="p-2 text-slate-400 hover:text-red-500 rounded-lg hover:bg-red-50 dark:hover:bg-red-950/30 transition duration-150 flex-shrink-0"
                                title="Keluar">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3-3l-3-3m3 3H9" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        {{-- ================= CONTENT AREA WRAPPER ================= --}}
        <div class="flex-1 flex flex-col h-screen overflow-hidden min-w-0">

            {{-- ================= TOP HEADER BAR ================= --}}
            <header
                class="h-20 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between px-4 lg:px-8 sticky top-0 z-30 flex-shrink-0 transition-colors duration-300">
                {{-- Header Left Side: Mobile Drawer Toggle & Active School Badge --}}
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpenMobile = !sidebarOpenMobile"
                        class="p-2 -ml-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg lg:hidden transition"
                        aria-label="Open Sidebar">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                            stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    {{-- Active School Identity Badge (Single-School Community Edition) --}}
                    @php
                        $topSchoolId = session('school_id') ?? auth()->user()?->school_id;
                        $topActiveSchool = ($topSchoolId && \Illuminate\Support\Facades\Schema::hasTable('schools'))
                            ? \App\Core\Models\School::find($topSchoolId)
                            : null;
                    @endphp
                    @if($topActiveSchool)
                        <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/70 text-xs font-semibold text-slate-700 dark:text-slate-200">
                            <span :class="accentClasses[accentColor].text"><x-heroicon-o-building-library class="w-4 h-4 shrink-0" /></span>
                            <span class="truncate max-w-[240px]">{{ $topActiveSchool->name }}</span>
                        </div>
                    @endif
                </div>

                {{-- Header Right Side: Language Switcher, Dark Mode, Product Tour, Accent Picker & Profile Menu --}}
                <div class="flex items-center gap-2 sm:gap-4">
                    @include('partials.language_switcher', ['variant' => 'dashboard'])

                    <button @click="toggleDarkMode()" type="button"
                        class="p-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-full transition duration-200 flex items-center justify-center"
                        aria-label="Toggle Dark Mode">
                        <svg x-show="darkMode" x-transition xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05 5.636 5.636m12.728 0L16.95 7.05M7.05 16.95l-1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z" />
                        </svg>
                        <svg x-show="!darkMode" x-transition xmlns="http://www.w3.org/2000/svg"
                            class="w-5 h-5 text-slate-600 dark:text-slate-400" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21.75 15.002A9.75 9.75 0 1112 2.25a7.5 7.5 0 009.75 12.752z" />
                        </svg>
                    </button>

                    {{-- One-Click Interactive Role-Based Product Tour Trigger Button --}}
                    <button type="button"
                        @click="$dispatch('erp-start-product-tour')"
                        data-tour="topbar-tour-trigger"
                        class="p-2 rounded-full transition flex items-center justify-center border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700"
                        title="Mulai Panduan Tur Fitur Sesuai Role Anda"
                        aria-label="Mulai Panduan Tur Fitur">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.9"
                            stroke="currentColor" class="w-5 h-5" :class="accentClasses[accentColor].text">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                        </svg>
                    </button>

                    {{-- Accent Color Theme Picker Dropdown --}}
                    <div class="relative" data-tour="topbar-theme" x-data="{ openPicker: false }">
                        <button @click="openPicker = !openPicker"
                            class="p-2 rounded-full transition flex items-center justify-center border border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700"
                            title="Ganti Tema Warna">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                                stroke="currentColor" class="w-5 h-5" :class="accentClasses[accentColor].text">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4.098 19.902a3.75 3.75 0 0 0 5.304 0l6.401-6.402M4.098 19.902a3.75 3.75 0 0 1 5.304 0l6.401-6.402M4.098 19.902.53 16.334a1.875 1.875 0 0 1 0-2.653L10.53 3.682a1.875 1.875 0 0 1 2.652 0l3.568 3.568a1.875 1.875 0 0 1 0 2.653L4.098 19.902Zm9.082-15.145 3.568 3.567M12.25 10.5h.008v.008h-.008V10.5Zm3.75-3.75h.008v.008h-.008V6.75Zm3.75-3.75h.008v.008h-.008V3.75Z" />
                            </svg>
                        </button>
                        <div x-show="openPicker" @click.outside="openPicker = false" x-transition
                            class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl py-2 z-50">
                            <div class="px-3 py-1 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                Aksen Warna
                            </div>

                            <button @click="changeAccent('blue'); openPicker = false"
                                class="w-full flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                                <span
                                    class="w-4 h-4 flex-shrink-0 rounded-full bg-gradient-to-br from-sky-400 via-blue-500 to-cyan-500 ring-1 ring-blue-200 dark:ring-blue-800 shadow-sm"></span>
                                <span
                                    :class="accentColor === 'blue' ? 'font-semibold text-blue-600 dark:text-blue-400' : ''">Ocean
                                    Blue</span>
                            </button>

                            <button @click="changeAccent('indigo'); openPicker = false"
                                class="w-full flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                                <span
                                    class="w-4 h-4 flex-shrink-0 rounded-full bg-gradient-to-br from-indigo-400 via-indigo-600 to-violet-500 ring-1 ring-indigo-200 dark:ring-indigo-800 shadow-sm"></span>
                                <span
                                    :class="accentColor === 'indigo' ? 'font-semibold text-indigo-600 dark:text-indigo-400' : ''">Royal
                                    Indigo</span>
                            </button>

                            <button @click="changeAccent('emerald'); openPicker = false"
                                class="w-full flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                                <span
                                    class="w-4 h-4 flex-shrink-0 rounded-full bg-gradient-to-br from-emerald-400 via-emerald-600 to-teal-500 ring-1 ring-emerald-200 dark:ring-emerald-800 shadow-sm"></span>
                                <span
                                    :class="accentColor === 'emerald' ? 'font-semibold text-emerald-600 dark:text-emerald-400' : ''">Forest
                                    Emerald</span>
                            </button>

                            <button @click="changeAccent('amber'); openPicker = false"
                                class="w-full flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                                <span
                                    class="w-4 h-4 flex-shrink-0 rounded-full bg-gradient-to-br from-yellow-300 via-amber-500 to-orange-500 ring-1 ring-amber-200 dark:ring-amber-800 shadow-sm"></span>
                                <span
                                    :class="accentColor === 'amber' ? 'font-semibold text-amber-600 dark:text-amber-400' : ''">Luxury
                                    Amber</span>
                            </button>

                            <button @click="changeAccent('rose'); openPicker = false"
                                class="w-full flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                                <span
                                    class="w-4 h-4 flex-shrink-0 rounded-full bg-gradient-to-br from-pink-400 via-rose-500 to-red-500 ring-1 ring-rose-200 dark:ring-rose-800 shadow-sm"></span>
                                <span
                                    :class="accentColor === 'rose' ? 'font-semibold text-rose-600 dark:text-rose-400' : ''">Premium
                                    Rose</span>
                            </button>

                            <button @click="changeAccent('mono'); openPicker = false"
                                class="w-full flex items-center gap-3 px-4 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                                <span
                                    class="w-4 h-4 flex-shrink-0 rounded-full bg-gradient-to-br from-black via-zinc-800 to-slate-500 ring-1 ring-zinc-500 dark:ring-zinc-700 shadow-sm"></span>
                                {{-- Monochrome active text indicator adjusted for high contrast in dark mode --}}
                                <span
                                    :class="accentColor === 'mono' ? 'font-semibold text-slate-900 dark:text-slate-100' : ''">Monochrome</span>
                            </button>
                        </div>
                    </div>


                    <div class="h-6 w-[1px] bg-slate-200 dark:bg-slate-700 mx-1"></div>

                    {{-- User Profile Menu Dropdown --}}
                    <div class="relative" data-tour="topbar-profile" x-data="{ openProfile: false }">
                        <button type="button" @click="openProfile = !openProfile"
                            class="flex items-center gap-3 cursor-pointer group p-1 -m-1 rounded-2xl hover:bg-slate-100/80 dark:hover:bg-slate-800/60 transition focus:outline-none"
                            aria-label="Menu Profil" :aria-expanded="openProfile">
                            <div class="text-right hidden sm:block">
                                <span
                                    class="block text-sm font-semibold text-slate-800 dark:text-slate-200 leading-tight transition"
                                    :class="'group-hover:' + accentClasses[accentColor].text">{{ auth()->user()?->name ?? session('nama') ?? 'Admin' }}</span>
                                <span
                                    class="block text-[11px] text-slate-400 dark:text-slate-500 font-medium">{{ session('role') ?? auth()->user()?->roles->first()?->name ?? 'Administrator' }}</span>
                            </div>
                            <div
                                class="w-10 h-10 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden ring-2 ring-slate-100 dark:ring-slate-800 flex-shrink-0 group-hover:ring-blue-400/40 transition">
                                <div class="w-full h-full flex items-center justify-center text-white font-bold text-sm"
                                    :class="accentClasses[accentColor].bg">
                                    {{ strtoupper(substr(auth()->user()?->name ?? session('nama') ?? 'A', 0, 1)) }}
                                </div>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"
                                class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 transition-transform duration-200 hidden sm:block"
                                :class="openProfile ? 'rotate-180' : ''">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        {{-- Dropdown Card --}}
                        <div x-show="openProfile" @click.outside="openProfile = false" x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                            class="absolute right-0 mt-2.5 w-64 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xl shadow-slate-900/10 dark:shadow-black/40 py-2 z-50 overflow-hidden">

                            {{-- Profile Header Summary --}}
                            <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800/80 bg-slate-50/50 dark:bg-slate-800/30">
                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate">
                                    {{ auth()->user()?->name ?? session('nama') ?? 'Pengguna' }}
                                </p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 truncate mt-0.5">
                                    {{ auth()->user()?->email ?? session('username') ?? '-' }}
                                </p>
                                <div class="mt-2 flex items-center gap-1.5 flex-wrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                        :class="accentClasses[accentColor].badge">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="accentClasses[accentColor].bg"></span>
                                        {{ session('role') ?? auth()->user()?->roles->first()?->name ?? 'User' }}
                                    </span>
                                    @if(session('tenant_subdomain'))
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">
                                            {{ session('tenant_subdomain') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Menu Links --}}
                            <div class="p-1.5 space-y-0.5">
                                {{-- Edit Profile Link --}}
                                <a href="{{ route('profile.edit') }}" @click="openProfile = false"
                                    class="flex items-center gap-2.5 px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800/80 rounded-xl transition group">
                                    <div class="w-7 h-7 rounded-lg bg-slate-500/10 text-slate-600 dark:text-slate-400 flex items-center justify-center flex-shrink-0 group-hover:scale-105 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <span class="font-semibold block text-slate-800 dark:text-slate-100">{{ __('Edit Profil') }}</span>
                                        <span class="block text-[10px] text-slate-400 dark:text-slate-500">{{ __('Kelola data & kata sandi') }}</span>
                                    </div>
                                </a>

                                {{-- School Settings Link (Principal & Admin only) --}}
                                @if(Route::has('settings.index') && in_array(session('role'), ['Kepala Sekolah', 'Admin'], true))
                                    <a href="{{ route('settings.index') }}" @click="openProfile = false"
                                        class="flex items-center gap-2.5 px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800/80 rounded-xl transition group">
                                        <div class="w-7 h-7 rounded-lg bg-slate-500/10 text-slate-600 dark:text-slate-400 flex items-center justify-center flex-shrink-0 group-hover:scale-105 transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </div>
                                        <div class="flex-1">
                                            <span class="font-semibold block">{{ __('Pengaturan') }}</span>
                                            <span class="block text-[10px] text-slate-400 dark:text-slate-500">{{ __('Identitas, kop & TTD sekolah') }}</span>
                                        </div>
                                    </a>
                                @endif
                                {{-- Interactive Role-Based Product Tour Trigger --}}
                                <button type="button" @click="openProfile = false; $dispatch('erp-start-product-tour')"
                                    class="w-full text-left flex items-center gap-2.5 px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800/80 rounded-xl transition group">
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 group-hover:scale-105 transition"
                                         :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].text">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <span class="font-semibold block text-slate-800 dark:text-slate-100">{{ __('Panduan Tur Fitur') }}</span>
                                        <span class="block text-[10px] text-slate-400 dark:text-slate-500">{{ __('Mulai ulang tur sesuai jabatan') }}</span>
                                    </div>
                                </button>
                            </div>

                            {{-- Logout Section --}}
                            <div class="pt-1 mt-1 border-t border-slate-100 dark:border-slate-800/80 px-1.5">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 text-xs sm:text-sm font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-xl transition group">
                                        <div class="w-7 h-7 rounded-lg bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center flex-shrink-0 group-hover:scale-105 transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                            </svg>
                                        </div>
                                        <span class="font-semibold">{{ __('Keluar Akun') }}</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- ================= MAIN PAGE CONTENT WORKSPACE ================= --}}
            <main id="app-main-content" data-tour="main-workspace" class="flex-1 p-4 lg:p-8 fade-in overflow-y-auto">
                {{-- Global Flash Message Hooks for Audio & Pop-up Toast System --}}
                @if(session('success'))
                    <div data-flash-type="success" data-flash-message="{{ session('success') }}" class="hidden"></div>
                @endif
                @if(session('error'))
                    <div data-flash-type="error" data-flash-message="{{ session('error') }}" class="hidden"></div>
                @endif
                @if(session('warning'))
                    <div data-flash-type="warning" data-flash-message="{{ session('warning') }}" class="hidden"></div>
                @endif
                @if($errors->any())
                    <div data-flash-type="error" data-flash-message="{{ $errors->first() }}" class="hidden"></div>
                @endif

                {{-- Internal School Announcement Banner (strictly scoped by school_id and target audience) --}}
                @php
                    $activeSchoolAnn = null;
                    $curAnnSchoolId = session('school_id') ?? auth()->user()?->school_id;
                    $curAnnRole = session('role');
                    if ($curAnnSchoolId && $curAnnRole && $curAnnRole !== 'Super Admin' && \Illuminate\Support\Facades\Schema::hasTable('announcements') && \Illuminate\Support\Facades\Schema::hasColumn('announcements', 'school_id')) {
                        // Filter audience: students/parents vs school staff
                        $audFilter = in_array($curAnnRole, ['Student', 'Siswa', 'Parent', 'Orang Tua', 'Wali'], true)
                            ? ['all', 'students_parents']
                            : ['all', 'staff'];
                        $activeSchoolAnn = \Illuminate\Support\Facades\DB::table('announcements')
                            ->where('school_id', $curAnnSchoolId)
                            ->where('is_active', true)
                            ->whereIn('target_audience', $audFilter)
                            ->orderByDesc('created_at')
                            ->first();
                    }
                @endphp
                @if($activeSchoolAnn)
                    <div x-data="{ dismissAnn: false }" x-show="!dismissAnn"
                         class="mb-4 p-3.5 rounded-2xl border flex items-start justify-between gap-3 shadow-xs"
                         :class="accentClasses[accentColor].badge">
                        <div class="flex items-start gap-3">
                            <span class="w-8 h-8 rounded-xl text-white flex items-center justify-center shrink-0 mt-0.5"
                                  :class="accentClasses[accentColor].bg">
                                <i class="fa-solid fa-bullhorn text-xs"></i>
                            </span>
                            <div>
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $activeSchoolAnn->title }}</p>
                                <p class="text-xs text-slate-700 dark:text-slate-300 mt-0.5 line-clamp-2">{{ $activeSchoolAnn->content }}</p>
                            </div>
                        </div>
                        <button type="button" @click="dismissAnn = true" class="text-slate-400 hover:text-slate-700 dark:hover:text-white p-1" aria-label="Tutup pengumuman">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                @endif

                {{-- Child View Content Slot --}}
                @yield('content')
            </main>
        </div>
    </div>

    {{-- ================= FULL-SCREEN FORM SUBMIT PAGE LOADER ================= --}}
    <div id="page-loader"
        class="hide fixed inset-0 z-[99999] flex items-center justify-center bg-slate-900/40 backdrop-blur-lg transition-opacity duration-300">
        <div
            class="w-[380px] max-w-[90%] rounded-3xl bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl shadow-2xl border border-white/30 dark:border-slate-700/30 p-6 sm:p-10">
            <div class="flex flex-col items-center">
                <div class="w-24 h-24 rounded-3xl flex items-center justify-center shadow-xl animate-pulse p-4 bg-gradient-to-br"
                    :class="accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to">
                    <img src="{{ asset('assets/logo.png') }}" alt="Logo PiySchool" class="w-full h-full object-contain rounded-xl">
                </div>
                <h2 class="mt-6 text-3xl font-bold text-slate-800 dark:text-white tracking-wide">PiySchool</h2>
                <p class="text-gray-500 dark:text-slate-400 mt-2 text-center">Community Edition</p>

                {{-- Spinner border color map per accent theme including monochrome --}}
                <div class="mt-8 relative"
                    x-data="{ styles: { blue: 'border-t-blue-600', indigo: 'border-t-indigo-600', emerald: 'border-t-emerald-600', amber: 'border-t-amber-600', rose: 'border-t-rose-600', mono: 'border-t-slate-900 dark:border-t-slate-100' } }">
                    <div class="w-16 h-16 rounded-full border-[5px] border-slate-100 dark:border-slate-800"></div>
                    <div class="absolute inset-0 w-16 h-16 rounded-full border-[5px] border-transparent animate-spin"
                        :class="styles[accentColor]"></div>
                </div>
                <p class="mt-5 font-semibold" :class="accentClasses[accentColor].text">Memuat Data...</p>
                <div class="w-full h-2 bg-gray-200 dark:bg-slate-700 rounded-full mt-8 overflow-hidden">
                    <div class="h-full bg-gradient-to-r animate-loader rounded-full"
                        :class="accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- ================= HIGH-PERFORMANCE SPA NAVIGATION ENGINE ================= --}}
    <script>
        (function() {
            let currentSpaAbortController = null;
            let spaProgressTimer = null;

            // Locate the top progress bar element
            function getProgressBar() {
                return document.getElementById("spa-progress-bar");
            }

            // Animate the top progress bar incrementally while an SPA fetch is in flight
            function startSpaProgress() {
                const bar = getProgressBar();
                if (!bar) return;
                clearInterval(spaProgressTimer);
                bar.style.transition = 'width 0.25s ease-out, opacity 0.2s ease-out';
                bar.style.opacity = '1';
                bar.style.width = '25%';

                let currentWidth = 25;
                spaProgressTimer = setInterval(function() {
                    if (currentWidth < 85) {
                        currentWidth += Math.random() * 12;
                        bar.style.width = currentWidth + '%';
                    }
                }, 200);
            }

            // Complete and fade out the top progress bar after SPA navigation finishes
            function finishSpaProgress() {
                clearInterval(spaProgressTimer);
                const bar = getProgressBar();
                if (!bar) return;
                bar.style.width = '100%';
                setTimeout(function() {
                    bar.style.opacity = '0';
                    setTimeout(function() {
                        bar.style.width = '0%';
                    }, 250);
                }, 150);
            }

            // Ensure the full-screen blocking loader is hidden on initial load or browser back/forward cache restore
            function hideFullPageLoader() {
                const loader = document.getElementById("page-loader");
                if (loader) {
                    loader.classList.add("hide");
                }
            }

            window.addEventListener("load", hideFullPageLoader);
            window.addEventListener("pageshow", hideFullPageLoader);

            /**
             * Core SPA Navigation Engine: fetches HTML via AJAX and swaps #app-main-content and #sidebar-nav without a full page reload.
             */
            window.erpNavigate = async function(url, pushState = true) {
                if (!url) return;

                // Abort any in-flight navigation request if the user rapidly clicks another link
                if (currentSpaAbortController) {
                    currentSpaAbortController.abort();
                }
                currentSpaAbortController = new AbortController();

                startSpaProgress();

                const mainEl = document.getElementById('app-main-content');
                if (mainEl) {
                    mainEl.style.transition = 'opacity 0.12s ease-out';
                    mainEl.style.opacity = '0.45';
                }

                try {
                    const response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-ERP-SPA': '1'
                        },
                        signal: currentSpaAbortController.signal
                    });

                    // Force a full browser redirect if the session expired (login redirect) or left the current origin
                    if (response.redirected) {
                        const redirectUrlObj = new URL(response.url, window.location.origin);
                        if (redirectUrlObj.origin !== window.location.origin || redirectUrlObj.pathname.includes('/login')) {
                            window.location.href = response.url;
                            return;
                        }
                    }

                    if (!response.ok) {
                        // Let the browser render standard 404/403/500 error pages directly
                        window.location.href = url;
                        return;
                    }

                    const html = await response.text();
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');

                    const newMain = doc.getElementById('app-main-content');
                    if (!newMain) {
                        // Response is not a standard ERP layout view; fall back to full navigation
                        window.location.href = url;
                        return;
                    }

                    // 1. Update browser tab title and synchronize the CSRF meta token
                    if (doc.title) {
                        document.title = doc.title;
                    }
                    const newCsrf = doc.querySelector('meta[name="csrf-token"]');
                    const currentCsrf = document.querySelector('meta[name="csrf-token"]');
                    if (newCsrf && currentCsrf) {
                        currentCsrf.setAttribute('content', newCsrf.getAttribute('content'));
                    }

                    // 2. Push the new URL into browser history when triggered by a click/GET form
                    if (pushState) {
                        window.history.pushState({ spa: true, url: url }, doc.title || document.title, url);
                    }

                    // 3. Synchronize sidebar navigation markup to update active link highlighting
                    const currentNav = document.getElementById('sidebar-nav');
                    const newNav = doc.getElementById('sidebar-nav');
                    if (currentNav && newNav) {
                        currentNav.innerHTML = newNav.innerHTML;
                        if (window.Alpine) {
                            window.Alpine.initTree(currentNav);
                        }
                    }

                    // 4. Swap the main workspace content, re-execute inline scripts, and re-initialize Alpine.js
                    if (mainEl) {
                        mainEl.innerHTML = newMain.innerHTML;
                        mainEl.scrollTop = 0;
                        mainEl.style.opacity = '1';

                        // Re-execute embedded <script> tags first so Alpine x-data factories are registered before initTree
                        const scripts = mainEl.querySelectorAll('script');
                        scripts.forEach(function(oldScript) {
                            const newScript = document.createElement('script');
                            Array.from(oldScript.attributes).forEach(function(attr) {
                                newScript.setAttribute(attr.name, attr.value);
                            });
                            newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                            oldScript.parentNode.replaceChild(newScript, oldScript);
                        });

                        // Initialize Alpine components inside the newly swapped main content
                        if (window.Alpine) {
                            window.Alpine.initTree(mainEl);
                        }
                    }

                    // 5. Trigger flash notifications if the new page contains flash hooks
                    if (typeof window.checkServerFlashMessages === 'function') {
                        window.checkServerFlashMessages();
                    }

                    // Remove any stray client-side validation feedback nodes left outside forms
                    if (typeof window.purgeStrayFeedbacks === 'function') {
                        window.purgeStrayFeedbacks();
                    } else {
                        document.querySelectorAll('body > .client-field-feedback, body > p, .client-field-feedback:not(form *)').forEach(el => el.remove());
                    }

                    // 6. Re-bind client-side form validation on newly loaded forms
                    if (typeof window.initFormValidation === 'function') {
                        window.initFormValidation();
                    }

                    // 7. Broadcast custom event so partials (toasts, i18n, charts) can react to SPA navigation
                    window.dispatchEvent(new CustomEvent('erp-spa-navigated', { detail: { url: url } }));

                    finishSpaProgress();

                } catch (err) {
                    if (err.name === 'AbortError') {
                        // Silently ignore aborted requests superseded by a newer click
                        return;
                    }
                    console.warn('SPA Navigation fallback to hard reload:', err);
                    window.location.href = url;
                }
            };

            // Intercept internal anchor clicks for smooth SPA transitions
            document.addEventListener('click', function(e) {
                if (e.defaultPrevented) return;
                const link = e.target.closest('a');
                if (!link) return;

                // Ignore modified clicks (Ctrl/Cmd/Shift/Alt) and non-primary mouse buttons
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;

                const href = link.getAttribute('href');
                if (!href) return;

                // Ignore hash anchors, javascript: links, mailto:, and tel:
                if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;

                // Ignore links opening in a new tab or triggering direct file downloads
                if (link.target === '_blank' || link.hasAttribute('download')) return;

                // Ignore links explicitly opted out of SPA navigation
                if (link.hasAttribute('data-no-spa') || link.classList.contains('no-spa') || link.classList.contains('no-loader')) return;

                // Ignore file export, download, logout, and language-switch routes
                const lowerHref = href.toLowerCase();
                if (lowerHref.includes('/export') || lowerHref.includes('/excel') || lowerHref.includes('/pdf') ||
                    lowerHref.includes('/download') || lowerHref.includes('/backup/download') || lowerHref.includes('/logout') || lowerHref.includes('/lang/')) {
                    return;
                }

                // Verify same-origin URL and avoid redundant fetches for the exact current route
                try {
                    const urlObj = new URL(link.href, window.location.origin);
                    if (urlObj.origin !== window.location.origin) {
                        return; // External domain
                    }

                    // Skip duplicate navigation if the target pathname and query string are already active
                    if (urlObj.pathname === window.location.pathname && urlObj.search === window.location.search) {
                        e.preventDefault();
                        return;
                    }

                    // Perform SPA navigation without a full browser reload
                    e.preventDefault();
                    window.erpNavigate(urlObj.href, true);
                } catch (ex) {
                    // Fall back to default browser navigation if URL parsing fails
                }
            });

            // Handle browser Back & Forward buttons via SPA navigation
            window.addEventListener('popstate', function(e) {
                window.erpNavigate(window.location.href, false);
            });

            // Intercept GET search/filter forms for SPA navigation; show full-page loader for mutating POST/PUT/DELETE forms
            document.addEventListener('submit', function(e) {
                if (e.defaultPrevented) return;
                const form = e.target;
                if (!form || form.tagName !== 'FORM') return;

                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method === 'GET' && !form.hasAttribute('data-no-spa') && !form.target) {
                    e.preventDefault();
                    const action = form.getAttribute('action') || window.location.pathname;
                    const formData = new FormData(form);
                    const params = new URLSearchParams();

                    for (const [key, value] of formData.entries()) {
                        if (value !== '') {
                            params.append(key, value);
                        }
                    }

                    const queryString = params.toString();
                    const targetUrl = action + (queryString ? (action.includes('?') ? '&' : '?') + queryString : '');
                    window.erpNavigate(targetUrl, true);
                } else if (!form.hasAttribute('data-no-loader')) {
                    if (e.defaultPrevented) return;
                    // Show blocking loader on mutating submissions to provide clear save feedback
                    const loader = document.getElementById("page-loader");
                    if (loader) {
                        loader.classList.remove("hide");
                    }
                    setTimeout(function() {
                        if (e.defaultPrevented) {
                            hideFullPageLoader();
                        }
                    }, 50);
                }
            });
        })();
    </script>

    {{-- ================= GLOBAL SYSTEM ANNOUNCEMENT MODAL (M11) ================= --}}
    @php
        $globalAnnouncement = null;
        $showAnnouncement = false;

        try {
            // Query the latest active global announcement (school_id is null for system-wide notices)
            $globalAnnouncement = \App\Core\Models\Announcement::where('is_active', true)
                ->when(\Illuminate\Support\Facades\Schema::hasColumn('announcements', 'school_id'), fn ($q) => $q->whereNull('school_id'))
                ->latest()
                ->first();
            if ($globalAnnouncement) {
                $sessionKey = 'seen_announcement_' . $globalAnnouncement->id;
                if (!session()->has($sessionKey)) {
                    $showAnnouncement = true;
                    // Mark this announcement as seen for the remainder of the current session
                    session()->put($sessionKey, true);
                }
            }
        } catch (\Exception $e) {
        }
    @endphp

    @if($showAnnouncement && $globalAnnouncement)
        <div x-data="{ open: true }" x-show="open" x-cloak class="fixed inset-0 z-[99999] overflow-y-auto"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">

            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" @click="open = false"
                    aria-hidden="true"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white dark:bg-slate-900 rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl w-full border border-slate-200 dark:border-slate-800"
                    x-show="open" x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">

                    <div class="px-6 py-5 flex items-center justify-between bg-gradient-to-r text-white"
                         :class="accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to">
                        <div class="flex items-center gap-3">
                            <div class="bg-white/20 p-2 rounded-xl text-white">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-6 h-6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 012.39-4.887M15.5 12h2.25a2.25 2.25 0 002.25-2.25V5.5m0 0a2.25 2.25 0 00-2.25-2.25h-5.5a2.25 2.25 0 00-2.25 2.25v4.25m4.5-4.5v13.5m0-13.5V5.5M10.34 15.84l4.5-4.5" />
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-white uppercase">{{ __('Pengumuman Sistem') }}</h3>
                        </div>
                        <button @click="open = false" class="text-white/80 hover:text-white transition-colors">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="px-6 py-6 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800">
                        <h4 class="text-xl font-extrabold text-slate-900 dark:text-white mb-2">
                            {{ $globalAnnouncement->title }}
                        </h4>
                        <div class="text-slate-600 dark:text-slate-300 text-[15px] leading-relaxed whitespace-pre-line">
                            {{ $globalAnnouncement->content }}
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800 flex justify-end">
                        <button @click="open = false" type="button"
                            class="inline-flex justify-center rounded-xl px-6 py-2.5 text-sm font-semibold shadow-sm transition-colors"
                            :class="accentClasses[accentColor].bg">
                            Mengerti & Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif


    {{-- ================= GLOBAL FRONTEND VALIDATION, INTERACTIONS & OVERLAY PARTIALS ================= --}}
    <script>
        // Remove orphaned validation feedback nodes that are not attached inside a <form> element
        window.purgeStrayFeedbacks = function() {
            try {
                document.querySelectorAll('body > .client-field-feedback, body > p, .client-field-feedback:not(form *)').forEach(function(el) {
                    el.remove();
                });
            } catch (_) {}
        };
        window.purgeStrayFeedbacks();
        window.addEventListener('DOMContentLoaded', window.purgeStrayFeedbacks);
    </script>
    <script src="{{ asset('assets/form-validation.js') }}?v={{ @filemtime(public_path('assets/form-validation.js')) ?: time() }}"></script>
    <script defer src="{{ asset('assets/micro-interactions.js') }}?v={{ @filemtime(public_path('assets/micro-interactions.js')) ?: time() }}"></script>

    {{-- Page-specific scripts pushed by child views --}}
    @stack('scripts')
    {{-- Global client-side i18n dictionary, rate-limit alert modal, flash toasts, export queue & role product tour --}}
    @include('partials.i18n_script')
    @include('partials.rate_limit_modal')
    @include('partials.flash_toast')
    @include('partials.export_queue_toast')
    @include('partials.product_tour')
</body>

</html>