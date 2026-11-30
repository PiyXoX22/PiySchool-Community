{{--
    Template: Forgot Password Page (auth/forgot-password.blade.php)
    Purpose: Allows unauthenticated users to request a password reset link via email.
    Key Variables:
      - session('error') / session('success'): Flash feedback messages displayed via toast hooks.
      - $errors: Laravel validation errors (first error passed to toast hook).
      - old('email'): Preserves the submitted email input on validation failure.
    Main User Actions:
      - Switch UI language via the language switcher partial.
      - Return to the login page.
      - Submit a registered email address to receive password reset instructions.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi — PiySchool ERP</title>
    <meta name="description" content="Atur ulang kata sandi akun portal PiySchool Anda secara aman via link verifikasi email.">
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
    <meta property="og:title" content="Lupa Kata Sandi — PiySchool ERP">
    <meta property="og:description" content="Atur ulang kata sandi akun portal PiySchool Anda secara aman via link verifikasi email.">
    <meta property="og:image" content="{{ asset('assets/logo.png') }}">
    <meta property="og:site_name" content="PiySchool">
    <meta property="og:locale" content="id_ID">

    {{-- Twitter Card Metadata --}}
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="Lupa Kata Sandi — PiySchool ERP">
    <meta name="twitter:description" content="Atur ulang kata sandi akun portal PiySchool Anda secara aman via link verifikasi email.">
    <meta name="twitter:image" content="{{ asset('assets/logo.png') }}">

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

<body class="min-h-screen bg-white overflow-y-auto font-sans">

    {{-- Main Two-Column Responsive Layout Wrapper --}}
    <div class="flex flex-col lg:flex-row min-h-screen">

        {{-- Left Column (50% on Desktop): Password Reset Request Form --}}
        <div class="w-full lg:w-[50%] flex items-center justify-center bg-white px-8 md:px-16 lg:px-24 py-12">

            <div class="w-full max-w-md fade-in">

                {{-- Top Navigation Bar: Public Language Switcher & Back to Login Link --}}
                <div class="mb-8 flex items-center justify-between gap-4">
                    <div class="order-last shrink-0">
                        @include('partials.language_switcher', ['variant' => 'public'])
                    </div>
                    <a href="{{ route('login') }}"
                        class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-brand-500 transition">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7">
                            </path>
                        </svg>
                        {{ __('Kembali ke Masuk') }}
                    </a>
                </div>

                {{-- Page Heading & Instructions --}}
                <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ __('Reset Password') }}</h1>
                <p class="text-gray-500 text-sm mb-8">{{ __("Masukkan email terdaftar Anda untuk menerima instruksi reset kata sandi.") }}</p>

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

                {{-- Password Reset Link Request Form --}}
                <form id="forgotForm" action="{{ route('password.email') }}" method="POST" class="space-y-4">
                    @csrf

                    {{-- Registered Email Input --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-800 mb-2">
                            {{ __("Alamat Email") }}<span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                            class="block w-full px-4 py-3 text-sm border border-gray-200 rounded-lg focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none transition placeholder-gray-400"
                            placeholder="info@gmail.com">
                    </div>

                    {{-- Submit Button (Disabled with Loading Text on Submit) --}}
                    <button id="resetButton"
                        class="w-full bg-brand-500 hover:bg-brand-600 text-white py-3 rounded-lg btn-animate font-semibold text-sm transition mt-2">
                        {{ __("Kirim Link Reset Password") }}
                    </button>
                </form>

                {{-- Footer Login Link & Copyright --}}
                <p class="text-sm text-gray-600 mt-8">
                    {{ __("Ingat informasi akun Anda?") }} <a href="{{ route('login') }}"
                        class="text-brand-500 hover:underline font-medium">{{ __("Masuk ke Akun") }}</a>
                </p>

                <p class="text-xs text-gray-400 mt-10">
                    © {{ date('Y') }} PiySchool
                </p>

            </div>

        </div>

        {{-- Right Column (50% on Desktop): 3D School Illustration & Product Highlights --}}
        <div class="hidden lg:flex lg:w-[50%] min-h-screen items-center justify-center relative overflow-hidden bg-gradient-to-br from-indigo-900 via-sky-900 to-slate-950 px-10 py-12 selection:bg-amber-400 selection:text-slate-900">
            
            {{-- Decorative Ambient Glow Orbs --}}
            <div class="absolute -top-20 -left-20 w-80 h-80 bg-pink-500/20 rounded-full blur-[100px] pointer-events-none"></div>
            <div class="absolute -bottom-20 -right-20 w-80 h-80 bg-amber-400/20 rounded-full blur-[100px] pointer-events-none"></div>
            <div class="absolute top-1/3 right-10 w-60 h-60 bg-sky-400/20 rounded-full blur-[80px] pointer-events-none"></div>

            <div class="relative z-10 w-full max-w-lg flex flex-col items-center text-center fade-in">
                
                {{-- Top Brand Pill Badge --}}
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/15 backdrop-blur-xl border border-white/25 text-white text-xs font-bold mb-4 shadow-lg shadow-sky-500/20">
                    <x-heroicon-o-sparkles class="w-4 h-4 text-amber-300" />
                    <span>PiySchool • Sahabat Cerdas Sekolah</span>
                    <span class="bg-gradient-to-r from-amber-400 to-orange-400 text-slate-900 text-[10px] font-black px-2 py-0.5 rounded-full uppercase tracking-wider">3D EdTech</span>
                </div>

                {{-- 3D Illustration Showcase Frame with Floating Badges --}}
                <div class="relative w-full rounded-[36px] p-2 bg-gradient-to-b from-white/30 via-white/10 to-transparent shadow-2xl backdrop-blur-md mb-6">
                    
                    <div class="relative overflow-hidden rounded-[30px] aspect-square w-full shadow-inner bg-slate-900 group">
                        <img src="{{ asset('assets/disney_school_3d.jpg') }}" alt="Ilustrasi Sekolah 3D Disney Pixar PiySchool"
                            class="w-full h-full object-cover rounded-[30px] transform group-hover:scale-105 transition-transform duration-700 ease-out">

                        {{-- Bottom Gradient Overlay for Caption Legibility --}}
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-black/10"></div>

                        {{-- Floating Info Badges --}}
                        <div class="absolute top-4 left-4 bg-white/95 text-slate-900 text-xs font-extrabold px-3.5 py-2 rounded-2xl shadow-xl flex items-center gap-2 animate-float-slow border border-white/80">
                            <x-heroicon-o-academic-cap class="w-5 h-5 text-white" />
                            <div>
                                <div class="text-[10px] text-brand-600 font-bold uppercase tracking-wider">Siswa Ceria</div>
                                <div class="text-xs font-black text-slate-800">Kurikulum Merdeka</div>
                            </div>
                        </div>

                        <div class="absolute bottom-4 right-4 bg-gradient-to-r from-amber-400 to-orange-400 text-slate-900 text-xs font-black px-3.5 py-2 rounded-2xl shadow-xl flex items-center gap-2 animate-float-reverse border border-amber-300">
                            <x-heroicon-o-star class="w-5 h-5 text-white" />
                            <div class="text-left">
                                <div class="text-[10px] text-amber-900 font-bold uppercase tracking-wider">Semua Terhubung</div>
                                <div class="text-xs font-black text-slate-950">15+ Modul Terpadu</div>
                            </div>
                        </div>

                        {{-- Bottom Overlay Caption --}}
                        <div class="absolute bottom-4 left-4 text-left max-w-[200px]">
                            <h3 class="text-white font-black text-base drop-shadow-md">Belajar Jadi Menyenangkan</h3>
                            <p class="text-white/80 text-[11px] drop-shadow-sm">Sistem ERP sekolah paling ramah & mudah.</p>
                        </div>
                    </div>

                </div>

                {{-- Marketing Headline & Description --}}
                <h2 class="text-2xl xl:text-3xl font-black text-white tracking-tight leading-snug mb-2">
                    Jadikan Sekolah Anda <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-300 via-pink-300 to-sky-300">
                        Lebih Pintar, Seru & Modern!
                    </span>
                </h2>
                <p class="text-slate-300 text-xs sm:text-sm max-w-md leading-relaxed mb-6 font-medium">
                    Kelola e-Rapor, SPP online, absensi, hingga inventaris aset sekolah dengan tampilan yang menyenangkan dan gampang dipahami guru maupun murid.
                </p>

                {{-- Feature Highlight Pills --}}
                <div class="flex flex-wrap justify-center gap-2 w-full text-xs">
                    <span class="px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 backdrop-blur-md border border-white/20 text-white font-semibold flex items-center gap-1.5 transition">
                        <x-heroicon-o-document-text class="w-4 h-4 inline-block shrink-0" /> e-Rapor Otomatis
                    </span>
                    <span class="px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 backdrop-blur-md border border-white/20 text-white font-semibold flex items-center gap-1.5 transition">
                        <x-heroicon-o-credit-card class="w-4 h-4 inline-block shrink-0" /> Bayar SPP 1-Klik
                    </span>
                    <span class="px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 backdrop-blur-md border border-white/20 text-white font-semibold flex items-center gap-1.5 transition">
                        <x-heroicon-o-device-phone-mobile class="w-4 h-4 inline-block shrink-0" /> Notifikasi WhatsApp
                    </span>
                    <span class="px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 backdrop-blur-md border border-white/20 text-white font-semibold flex items-center gap-1.5 transition">
                        <x-heroicon-o-qr-code class="w-4 h-4 inline-block shrink-0" /> Tracking Aset QR
                    </span>
                </div>

            </div>

        </div>

    </div>

    {{-- Form Submit Loading State & Optional Password Visibility Toggle Handlers --}}
    <script>
        // Disable submit button and show loading text while the password reset email request is sent
        const forgotForm = document.getElementById('forgotForm');
        forgotForm.addEventListener('submit', function () {
            const btn = document.getElementById('resetButton');
            btn.innerHTML = 'Resetting Password...';
            btn.disabled = true;
            btn.classList.add('opacity-70');
        });

        // Password visibility toggle handler (toggles input type between password and text)
        const togglePassword = document.getElementById("togglePassword");
        const password = document.getElementById("password");
        const eyeOpen = document.getElementById("eyeOpen");
        const eyeClose = document.getElementById("eyeClose");

        togglePassword.addEventListener("click", function () {
            if (password.type === "password") {
                password.type = "text";
                eyeOpen.classList.add("hidden");
                eyeClose.classList.remove("hidden");
            } else {
                password.type = "password";
                eyeClose.classList.add("hidden");
                eyeOpen.classList.remove("hidden");
            }
        });

        // Confirm password visibility toggle handler
        const toggleConfirmPassword = document.getElementById("toggleConfirmPassword");
        const confirmPassword = document.getElementById("confirmPassword");
        const confirmEyeOpen = document.getElementById("confirmEyeOpen");
        const confirmEyeClose = document.getElementById("confirmEyeClose");

        toggleConfirmPassword.addEventListener("click", function () {
            if (confirmPassword.type === "password") {
                confirmPassword.type = "text";
                confirmEyeOpen.classList.add("hidden");
                confirmEyeClose.classList.remove("hidden");
            } else {
                confirmPassword.type = "password";
                confirmEyeClose.classList.add("hidden");
                confirmEyeOpen.classList.remove("hidden");
            }
        });
    </script>

    {{-- Prevent Dragging or Selecting Showcase Images --}}
    <style>
        img {
            -webkit-user-drag: none;
            user-select: none;
            pointer-events: none;
        }
    </style>

    {{-- Global Frontend Validation Engine, Flash Toast Notifications & Client-Side i18n --}}
    <script src="{{ asset('assets/form-validation.js') }}"></script>
    @include('partials.flash_toast')
    @include('partials.i18n_script')
</body>

</html>