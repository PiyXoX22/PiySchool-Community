{{--
    Layout: Shared HTTP Error Page Layout
    Purpose: Provides a consistent, animated error screen for standard HTTP error views (e.g., 404, 419, 500).
    Key Sections Yielded:
      - `@yield('title')`: Document title and main `<h1>` heading
      - `@yield('code')`: Large HTTP status code displayed above the video emblem
      - `@yield('message')`: Short summary line under the heading
      - `@yield('description')`: Detailed explanation for the user
    User Actions: Navigate back to the previous page (when a distinct referrer exists) or return to the main dashboard (`url('/')`).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="antialiased">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - PiySchool</title>

    {{-- Tailwind CSS CDN & custom animations --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Configure custom brand colors and keyframe animations for error visuals
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            500: '#4A6CF7',
                            600: '#3B5CD9',
                        }
                    },
                    animation: {
                        'float': 'float 3s ease-in-out infinite',
                        'pulse-glow': 'pulseGlow 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    },
                    keyframes: {
                        float: {
                            '0%, 100%': { transform: 'translateY(0)' },
                            '50%': { transform: 'translateY(-20px)' },
                        },
                        pulseGlow: {
                            '0%, 100%': { opacity: 1, transform: 'scale(1)' },
                            '50%': { opacity: .5, transform: 'scale(1.05)' },
                        }
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        /* Subtle upward fade-in entrance used sequentially across layout blocks */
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
    </style>
</head>

<body class="min-h-screen bg-white flex flex-col items-center justify-center p-6 font-sans">

    {{-- HTTP Error Code Display Above the Video Emblem --}}
    <div class="mb-6 fade-in text-center" style="animation-delay: 0s;">
        <span class="text-brand-500 font-extrabold text-6xl md:text-7xl leading-none tracking-tighter drop-shadow-sm">
            @yield('code')
        </span>
    </div>

    {{-- Circular Looping Video Animation (unblurred, full clarity) --}}
    <div class="relative w-48 h-48 md:w-56 md:h-56 mb-8 flex items-center justify-center overflow-hidden rounded-full shadow-2xl shadow-gray-200 border-[6px] border-white fade-in"
        style="animation-delay: 0.1s;">
        {{-- Circular Video Background --}}
        <video autoplay loop muted playsinline class="absolute inset-0 w-full h-full object-cover">
            <source src="{{ asset('errors/video.mp4') }}" type="video/mp4">
        </video>
    </div>

    {{-- Centered Error Heading, Summary, Description & Navigation Buttons --}}
    <div class="text-center max-w-xl fade-in" style="animation-delay: 0.2s;">
        <h1 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4 tracking-tight">@yield('title')</h1>
        <p class="text-gray-500 text-base md:text-lg mb-2">@yield('message')</p>
        <p class="text-gray-400 text-sm md:text-base leading-relaxed mb-10">@yield('description')</p>

        {{-- Side-by-Side Action Buttons --}}
        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">

            {{-- Show "Previous Page" button only if a different previous URL exists --}}
            @if(url()->previous() && url()->previous() !== url()->current())
                <a href="javascript:history.back()"
                    class="inline-flex justify-center items-center px-6 py-3 border border-gray-300 shadow-sm text-sm font-semibold rounded-lg text-gray-700 bg-white hover:bg-gray-50 hover:text-brand-500 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 w-full sm:w-auto">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    Halaman Sebelumnya
                </a>
            @endif

            {{-- Primary button returning the user to the application root/dashboard --}}
            <a href="{{ url('/') }}"
                class="inline-flex justify-center items-center px-6 py-3 border border-transparent shadow-lg shadow-brand-500/30 text-sm font-semibold rounded-lg text-white bg-brand-500 hover:bg-brand-600 transition hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 w-full sm:w-auto">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                    </path>
                </svg>
                Dashboard Utama
            </a>

        </div>

    </div>

    {{-- Copyright Footer --}}
    <div class="mt-16 text-center text-xs text-gray-400 fade-in" style="animation-delay: 0.3s;">
        © {{ date('Y') }} PiySchool ERP. Sistem terintegrasi dengan pengamanan ketat.
    </div>

    {{-- Shared client-side localization helper --}}
    @include('partials.i18n_script')
</body>

</html>