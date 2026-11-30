{{--
    Rate Limit Warning Modal Partial
    Purpose: Displays a countdown warning modal when a user hits login, registration, or action rate limits.
    Key Variables / Session Keys:
      - session('rate_limited'): Boolean flag indicating an active rate limit.
      - session('error'): Error message explaining the rate limit reason.
      - session('retry_after', 60): Remaining cooldown duration in seconds.
    Main User Actions:
      - View the remaining cooldown timer and progress bar.
      - Dismiss the modal via the confirmation button while form submission stays disabled until cooldown ends.
--}}
@if(session('rate_limited') || (session('error') && (str_contains(session('error'), 'Terlalu banyak percobaan') || str_contains(session('error'), 'Batas pendaftaran tercapai'))))
{{-- Modal Overlay & Dialog Container --}}
<div id="rateLimitModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm transition-opacity duration-200">
    <div class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl text-center transform transition-all">
        
        {{-- Warning Icon Badge --}}
        <div class="mx-auto w-16 h-16 rounded-2xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 flex items-center justify-center mb-5 text-blue-600 dark:text-blue-400">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        </div>

        {{-- Status Tag, Heading & Explanation Message --}}
        <span class="inline-block px-3 py-1 mb-2 text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800 rounded-full">
            Batas Percobaan Tercapai
        </span>
        <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-2">
            Mohon Tunggu Sebentar
        </h3>
        <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed mb-6">
            {{ session('error') ?? 'Sistem mendeteksi batas akses tercapai. Demi keamanan, silakan tunggu sebelum mencoba kembali.' }}
        </p>

        {{-- Cooldown Countdown Timer & Progress Bar --}}
        <div class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-4 mb-6">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">
                Dapat Mencoba Kembali Dalam
            </div>
            <div id="modalCountdown" class="font-mono text-2xl sm:text-3xl font-bold text-blue-600 dark:text-blue-400">
                Memuat...
            </div>
            <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-2 mt-3 overflow-hidden">
                <div id="modalProgressBar" class="bg-blue-600 dark:bg-blue-500 h-full rounded-full transition-all duration-1000 ease-linear w-full"></div>
            </div>
        </div>

        {{-- Dismiss Modal Button --}}
        <button type="button" id="btnDismissModal" onclick="closeRateLimitModal()" class="w-full py-3 px-5 text-sm font-semibold text-white rounded-xl transition-all shadow-sm hover:-translate-y-0.5 active:translate-y-0" :class="accentClasses[accentColor].solidBtn">
            Saya Mengerti
        </button>
    </div>
</div>

{{-- Cooldown Countdown & Submit Lock Script --}}
<script>
    // Fade out and remove the rate limit modal from the DOM when dismissed
    function closeRateLimitModal() {
        const modal = document.getElementById('rateLimitModal');
        if (modal) {
            modal.style.opacity = '0';
            modal.style.pointerEvents = 'none';
            setTimeout(() => modal.remove(), 200);
        }
    }

    // Immediately initialize the countdown timer and disable form submission until cooldown expires
    (function() {
        let seconds = {{ session('retry_after', 60) }};
        const total = seconds;
        const countdownEl = document.getElementById('modalCountdown');
        const progressEl = document.getElementById('modalProgressBar');
        const submitBtn = document.querySelector('button[type="submit"]');

        // Format remaining seconds into a human-readable hours/minutes/seconds string
        function formatRemaining(sec) {
            if (sec <= 0) return 'Siap!';
            const h = Math.floor(sec / 3600);
            const m = Math.floor((sec % 3600) / 60);
            const s = sec % 60;
            if (h > 0) {
                return `${h}j ${m}m ${s}s`;
            }
            if (m > 0) {
                return `${m}m ${s}s`;
            }
            return `${s}s`;
        }

        // Disable the page's submit button while the cooldown timer is active
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }

        // Render initial countdown text immediately before the first interval tick
        if (countdownEl) {
            countdownEl.textContent = formatRemaining(seconds);
        }

        // Update countdown text and progress bar width every second; re-enable submit when finished
        const interval = setInterval(() => {
            seconds--;
            if (seconds <= 0) {
                clearInterval(interval);
                if (countdownEl) countdownEl.textContent = 'Siap!';
                if (progressEl) progressEl.style.width = '0%';
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            } else {
                if (countdownEl) countdownEl.textContent = formatRemaining(seconds);
                if (progressEl) progressEl.style.width = ((seconds / total) * 100) + '%';
            }
        }, 1000);
    })();
</script>
@endif
