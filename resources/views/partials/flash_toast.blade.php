{{--
    Global Top-Right CRUD Flash Toast Notification Partial
    Purpose: Displays animated, auto-dismissing toast alerts for Laravel session flashes, validation errors, and SPA navigation flash hooks.
    Key variables:
      - session('success'), session('error'), session('warning'), session('info'), session('status'): Server flash messages.
      - $errors: Laravel ViewErrorBag (displays the first validation error if present).
    Main user actions:
      - Hover over a toast to pause its auto-dismiss countdown, or click the close button to dismiss it immediately.
--}}
{{-- Toast Stack Container (top-right corner, screen-reader polite live region) --}}
<div id="piy-toast-container"
    class="fixed top-5 right-5 z-[9999999] flex flex-col gap-3 pointer-events-none max-w-sm sm:max-w-md w-full px-4 sm:px-0"
    aria-live="polite">
</div>

{{-- Toast Entrance/Exit Spring Animations & Countdown Progress Bar Styles --}}
<style>
    @keyframes toastSpringIn {
        0% {
            opacity: 0;
            transform: translate3d(24px, -14px, 0) scale(0.92);
        }
        60% {
            opacity: 1;
            transform: translate3d(-3px, 2px, 0) scale(1.02);
        }
        100% {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }
    }

    @keyframes toastSpringOut {
        0% {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }
        100% {
            opacity: 0;
            transform: translate3d(36px, -8px, 0) scale(0.9);
        }
    }

    @keyframes toastIconPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.12); }
    }

    @keyframes toastProgressCountdown {
        0% { width: 100%; }
        100% { width: 0%; }
    }

    .piy-toast-item {
        animation: toastSpringIn 0.38s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        will-change: transform, opacity;
    }

    .piy-toast-item.is-dismissing {
        animation: toastSpringOut 0.28s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }

    .piy-toast-progress {
        animation: toastProgressCountdown 4.5s linear forwards;
    }

    .piy-toast-item:hover .piy-toast-progress {
        animation-play-state: paused !important;
    }
</style>

