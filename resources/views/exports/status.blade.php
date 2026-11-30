{{--
    Page: Background Export Job Status Monitor
    Purpose: Displays real-time progress for queued PDF/document export tasks and automatically downloads the file once ready.
    Key Variables:
      - `$task`: Export task model containing `title`, `model_name`, `uuid`, and initial `status`.
    User Actions:
      - Wait for automatic status polling (`export.status.check` route) and auto-download on completion.
      - Manually click "Download PDF File" if needed or close the popup/tab with "Close Window".
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $task->title ?? 'Memproses Ekspor Berkas' }} - PiySchool</title>
    {{-- Tailwind CSS CDN & dark mode initialization --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Enable class-based dark mode and apply the user's saved or OS-preferred theme immediately
        tailwind.config = {
            darkMode: 'class'
        };
        if (localStorage.getItem('darkMode') === 'true' || (!('darkMode' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen flex items-center justify-center p-4 sm:p-6 transition-colors duration-200">

    {{-- Centered Export Status Card --}}
    <div class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-8 sm:p-10 shadow-sm text-center">
        {{-- Dynamic Status Icon Container (toggles between spinner, checkmark, and error X via JS) --}}
        <div class="mx-auto w-20 h-20 rounded-2xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 flex items-center justify-center mb-6 text-blue-600 dark:text-blue-400">
            <svg id="iconLoading" class="w-10 h-10 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <svg id="iconSuccess" class="w-10 h-10 text-emerald-600 dark:text-emerald-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
            </svg>
            <svg id="iconFailed" class="w-10 h-10 text-rose-600 dark:text-rose-400 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </div>

        {{-- Status Title & Description (updated dynamically during polling) --}}
        <h1 id="statusTitle" class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white mb-2">
            Sedang Memproses Ekspor di Antrean
        </h1>
        <p id="statusDesc" class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed mb-6">
            Sistem sedang menyusun berkas melalui <strong class="text-blue-600 dark:text-blue-400 font-semibold">Queue Worker</strong> di latar belakang agar server tetap responsif.
        </p>

        {{-- Visual Progress Bar --}}
        <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-2.5 overflow-hidden mb-6 border border-slate-200 dark:border-slate-700">
            <div id="progressBar" class="bg-blue-600 h-full rounded-full transition-all duration-500 w-1/3"></div>
        </div>

        {{-- Task Metadata Summary Card --}}
        <div class="bg-slate-50 dark:bg-slate-800/60 rounded-xl p-4 border border-slate-200 dark:border-slate-700 mb-6 text-left space-y-2 text-xs">
            <div class="flex justify-between items-center text-slate-600 dark:text-slate-400">
                <span>Modul Target:</span>
                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $task->model_name ?? 'Universal' }}</span>
            </div>
            <div class="flex justify-between items-center text-slate-600 dark:text-slate-400">
                <span>ID Tugas (UUID):</span>
                <span class="font-mono text-slate-500 dark:text-slate-400 truncate max-w-[200px]">{{ $task->uuid }}</span>
            </div>
            <div class="flex justify-between items-center text-slate-600 dark:text-slate-400">
                <span>Status Antrean:</span>
                <span id="badgeStatus" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 capitalize">
                    {{ $task->status }}
                </span>
            </div>
        </div>

        {{-- Action Buttons (Download button stays hidden until job completes) --}}
        <div class="flex flex-col sm:flex-row gap-3 justify-center items-center">
            <a id="btnDownload" href="#" class="hidden w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl text-sm font-semibold text-white transition-all shadow-sm hover:-translate-y-0.5 active:translate-y-0" :class="accentClasses[accentColor].solidBtn">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Unduh Berkas PDF
            </a>
            <button id="btnClose" onclick="window.close()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl font-medium text-sm bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-700 transition-colors">
                Tutup Jendela
            </button>
        </div>

        <p class="text-xs text-slate-400 dark:text-slate-500 mt-8">
            PiySchool Queue &bull; Pemrosesan Data Cepat &amp; Stabil
        </p>
    </div>

    {{-- Asynchronous Queue Status Polling Script --}}
    <script>
        // Server endpoint and task identifier used to poll export completion
        const taskUuid = "{{ $task->uuid }}";
        const checkUrl = "{{ route('export.status.check', $task->uuid) }}";
        let isDownloaded = false;

        // Fetch current job status from the API and update UI icons, progress bar, and text
        async function pollStatus() {
            try {
                const response = await fetch(checkUrl, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();

                // Cache UI elements to update in place
                const progressBar = document.getElementById('progressBar');
                const badgeStatus = document.getElementById('badgeStatus');
                const statusTitle = document.getElementById('statusTitle');
                const statusDesc = document.getElementById('statusDesc');
                const iconLoading = document.getElementById('iconLoading');
                const iconSuccess = document.getElementById('iconSuccess');
                const iconFailed = document.getElementById('iconFailed');
                const btnDownload = document.getElementById('btnDownload');

                badgeStatus.textContent = data.status;

                // State transition: job is actively rendering PDF in the queue worker
                if (data.status === 'processing') {
                    progressBar.style.width = '65%';
                    badgeStatus.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-medium bg-blue-50 text-blue-700 border border-blue-200 capitalize';
                    statusTitle.textContent = 'Sedang Menyusun Berkas PDF...';
                    statusDesc.textContent = 'Data sedang divalidasi dan dirender ke dalam dokumen berformat PDF.';
                // State transition: job succeeded -> reveal download button, auto-trigger download once, and stop polling
                } else if (data.status === 'completed') {
                    progressBar.style.width = '100%';
                    progressBar.className = 'bg-emerald-600 h-full rounded-full transition-all duration-500';
                    badgeStatus.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 capitalize';
                    
                    iconLoading.classList.add('hidden');
                    iconSuccess.classList.remove('hidden');

                    statusTitle.textContent = typeof window.erpTranslateText === 'function' ? window.erpTranslateText('Berkas Berhasil Dibuat!') : 'Berkas Berhasil Dibuat!';
                    statusDesc.textContent = typeof window.erpTranslateText === 'function' ? window.erpTranslateText('Dokumen PDF telah selesai dikompilasi oleh antrean dan otomatis diunduh ke peramban Anda.') : 'Dokumen PDF telah selesai dikompilasi oleh antrean dan otomatis diunduh ke peramban Anda.';

                    btnDownload.href = data.download_url;
                    btnDownload.classList.remove('hidden');

                    if (!isDownloaded && data.download_url) {
                        isDownloaded = true;
                        window.location.href = data.download_url;
                    }
                    return;
                // State transition: job failed -> show error icon/message and stop polling
                } else if (data.status === 'failed') {
                    progressBar.style.width = '100%';
                    progressBar.className = 'bg-rose-600 h-full rounded-full';
                    badgeStatus.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full font-medium bg-rose-50 text-rose-700 border border-rose-200 capitalize';

                    iconLoading.classList.add('hidden');
                    iconFailed.classList.remove('hidden');

                    statusTitle.textContent = typeof window.erpTranslateText === 'function' ? window.erpTranslateText('Proses Ekspor Gagal') : 'Proses Ekspor Gagal';
                    statusDesc.textContent = typeof window.erpTranslateText === 'function' ? window.erpTranslateText(data.error || 'Terjadi kendala saat menyusun berkas PDF.') : (data.error || 'Terjadi kendala saat menyusun berkas PDF.');
                    return;
                }

                // Continue polling every 1.5 seconds while still queued or processing
                setTimeout(pollStatus, 1500);
            } catch (err) {
                // Retry after a slightly longer 2.5-second backoff on transient network errors
                console.error('Polling error:', err);
                setTimeout(pollStatus, 2500);
            }
        }

        // Start initial status polling 1 second after the DOM finishes loading
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(pollStatus, 1000);
        });
    </script>

    {{-- Shared client-side localization helper --}}
    @include('partials.i18n_script')
</body>
</html>
