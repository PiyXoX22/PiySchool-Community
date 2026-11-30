{{--
    Template: Portal Login Page (auth/login.blade.php)
    Purpose: Authenticates users into PiySchool Community Edition with real-time client-side email/password validation, password visibility toggle, and PWA support.
    Key Variables:
      - session('error') / session('success'): Server flash messages passed to the toast partial via hidden data attributes.
      - $errors: Laravel validation errors (first error passed to toast hook).
      - old('username'): Retains the entered email address after a failed login attempt.
    Main User Actions:
      - Switch UI language or return to the public landing page.
      - Enter email and password (validated in real time before submission).
      - Toggle password visibility (accent-aware icon tinting).
      - Navigate to the Forgot Password page or submit credentials to log in.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke Portal — PiySchool Community</title>
    <meta name="description" content="Masuk ke portal PiySchool Community Edition. Akses dasbor akademik, presensi token 6 karakter, e-Rapor PDF, perpustakaan, dan arsip surat TU.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="canonical" href="{{ url()->current() }}">
    {{-- Logo Meta & Google-Compliant Favicons --}}
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">

    {{-- Open Graph / WhatsApp Link Preview Metadata --}}
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="Masuk ke Portal — PiySchool Community">
    <meta property="og:description" content="Masuk ke portal PiySchool Community Edition. Akses dasbor akademik, presensi token 6 karakter, e-Rapor PDF, perpustakaan, dan arsip surat TU.">
    <meta property="og:image" content="{{ asset('assets/logo.png') }}">
    <meta property="og:site_name" content="PiySchool Community">
    <meta property="og:locale" content="id_ID">

    {{-- Twitter Card Metadata --}}
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="Masuk ke Portal — PiySchool Community">
    <meta name="twitter:description" content="Masuk ke portal PiySchool Community Edition. Akses dasbor akademik, presensi token 6 karakter, e-Rapor PDF, perpustakaan, dan arsip surat TU.">
    <meta name="twitter:image" content="{{ asset('assets/logo.png') }}">

    {{-- Progressive Web App (PWA) Configuration Tags --}}
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PiySchool">
    <link rel="apple-touch-icon" href="/assets/pwa-192.png">

    {{-- Register the PWA Service Worker Once the Window Finishes Loading --}}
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

    {{-- Google Fonts: Outfit --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    {{-- Tailwind CSS CDN & Custom Brand Theme Configuration --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            500: '#4A6CF7',
                            600: '#3B5CD9',
                            dark: '#0c1020',
                            grid: '#111928'
                        }
                    }
                }
            }
        }
    </script>

    {{-- Page-Specific Animations, Right-Side Grid Pattern, and Door Transition Styles --}}
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .fade-in {
            animation: fadeIn .8s ease-out forwards;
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

        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-10px) rotate(1.5deg); }
        }

        @keyframes floatReverse {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(10px) rotate(-1.5deg); }
        }

        .animate-float-slow {
            animation: floatSlow 5s ease-in-out infinite;
        }

        .animate-float-reverse {
            animation: floatReverse 6s ease-in-out infinite;
        }

        /* Right-side background grid pattern */
        .grid-pattern {
            background-color: #0c1020;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
        }

        .btn-animate {
            transition: .3s ease;
        }

        .btn-animate:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(74, 108, 247, 0.3);
        }

        #transitionOverlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: none;
            overflow: hidden;
        }

        .door {
            position: absolute;
            top: 0;
            width: 50%;
            height: 100%;
            transition: transform 1.2s cubic-bezier(.77, 0, .18, 1);
        }

        .left-door {
            left: 0;
            background: linear-gradient(135deg, #4A6CF7, #1e3a8a);
        }

        .right-door {
            right: 0;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
        }

        .open-left {
            transform: translateX(-100%);
        }

        .open-right {
            transform: translateX(100%);
        }

        .center-glow {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .center-glow div {
            width: 250px;
            height: 250px;
            background: rgba(255, 255, 255, .2);
            border-radius: 9999px;
            filter: blur(70px);
            animation: pulseGlow 1.5s infinite;
        }

        @keyframes pulseGlow {

            0%,
            100% {
                transform: scale(1);
                opacity: .7;
            }

            50% {
                transform: scale(1.2);
                opacity: 1;
            }
        }
    </style>
</head>

{{-- Allow vertical scrolling on smaller viewports instead of locking to 100vh --}}
<body class="min-h-screen bg-white overflow-y-auto font-sans">

    {{-- Main Two-Column Responsive Layout Wrapper --}}
    <div class="flex flex-col lg:flex-row min-h-screen">

        {{-- Left Column (50% on Desktop): Login Form & Account Guidance --}}
        <div class="w-full lg:w-[50%] flex items-center justify-center bg-white px-8 md:px-16 lg:px-24 py-12">

            <div class="w-full max-w-md fade-in">

                {{-- Top Navigation Bar: Back to Landing Page Link & Public Language Switcher --}}
                <div class="mb-8 flex items-center justify-between gap-3">
                    <a href="{{ route('landing') }}"
                        class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-brand-500 transition">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7">
                            </path>
                        </svg>
                        <span>{{ __('Kembali ke Beranda') }}</span>
                    </a>
                    @include('partials.language_switcher', ['variant' => 'public'])
                </div>

                {{-- Page Heading & Subtitle --}}
                <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ __('Masuk ke Akun') }}</h1>
                <p class="text-gray-500 text-sm mb-8">{{ __('Masukkan email dan kata sandi untuk masuk ke portal sekolah Anda.') }}</p>

                {{-- Hidden Flash Message Hooks Consumed by partials.flash_toast --}}
                @if(session('error'))
                    <div data-flash-type="error" data-flash-message="{{ session('error') }}" class="hidden"></div>
                @endif
                @if($errors->any())
                    <div data-flash-type="error" data-flash-message="{{ $errors->first() }}" class="hidden"></div>
                @endif
                @if(session('success'))
                    <div data-flash-type="success" data-flash-message="{{ session('success') }}" class="hidden"></div>
                @endif

                {{-- Login Form (Uses Custom Real-Time JavaScript Validation via novalidate) --}}
                <form id="loginForm" action="{{ route('login.process') }}" method="POST" class="space-y-5" novalidate>
                    @csrf

                    {{-- Client-Side Global Error Summary Banner --}}
                    <div id="clientErrorAlert" class="hidden bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-xs sm:text-sm flex items-start gap-2.5 shadow-sm transition-all animate-shake">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-rose-500 shrink-0 mt-0.5">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                        </svg>
                        <span id="clientErrorText">{{ __("Harap periksa form login Anda.") }}</span>
                    </div>

                    {{-- Email Address Field --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-2">
                            Email<span class="text-red-500">*</span>
                        </label>
                        <input type="email" id="username" name="username" value="{{ old('username') }}"
                            class="block w-full px-4 py-3 text-sm border border-gray-200 rounded-lg focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition placeholder-gray-400"
                            placeholder="nama@sekolah.sch.id" autocomplete="email">
                        <p id="usernameError" class="hidden text-xs text-rose-500 mt-1.5 flex items-center gap-1 font-medium"></p>
                    </div>

                    {{-- Password Field with Show/Hide Visibility Toggle --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-2">
                            Password<span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="password" type="password" name="password"
                                class="block w-full pl-4 pr-12 py-3 text-sm border border-gray-200 rounded-lg focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition placeholder-gray-400"
                                placeholder="{{ __('Masukkan password Anda') }}">

                            <button type="button" id="togglePassword"
                                class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 hover:text-brand-500 transition">

                                {{-- Eye Icon (Shown When Password is Hidden) --}}
                                <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.25 12s3.75-7.5 9.75-7.5S21.75 12 21.75 12s-3.75 7.5-9.75 7.5S2.25 12 2.25 12z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 15.75A3.75 3.75 0 1012 8.25a3.75 3.75 0 000 7.5" />
                                </svg>

                                {{-- Crossed Eye Icon (Shown When Password is Visible) --}}
                                <svg id="eyeClose" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.8" stroke="currentColor" class="w-5 h-5 hidden">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 3l18 18M10.477 10.488A3.75 3.75 0 0013.5 13.5M9.88 5.09A9.77 9.77 0 0112 4.5c6 0 9.75 7.5 9.75 7.5a17.28 17.28 0 01-3.03 3.93M6.228 6.228A17.062 17.062 0 002.25 12s3.75 7.5 9.75 7.5a9.76 9.76 0 005.772-1.878" />
                                </svg>
                            </button>
                        </div>
                        <p id="passwordError" class="hidden text-xs text-rose-500 mt-1.5 flex items-center gap-1 font-medium"></p>
                    </div>

                    {{-- Remember Me Checkbox & Forgot Password Link --}}
                    <div class="flex items-center justify-between text-sm">
                        <label class="flex items-center text-gray-600 select-none cursor-pointer">
                            <input type="checkbox"
                                class="w-4 h-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 mr-2">
                            {{ __('Ingat saya di perangkat ini') }}
                        </label>
                        <a href="{{ route('password.request') }}"
                            class="text-brand-500 hover:underline font-medium">{{ __('Lupa kata sandi?') }}</a>
                    </div>

                    {{-- Login Submit Button (Replaced with Loading Spinner During Submission) --}}
                    <button type="submit" id="loginButton"
                        class="w-full bg-brand-500 hover:bg-brand-600 text-white py-3 rounded-lg btn-animate font-semibold text-sm transition flex items-center justify-center gap-2">
                        <span>{{ __('Masuk ke Akun') }}</span>
                    </button>
                </form>

                {{-- Account Provisioning Notice & Edition Copyright Footer --}}
                <p class="text-xs text-gray-500 mt-8 leading-relaxed">
                    {{ __('Belum memiliki akun? Hubungi Admin Sekolah atau Kepala Sekolah untuk pembuatan akun guru, siswa, atau wali murid.') }}
                </p>

                <p class="text-xs text-gray-400 mt-8">
                    © {{ date('Y') }} PiySchool Community Edition (AGPL-3.0)
                </p>

            </div>

        </div>

        {{-- Right Column (50% on Desktop): School Portal Showcase Panel --}}
        <div class="hidden lg:flex lg:w-[50%] min-h-screen items-center justify-center relative overflow-hidden grid-pattern px-10 py-12 border-l border-slate-800/80">
            
            <div class="relative z-10 w-full max-w-lg flex flex-col items-center text-center fade-in">
                
                {{-- Top Open-Source Edition Badge --}}
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/5 border border-white/10 text-slate-300 text-xs font-medium mb-5">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-brand-400">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                    </svg>
                    <span>{{ __("PiySchool Community • Open Source AGPL-3.0") }}</span>
                </div>

                {{-- Illustration Showcase Frame with Floating Module Badges --}}
                <div class="relative w-full rounded-2xl p-1.5 bg-slate-900/60 border border-slate-800 shadow-xl mb-6">
                    <div class="relative overflow-hidden rounded-xl aspect-square w-full bg-slate-950">
                        <img src="{{ asset('assets/disney_school_3d.jpg') }}" alt="Ilustrasi Sekolah PiySchool Community"
                            class="w-full h-full object-cover">

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent"></div>

                        {{-- Floating Badge (Top-Left): Core Academics --}}
                        <div class="absolute top-4 left-4 bg-white/95 backdrop-blur-sm text-slate-800 text-xs px-3.5 py-2 rounded-xl border border-slate-200/80 shadow-sm flex items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-brand-600 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-5.25 6.557q.192.515.42 1.018" />
                            </svg>
                            <div class="text-left leading-tight">
                                <div class="text-[10px] text-brand-600 font-semibold tracking-wide uppercase">{{ __("Akademik Inti") }}</div>
                                <div class="text-xs font-bold text-slate-800">{{ __("E-Rapor PDF & Presensi") }}</div>
                            </div>
                        </div>

                        {{-- Floating Badge (Bottom-Right): Self-Hosted Edition --}}
                        <div class="absolute bottom-4 right-4 bg-slate-900/95 backdrop-blur-sm text-white text-xs px-3.5 py-2 rounded-xl border border-slate-700/80 shadow-sm flex items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-amber-400 shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                            </svg>
                            <div class="text-left leading-tight">
                                <div class="text-[10px] text-amber-300 font-semibold tracking-wide uppercase">{{ __("Self-Hosted") }}</div>
                                <div class="text-xs font-bold text-white">{{ __("Single-School Edition") }}</div>
                            </div>
                        </div>

                        {{-- Bottom Caption Overlay --}}
                        <div class="absolute bottom-4 left-4 text-left">
                            <h3 class="text-white font-bold text-sm">{{ __("Portal Sekolah Terpadu") }}</h3>
                            <p class="text-slate-400 text-[11px]">{{ __("Gratis, terbuka, dan mudah dikustomisasi.") }}</p>
                        </div>
                    </div>
                </div>

                {{-- Showcase Headline & Summary --}}
                <h2 class="text-2xl xl:text-3xl font-bold text-white tracking-tight leading-snug mb-2">
                    {{ __("Sistem Informasi Akademik & Tata Usaha Open Source") }}
                </h2>
                <p class="text-slate-400 text-xs sm:text-sm max-w-md leading-relaxed mb-6 font-normal">
                    {{ __("Kelola data siswa, guru, jadwal pelajaran, presensi token 6 karakter, e-Rapor PDF, perpustakaan, serta arsip surat TU dalam satu aplikasi sekolah mandiri.") }}
                </p>

                {{-- Core Module Feature Chips --}}
                <div class="flex flex-wrap justify-center gap-2.5 w-full text-xs">
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-slate-300 text-xs font-medium hover:bg-white/10 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-amber-300 shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18c-2.305 0-4.408.867-6 2.292m0-14.25v14.25" />
                        </svg>
                        <span>{{ __("E-Rapor PDF") }}</span>
                    </span>
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-slate-300 text-xs font-medium hover:bg-white/10 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-emerald-300 shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span>{{ __("Presensi Token 6 Karakter") }}</span>
                    </span>
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-slate-300 text-xs font-medium hover:bg-white/10 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-sky-300 shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18c-2.305 0-4.408.867-6 2.292m0-14.25v14.25" />
                        </svg>
                        <span>{{ __("Perpustakaan Digital") }}</span>
                    </span>
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/5 border border-white/10 text-slate-300 text-xs font-medium hover:bg-white/10 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-purple-300 shrink-0">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                        </svg>
                        <span>{{ __("Arsip & Surat TU") }}</span>
                    </span>
                </div>

            </div>

        </div>

    </div>

    {{-- Sliding Door Transition Overlay --}}
    <div id="transitionOverlay">
        <div id="leftDoor" class="door left-door"></div>
        <div id="rightDoor" class="door right-door"></div>
        <div class="center-glow">
            <div></div>
        </div>
    </div>

    {{-- Real-Time Login Validation, BFCache Button Reset & Password Visibility Script --}}
    <script>
        // Cache DOM references for real-time validation and submit state updates
        const loginForm = document.getElementById('loginForm');
        const usernameInput = document.getElementById('username');
        const passwordInput = document.getElementById('password');
        const usernameError = document.getElementById('usernameError');
        const passwordError = document.getElementById('passwordError');
        const clientErrorAlert = document.getElementById('clientErrorAlert');
        const clientErrorText = document.getElementById('clientErrorText');
        const loginButton = document.getElementById('loginButton');

        // RFC 5322-compliant regular expression for full email format validation
        const emailRegex = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/;

        // Display an inline validation error message and highlight the field in red
        function setFieldError(input, errorEl, message) {
            errorEl.innerHTML = `
                <svg class="w-3.5 h-3.5 text-rose-500 shrink-0 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                </svg>
                <span>${message}</span>
            `;
            errorEl.classList.remove('hidden');
            input.classList.remove('border-emerald-500', 'ring-emerald-500/20', 'border-gray-200');
            input.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');
        }

        // Clear any field error and highlight the input in green to indicate valid input
        function setFieldSuccess(input, errorEl) {
            errorEl.classList.add('hidden');
            errorEl.innerHTML = '';
            input.classList.remove('border-rose-500', 'ring-rose-500/20', 'border-gray-200');
            input.classList.add('border-emerald-500', 'ring-2', 'ring-emerald-500/20');
        }

        // Restore an empty, untouched field back to its neutral border state
        function resetFieldState(input, errorEl) {
            errorEl.classList.add('hidden');
            errorEl.innerHTML = '';
            input.classList.remove('border-rose-500', 'ring-rose-500/20', 'border-emerald-500', 'ring-emerald-500/20');
            input.classList.add('border-gray-200');
        }

        // Validate the email field in real time (only valid email addresses are accepted)
        function validateUsernameRealtime(isSubmit = false) {
            const val = usernameInput.value.trim();

            if (!val) {
                if (isSubmit) {
                    setFieldError(usernameInput, usernameError, 'Email tidak boleh kosong!');
                    return false;
                }
                resetFieldState(usernameInput, usernameError);
                return null;
            }

            // Require an '@' character before checking the full domain structure
            if (!val.includes('@')) {
                setFieldError(usernameInput, usernameError, 'Email tidak valid (harus mengandung karakter @)');
                return false;
            }

            // Validate against the full email regex and provide specific format hints
            if (!emailRegex.test(val)) {
                if (!val.split('@')[1] || val.endsWith('@')) {
                    setFieldError(usernameInput, usernameError, 'Email tidak valid: masukkan domain setelah tanda @ (contoh: @sekolah.sch.id)');
                } else if (!val.includes('.')) {
                    setFieldError(usernameInput, usernameError, 'Email tidak valid: domain belum memiliki ekstensi (contoh: .com atau .id)');
                } else if (val.endsWith('.')) {
                    setFieldError(usernameInput, usernameError, 'Email tidak valid: domain tidak boleh diakhiri tanda titik.');
                } else {
                    setFieldError(usernameInput, usernameError, 'Email tidak valid');
                }
                return false;
            }

            // Mark field as valid when the email matches RFC rules
            setFieldSuccess(usernameInput, usernameError);
            return true;
        }

        // Validate the password field in real time (non-empty and minimum 4 characters)
        function validatePasswordRealtime(isSubmit = false) {
            const val = passwordInput.value;

            if (!val) {
                if (isSubmit) {
                    setFieldError(passwordInput, passwordError, 'Password wajib diisi!');
                    return false;
                }
                resetFieldState(passwordInput, passwordError);
                return null;
            }

            if (val.length < 4) {
                setFieldError(passwordInput, passwordError, 'Password minimal 4 karakter!');
                return false;
            }

            setFieldSuccess(passwordInput, passwordError);
            return true;
        }

        // Hide the top global alert banner once both input errors have been resolved
        function checkGlobalAlert() {
            const hasUsernameErr = !usernameError.classList.contains('hidden');
            const hasPasswordErr = !passwordError.classList.contains('hidden');
            if (!hasUsernameErr && !hasPasswordErr) {
                clientErrorAlert.classList.add('hidden');
            }
        }

        // Attach real-time input and blur listeners to email and password inputs
        usernameInput.addEventListener('input', () => {
            validateUsernameRealtime(false);
            checkGlobalAlert();
        });

        usernameInput.addEventListener('blur', () => {
            if (usernameInput.value.trim() === '') {
                setFieldError(usernameInput, usernameError, 'Email tidak boleh kosong!');
            } else {
                validateUsernameRealtime(true);
            }
        });

        passwordInput.addEventListener('input', () => {
            validatePasswordRealtime(false);
            checkGlobalAlert();
        });

        passwordInput.addEventListener('blur', () => {
            if (passwordInput.value !== '') {
                validatePasswordRealtime(true);
            }
        });

        // Reset the login button state so it does not stay stuck spinning on browser back navigation
        function resetLoginButton() {
            if (!loginButton) return;
            loginButton.disabled = false;
            loginButton.classList.remove('opacity-75', 'cursor-not-allowed');
            loginButton.innerHTML = `<span>Masuk ke Akun</span>`;
        }

        // Restore button state on BFCache restore, history popstate, and initial DOM ready
        window.addEventListener('pageshow', function (event) {
            resetLoginButton();
        });
        window.addEventListener('popstate', function () {
            resetLoginButton();
        });
        document.addEventListener('DOMContentLoaded', function () {
            resetLoginButton();
        });

        // Handle login form submission: block invalid input or show loading spinner while submitting
        loginForm.addEventListener('submit', function (e) {
            const isUserValid = validateUsernameRealtime(true);
            const isPassValid = validatePasswordRealtime(true);

            if (!isUserValid || !isPassValid) {
                e.preventDefault();
                clientErrorText.innerText = 'Harap periksa dan lengkapi format data login yang bertanda merah.';
                clientErrorAlert.classList.remove('hidden');

                if (window.PiyAudio) window.PiyAudio.playError();
                if (window.showPiyToast) window.showPiyToast('Harap periksa dan lengkapi email atau password login yang valid.', 'error');

                if (!isUserValid) {
                    usernameInput.focus();
                } else if (!isPassValid) {
                    passwordInput.focus();
                }
                return false;
            }

            // Validation passed: play pop feedback, hide error banner, and lock button with spinner
            if (window.PiyAudio) window.PiyAudio.playPop();
            clientErrorAlert.classList.add('hidden');
            loginButton.innerHTML = `
                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Memproses Login...</span>
            `;
            loginButton.disabled = true;
            loginButton.classList.add('opacity-75', 'cursor-not-allowed');
        });

        // Password show/hide toggle with dynamic accent color support from localStorage
        const togglePassword = document.getElementById("togglePassword");
        const password = document.getElementById("password");
        const eyeOpen = document.getElementById("eyeOpen");
        const eyeClose = document.getElementById("eyeClose");

        // Hex color map matching the portal's selectable accent themes
        const ACCENT_COLORS = {
            blue: '#2563eb',
            indigo: '#4f46e5',
            emerald: '#059669',
            amber: '#d97706',
            rose: '#e11d48',
            mono: '#0f172a'
        };

        // Read the saved accent theme key from localStorage (defaults to 'blue')
        function getActiveAccentColor() {
            const acc = localStorage.getItem('simaset_accent') || 'blue';
            return ACCENT_COLORS[acc] || ACCENT_COLORS.blue;
        }

        // Apply the active accent color to the eye button while password is visible
        function updateToggleColor() {
            if (!togglePassword || !password) return;
            const accent = getActiveAccentColor();
            if (password.type === 'text') {
                togglePassword.style.color = accent;
            } else {
                togglePassword.style.color = '';
            }
        }

        if (togglePassword && password) {
            togglePassword.addEventListener("click", function () {
                if (password.type === "password") {
                    password.type = "text";
                    if (eyeOpen) eyeOpen.classList.add("hidden");
                    if (eyeClose) eyeClose.classList.remove("hidden");
                } else {
                    password.type = "password";
                    if (eyeClose) eyeClose.classList.add("hidden");
                    if (eyeOpen) eyeOpen.classList.remove("hidden");
                }
                updateToggleColor();
            });

            togglePassword.addEventListener("mouseenter", function () {
                if (password.type === "password") {
                    togglePassword.style.color = getActiveAccentColor();
                }
            });

            togglePassword.addEventListener("mouseleave", function () {
                if (password.type === "password") {
                    togglePassword.style.color = '';
                }
            });

            // Sync toggle icon color if accent theme changes in another tab or custom event
            window.addEventListener('storage', updateToggleColor);
            window.addEventListener('erp-accent-change', updateToggleColor);
        }
    </script>

    {{-- Prevent Dragging or Selecting Showcase Images --}}
    <style>
        img {
            -webkit-user-drag: none;
            user-select: none;
            pointer-events: none;
        }
    </style>

    {{-- Global Micro-Interactions, Frontend Form Validation, i18n, Rate-Limit Modal & Flash Toasts --}}
    <link rel="stylesheet" href="{{ asset('assets/micro-interactions.css') }}?v={{ @filemtime(public_path('assets/micro-interactions.css')) ?: time() }}">
    <script src="{{ asset('assets/form-validation.js') }}"></script>
    <script defer src="{{ asset('assets/micro-interactions.js') }}?v={{ @filemtime(public_path('assets/micro-interactions.js')) ?: time() }}"></script>
    @include('partials.i18n_script')
    @include('partials.rate_limit_modal')
    @include('partials.flash_toast')
</body>

</html>