{{-- Global Toast Engine Script (Audio Feedback, Deduplication & SPA Flash Detection) --}}
<script>
    (function () {
        const container = document.getElementById('piy-toast-container');
        if (!container) return;

        // Lightweight sound synthesizer using the Web Audio API (zero external audio files needed)
        const ToastAudio = {
            play(type) {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const now = ctx.currentTime;

                    if (type === 'success') {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(587.33, now); // D5
                        osc.frequency.exponentialRampToValueAtTime(880.00, now + 0.12); // A5
                        gain.gain.setValueAtTime(0.15, now);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.45);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now);
                        osc.stop(now + 0.45);
                    } else if (type === 'error') {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'triangle';
                        osc.frequency.setValueAtTime(320, now);
                        osc.frequency.exponentialRampToValueAtTime(200, now + 0.18);
                        gain.gain.setValueAtTime(0.2, now);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now);
                        osc.stop(now + 0.35);
                    } else if (type === 'warning') {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(440, now);
                        gain.gain.setValueAtTime(0.15, now);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.3);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now);
                        osc.stop(now + 0.3);
                    } else {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(659.25, now);
                        gain.gain.setValueAtTime(0.12, now);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.25);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now);
                        osc.stop(now + 0.25);
                    }
                } catch (e) {}
            }
        };

        // Visual theme presets (colors, badges, icons) keyed by notification severity
        const TOAST_THEMES = {
            success: {
                title: 'Berhasil',
                badgeText: 'Operasi Berhasil',
                border: 'border-emerald-200 dark:border-emerald-800/80',
                glow: 'shadow-emerald-500/10 hover:shadow-emerald-500/20',
                badgeBg: 'bg-emerald-50 dark:bg-emerald-950/70',
                badgeBorder: 'border-emerald-200 dark:border-emerald-800',
                badgeTextColor: 'text-emerald-700 dark:text-emerald-300',
                iconBg: 'bg-emerald-500 dark:bg-emerald-600',
                iconText: 'text-white',
                progressGradient: 'from-emerald-500 via-teal-500 to-emerald-400',
                iconSvg: `<svg class="w-4 h-4 animate-[toastIconPulse_2s_infinite]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>`
            },
            error: {
                title: 'Gagal',
                badgeText: 'Terjadi Kesalahan',
                border: 'border-rose-200 dark:border-rose-800/80',
                glow: 'shadow-rose-500/10 hover:shadow-rose-500/20',
                badgeBg: 'bg-rose-50 dark:bg-rose-950/70',
                badgeBorder: 'border-rose-200 dark:border-rose-800',
                badgeTextColor: 'text-rose-700 dark:text-rose-300',
                iconBg: 'bg-rose-500 dark:bg-rose-600',
                iconText: 'text-white',
                progressGradient: 'from-rose-500 via-pink-500 to-rose-400',
                iconSvg: `<svg class="w-4 h-4 animate-[toastIconPulse_1.5s_infinite]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>`
            },
            warning: {
                title: 'Peringatan',
                badgeText: 'Perlu Perhatian',
                border: 'border-amber-200 dark:border-amber-800/80',
                glow: 'shadow-amber-500/10 hover:shadow-amber-500/20',
                badgeBg: 'bg-amber-50 dark:bg-amber-950/70',
                badgeBorder: 'border-amber-200 dark:border-amber-800',
                badgeTextColor: 'text-amber-700 dark:text-amber-300',
                iconBg: 'bg-amber-500 dark:bg-amber-600',
                iconText: 'text-white',
                progressGradient: 'from-amber-500 via-orange-500 to-amber-400',
                iconSvg: `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>`
            },
            info: {
                title: 'Informasi',
                badgeText: 'Pemberitahuan',
                border: 'border-blue-200 dark:border-blue-800/80',
                glow: 'shadow-blue-500/10 hover:shadow-blue-500/20',
                badgeBg: 'bg-blue-50 dark:bg-blue-950/70',
                badgeBorder: 'border-blue-200 dark:border-blue-800',
                badgeTextColor: 'text-blue-700 dark:text-blue-300',
                iconBg: 'bg-blue-500 dark:bg-blue-600',
                iconText: 'text-white',
                progressGradient: 'from-blue-500 via-cyan-500 to-blue-400',
                iconSvg: `<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>`
            }
        };

        // Recent toast cache used to prevent duplicate spam within a short window
        const recentToasts = new Map();

        // Create, animate, and schedule auto-dismissal for a single toast notification
        function spawnToast(message, type = 'success', customTitle = null, duration = 4500) {
            // Translate message and optional custom title if the i18n helper is loaded
            const _t = (str) => (typeof window.erpTranslateText === 'function' ? window.erpTranslateText(str) : str);
            message = _t(message);
            customTitle = customTitle ? _t(customTitle) : null;
            if (!message || typeof message !== 'string') return;
            const cleanMsg = message.trim();
            if (!cleanMsg) return;

            // Anti-spam deduplication: block identical type+message pairs within 4 seconds
            const dedupeKey = `${type}::${cleanMsg}`;
            const now = Date.now();
            if (recentToasts.has(dedupeKey) && (now - recentToasts.get(dedupeKey) < 4000)) {
                return;
            }
            recentToasts.set(dedupeKey, now);
            if (recentToasts.size > 30) {
                recentToasts.forEach((ts, k) => { if (now - ts > 10000) recentToasts.delete(k); });
            }

            const normType = TOAST_THEMES[type] ? type : 'info';
            const theme = TOAST_THEMES[normType];

            const toast = document.createElement('div');
            toast.className = `piy-toast-item pointer-events-auto relative overflow-hidden backdrop-blur-xl bg-white/95 dark:bg-slate-900/95 border ${theme.border} rounded-2xl p-4 shadow-xl ${theme.glow} flex items-start gap-3 transition-all duration-300 hover:scale-[1.02] cursor-default`;

            const toastId = 'toast-' + Date.now() + '-' + Math.random().toString(36).substring(2, 7);
            toast.id = toastId;

            toast.innerHTML = `
                <div class="w-9 h-9 rounded-xl ${theme.iconBg} ${theme.iconText} flex items-center justify-center shrink-0 shadow-md">
                    ${theme.iconSvg}
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <div class="flex items-center gap-2 mb-0.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-extrabold tracking-wider uppercase border ${theme.badgeBg} ${theme.badgeBorder} ${theme.badgeTextColor}">
                            ${theme.badgeText}
                        </span>
                        <h4 class="text-xs font-bold text-slate-800 dark:text-white truncate">
                            ${customTitle || theme.title}
                        </h4>
                    </div>
                    <p class="text-xs sm:text-[13px] text-slate-600 dark:text-slate-300 font-medium leading-relaxed pr-1">
                        ${message}
                    </p>
                </div>
                <button type="button" class="close-btn text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-all duration-200 p-1 rounded-lg shrink-0 hover:rotate-90 hover:scale-110 active:scale-95 cursor-pointer" title="Tutup Notifikasi">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <!-- Micro-interactive Countdown Progress Bar -->
                <div class="absolute bottom-0 left-0 right-0 h-1 bg-slate-100 dark:bg-slate-800 overflow-hidden">
                    <div class="piy-toast-progress h-full bg-gradient-to-r ${theme.progressGradient}"></div>
                </div>
            `;

            let timer = null;
            let isDismissed = false;
            let startTime = Date.now();
            let remainingTime = duration;

            // Play exit animation and remove the toast node from the DOM
            function dismiss() {
                if (isDismissed) return;
                isDismissed = true;
                if (timer) clearTimeout(timer);
                toast.classList.add('is-dismissing');
                setTimeout(() => {
                    if (toast.parentNode) toast.parentNode.removeChild(toast);
                }, 300);
            }

            // Start or resume the auto-dismiss countdown timer
            function startTimer() {
                startTime = Date.now();
                timer = setTimeout(dismiss, remainingTime);
            }

            // Pause the countdown timer while the user hovers over the toast
            function pauseTimer() {
                if (timer) {
                    clearTimeout(timer);
                    remainingTime -= (Date.now() - startTime);
                    if (remainingTime < 500) remainingTime = 500;
                }
            }

            toast.querySelector('.close-btn').addEventListener('click', dismiss);
            toast.addEventListener('mouseenter', pauseTimer);
            toast.addEventListener('mouseleave', startTimer);

            container.appendChild(toast);
            ToastAudio.play(normType);
            startTimer();
        }

        // Expose global helper functions for inline scripts and AJAX handlers
        window.PiyToast = spawnToast;
        window.showPiyToast = spawnToast;
        window.toastSuccess = (msg, title) => spawnToast(msg, 'success', title);
        window.toastError = (msg, title) => spawnToast(msg, 'error', title);
        window.toastWarning = (msg, title) => spawnToast(msg, 'warning', title);
        window.toastInfo = (msg, title) => spawnToast(msg, 'info', title);

        // Detect browser F5/reload so stale server flashes are not replayed
        function isPageReload() {
            try {
                const nav = performance.getEntriesByType('navigation')[0];
                if (nav && nav.type === 'reload') return true;
                if (window.performance && window.performance.navigation && window.performance.navigation.type === 1) return true;
            } catch (_) {}
            return false;
        }

        let initialFlashesHandled = false;

        // Auto-detect server flash messages on INITIAL page load
        function checkInitialServerFlashes() {
            if (initialFlashesHandled) return;
            initialFlashesHandled = true;

            // Skip old flash hooks if the user manually refreshed/reloaded the page (F5)
            if (isPageReload()) {
                document.querySelectorAll('[data-flash-type]').forEach(el => el.remove());
                return;
            }

            // 1. Read hidden [data-flash-type] DOM hooks and remove them immediately so they cannot fire twice
            document.querySelectorAll('[data-flash-type]').forEach(el => {
                const type = el.getAttribute('data-flash-type');
                const msg = el.getAttribute('data-flash-message') || el.innerText.trim();
                el.remove();
                if (msg) {
                    spawnToast(msg, type);
                }
            });

            // 2. Render inline Laravel session flashes (runs once on initial page load only)
            @if(session('success'))
                spawnToast(@json(session('success')), 'success');
            @endif
            @if(session('error'))
                spawnToast(@json(session('error')), 'error');
            @endif
            @if(session('warning'))
                spawnToast(@json(session('warning')), 'warning');
            @endif
            @if(session('info'))
                spawnToast(@json(session('info')), 'info');
            @endif
            @if(session('status'))
                spawnToast(@json(session('status')), 'info');
            @endif
            @if(isset($errors) && $errors->any())
                spawnToast(@json($errors->first()), 'error');
            @endif
        }

        // Scan newly swapped SPA content containers for fresh [data-flash-type] hooks
        function checkSpaFlashes() {
            document.querySelectorAll('#app-main-content [data-flash-type], main [data-flash-type]').forEach(el => {
                const type = el.getAttribute('data-flash-type');
                const msg = el.getAttribute('data-flash-message') || el.innerText.trim();
                el.remove();
                if (msg) {
                    spawnToast(msg, type);
                }
            });
        }

        // Initialize flash detection once the DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', checkInitialServerFlashes);
        } else {
            checkInitialServerFlashes();
        }

        // Hook into SPA navigation: only inspect new page content, never replay old session flashes
        window.addEventListener('erp-spa-navigated', function() {
            setTimeout(checkSpaFlashes, 100);
        });
    })();
</script>

