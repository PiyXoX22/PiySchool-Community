{{--
    Page: HTTP 429 Too Many Requests (Rate Limit) Error Page
    Purpose: Standalone error page shown when a user exceeds request rate limits (e.g., >5 attempts per minute).
    Key Variables: None (uses Laravel's `app()->getLocale()` for the HTML `lang` attribute).
    User Actions: Wait for the 60-second live countdown to finish before clicking "Retry", or click "Back" to return.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="antialiased">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>429 - Terlalu Banyak Permintaan | PiySchool ERP</title>

    {{-- Tailwind CSS CDN & Plus Jakarta Sans font --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        // Configure custom Tailwind font family and brand color palette
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 text-slate-800 flex items-center justify-center p-4 sm:p-6">

    {{-- Main Flat White Error Card --}}
    <div class="w-full max-w-lg bg-white border border-slate-200 rounded-2xl p-8 sm:p-10 shadow-sm text-center">

        {{-- Top Rate-Limit Status Badge --}}
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-xs font-semibold mb-6">
            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
            HTTP 429 &bull; Rate Limit Protected
        </div>

        {{-- Security Lock Icon --}}
        <div class="mx-auto w-20 h-20 rounded-2xl bg-blue-50 border border-blue-200 flex items-center justify-center mb-6 text-blue-600">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
            </svg>
        </div>

        {{-- Error Heading & Explanation --}}
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 mb-2">
            Aktivitas Terlalu Cepat
        </h1>
        <p class="text-slate-600 text-sm leading-relaxed mb-6">
            Sistem mendeteksi lebih dari <strong class="text-blue-600 font-semibold">5 kali percobaan dalam 1 menit</strong>. Demi menjaga keamanan akun dan kestabilan sistem, akses Anda ditangguhkan sejenak.
        </p>

        {{-- Live 60-Second Countdown Box --}}
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 mb-6">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                Dapat Mencoba Kembali Dalam
            </div>
            <div class="flex items-center justify-center gap-2">
                <span id="countdownText" class="font-mono text-4xl font-extrabold text-blue-600">
                    60s
                </span>
            </div>

            {{-- Animated Countdown Progress Bar --}}
            <div class="w-full bg-slate-200 rounded-full h-2 mt-4 overflow-hidden">
                <div id="countdownBar" class="bg-blue-600 h-full rounded-full transition-all duration-1000 ease-linear w-full"></div>
            </div>
        </div>

        {{-- Action Buttons (Retry disabled until countdown reaches 0, plus Back link) --}}
        <div class="flex flex-col sm:flex-row gap-3 justify-center items-center">
            <button id="btnRetry" onclick="window.location.reload()" disabled
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl font-semibold text-sm bg-slate-100 text-slate-400 cursor-not-allowed transition-colors border border-slate-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                <span id="btnRetryText">Tunggu Countdown...</span>
            </button>

            <a href="javascript:history.back()"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl font-medium text-sm bg-white hover:bg-slate-50 text-slate-700 transition-colors border border-slate-300">
                Kembali
            </a>
        </div>

        {{-- Security Layer Footer --}}
        <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-center gap-2 text-xs text-slate-500">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            <span>PiySchool Security Layer &bull; Perlindungan Brute-force & Anti-Spam</span>
        </div>
    </div>

    {{-- Real-Time Countdown Script --}}
    <script>
        // Initialize 60-second cooldown counter and cache DOM element references
        let timeLeft = 60;
        const totalTime = 60;
        const countdownText = document.getElementById('countdownText');
        const countdownBar = document.getElementById('countdownBar');
        const btnRetry = document.getElementById('btnRetry');
        const btnRetryText = document.getElementById('btnRetryText');

        // Tick every 1 second to update the remaining seconds and shrink the progress bar
        const timer = setInterval(() => {
            timeLeft--;
            if (timeLeft <= 0) {
                // Cooldown finished: stop timer, clear progress bar, and enable the Retry button
                clearInterval(timer);
                countdownText.textContent = typeof window.erpTranslateText === 'function' ? window.erpTranslateText('Siap!') : 'Siap!';
                countdownBar.style.width = '0%';

                btnRetry.disabled = false;
                btnRetry.className = 'w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl font-semibold text-sm bg-blue-600 hover:bg-blue-700 text-white transition-colors cursor-pointer';
                btnRetryText.textContent = typeof window.erpTranslateText === 'function' ? window.erpTranslateText('Coba Lagi Sekarang') : 'Coba Lagi Sekarang';
            } else {
                // Still cooling down: display remaining seconds and proportional bar width
                countdownText.textContent = timeLeft + 's';
                const percent = (timeLeft / totalTime) * 100;
                countdownBar.style.width = percent + '%';
            }
        }, 1000);
    </script>

    {{-- Shared client-side localization helper --}}
    @include('partials.i18n_script')
</body>

</html>
