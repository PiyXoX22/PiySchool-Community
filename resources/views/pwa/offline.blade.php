{{--
    PWA Offline Fallback Page
    Purpose: Standalone fallback screen served by the service worker when the user has no active network connection.
    Key Variables / Includes:
      - app()->getLocale(): Sets the HTML document language attribute.
      - partials.i18n_script: Loads client-side translation support.
    Main User Actions:
      - Read the offline status notice and click "Muat Ulang Halaman" (Reload Page) to retry loading the app.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    {{-- Document Metadata, Tailwind CDN & Custom Pulse Animation --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Sistem Sedang Offline - PiySchool ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #f8fafc;
        }

        .offline-pulse {
            animation: pulseSlow 3s infinite;
        }

        @keyframes pulseSlow {

            0%,
            100% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(1.05);
                opacity: 0.8;
            }
        }
    </style>
</head>

<body class="h-screen w-screen flex items-center justify-center bg-slate-900 text-slate-100 overflow-hidden px-6">
    {{-- Centered Offline Status Card --}}
    <div
        class="max-w-lg w-full bg-slate-800 rounded-3xl p-8 md:p-12 text-center border border-slate-700 shadow-2xl relative">
        {{-- Decorative Background Glow --}}
        <div
            class="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 w-32 h-32 bg-rose-500 rounded-full blur-[80px] opacity-40">
        </div>

        {{-- Pulsing Disconnected Wi-Fi Icon --}}
        <div
            class="offline-pulse w-24 h-24 bg-rose-500/10 text-rose-500 mx-auto rounded-3xl flex items-center justify-center mb-8 border border-rose-500/20">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                stroke="currentColor" class="w-12 h-12">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z" />
                {{-- Diagonal offline slash across the Wi-Fi icon --}}
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18" stroke-width="2"
                    class="text-rose-400" />
            </svg>
        </div>

        {{-- Offline Heading & Guidance Message --}}
        <h1 class="text-2xl md:text-3xl font-bold mb-3 text-white">Oops, Anda Sedang Offline!</h1>
        <p class="text-slate-400 text-sm md:text-base mb-8 leading-relaxed">
            Sepertinya koneksi internet Anda terputus. Silakan hubungkan kembali ke Wi-Fi atau jaringan seluler untuk
            kembali mengakses PiySchool Dashboard.
        </p>

        {{-- Retry / Reload Page Button --}}
        <button onclick="window.location.reload()" class="w-full inline-flex items-center justify-center gap-3 text-white font-semibold py-3 px-6 rounded-2xl shadow-sm transition-all hover:-translate-y-0.5 active:translate-y-0" :class="accentClasses[accentColor].solidBtn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                stroke="currentColor" class="w-5 h-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
            </svg>
            Muat Ulang Halaman
        </button>
    </div>

    {{-- Client-Side Internationalization Helper Script --}}
    @include('partials.i18n_script')
</body>

</html>