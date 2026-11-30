{{--
    Global Background Export Queue & Bottom-Right Toast Notification Partial
    Purpose: Intercepts PDF, CSV, and SQL export links/forms, submits them via fetch, polls queued export status, and renders floating download/progress cards.
    Key variables:
      - localStorage['erp_active_pdf_exports']: Persisted active/recent export tasks (capped at 2).
      - localStorage['simaset_accent']: Selected accent color theme for styling toast cards.
      - meta[name="csrf-token"]: CSRF token attached to POST export requests.
    Main user actions:
      - Click any export link or submit an export form to queue it; download completed files or dismiss toast cards.
--}}
{{-- Bottom-Right Floating Export Queue Toast Stack --}}
<div id="export-toast-container"
    class="fixed bottom-5 right-5 z-[9999] flex flex-col gap-3 pointer-events-none max-w-sm w-full px-4 sm:px-0"
    aria-live="polite">
</div>

{{-- Export Queue Manager, Link/Form Interceptor & Polling Engine --}}
<script>
    (function () {
        const STORAGE_KEY = 'erp_active_pdf_exports';
        const container = document.getElementById('export-toast-container');
        if (!container) return;

        // Accent theme presets matching the primary ERP palette in layouts/app.blade.php
        const ACCENT_STYLES = {
            blue: {
                badgeBg: 'bg-blue-50 dark:bg-blue-950/60',
                badgeText: 'text-blue-700 dark:text-blue-300',
                badgeBorder: 'border-blue-200 dark:border-blue-800/70',
                iconBg: 'bg-blue-100 dark:bg-blue-950/70',
                iconBorder: 'border-blue-200 dark:border-blue-800',
                iconText: 'text-blue-600 dark:text-blue-400',
                btnGradient: 'bg-gradient-to-r from-blue-600 to-cyan-600 hover:from-blue-500 hover:to-cyan-500 shadow-blue-500/25 text-white',
                barGradient: 'from-blue-600 to-cyan-500',
                cardBorder: 'border-blue-200/90 dark:border-blue-800/80',
                cardGlow: 'shadow-blue-500/10'
            },
            indigo: {
                badgeBg: 'bg-indigo-50 dark:bg-indigo-950/60',
                badgeText: 'text-indigo-700 dark:text-indigo-300',
                badgeBorder: 'border-indigo-200 dark:border-indigo-800/70',
                iconBg: 'bg-indigo-100 dark:bg-indigo-950/70',
                iconBorder: 'border-indigo-200 dark:border-indigo-800',
                iconText: 'text-indigo-600 dark:text-indigo-400',
                btnGradient: 'bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 shadow-indigo-500/25 text-white',
                barGradient: 'from-indigo-600 to-purple-500',
                cardBorder: 'border-indigo-200/90 dark:border-indigo-800/80',
                cardGlow: 'shadow-indigo-500/10'
            },
            emerald: {
                badgeBg: 'bg-emerald-50 dark:bg-emerald-950/60',
                badgeText: 'text-emerald-700 dark:text-emerald-300',
                badgeBorder: 'border-emerald-200 dark:border-emerald-800/70',
                iconBg: 'bg-emerald-100 dark:bg-emerald-950/70',
                iconBorder: 'border-emerald-200 dark:border-emerald-800',
                iconText: 'text-emerald-600 dark:text-emerald-400',
                btnGradient: 'bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 shadow-emerald-500/25 text-white',
                barGradient: 'from-emerald-600 to-teal-500',
                cardBorder: 'border-emerald-200/90 dark:border-emerald-800/80',
                cardGlow: 'shadow-emerald-500/10'
            },
            amber: {
                badgeBg: 'bg-amber-50 dark:bg-amber-950/60',
                badgeText: 'text-amber-700 dark:text-amber-300',
                badgeBorder: 'border-amber-200 dark:border-amber-800/70',
                iconBg: 'bg-amber-100 dark:bg-amber-950/70',
                iconBorder: 'border-amber-200 dark:border-amber-800',
                iconText: 'text-amber-600 dark:text-amber-400',
                btnGradient: 'bg-gradient-to-r from-amber-600 to-orange-500 hover:from-amber-500 hover:to-orange-400 shadow-amber-500/25 text-white',
                barGradient: 'from-amber-600 to-orange-500',
                cardBorder: 'border-amber-200/90 dark:border-amber-800/80',
                cardGlow: 'shadow-amber-500/10'
            },
            rose: {
                badgeBg: 'bg-rose-50 dark:bg-rose-950/60',
                badgeText: 'text-rose-700 dark:text-rose-300',
                badgeBorder: 'border-rose-200 dark:border-rose-800/70',
                iconBg: 'bg-rose-100 dark:bg-rose-950/70',
                iconBorder: 'border-rose-200 dark:border-rose-800',
                iconText: 'text-rose-600 dark:text-rose-400',
                btnGradient: 'bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-500 hover:to-pink-500 shadow-rose-500/25 text-white',
                barGradient: 'from-rose-600 to-pink-500',
                cardBorder: 'border-rose-200/90 dark:border-rose-800/80',
                cardGlow: 'shadow-rose-500/10'
            },
            mono: {
                badgeBg: 'bg-slate-100 dark:bg-slate-800',
                badgeText: 'text-slate-800 dark:text-slate-200',
                badgeBorder: 'border-slate-300 dark:border-slate-700',
                iconBg: 'bg-slate-100 dark:bg-slate-800',
                iconBorder: 'border-slate-300 dark:border-slate-700',
                iconText: 'text-slate-900 dark:text-slate-100',
                btnGradient: 'bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 hover:bg-slate-800 shadow-slate-500/20',
                barGradient: 'from-slate-700 to-slate-900 dark:from-slate-300 dark:to-white',
                cardBorder: 'border-slate-300/80 dark:border-slate-700/80',
                cardGlow: 'shadow-slate-500/10'
            }
        };

        // Read the active accent theme from localStorage, defaulting to blue
        function getCurrentAccent() {
            try {
                const stored = localStorage.getItem('simaset_accent');
                if (stored && ACCENT_STYLES[stored]) return ACCENT_STYLES[stored];
            } catch (e) {}
            return ACCENT_STYLES.blue;
        }

        // Play a two-tone completion chime using the Web Audio API
        function playChime() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;

                const osc1 = ctx.createOscillator();
                const gain1 = ctx.createGain();
                osc1.type = 'sine';
                osc1.frequency.setValueAtTime(587.33, now); // D5
                gain1.gain.setValueAtTime(0, now);
                gain1.gain.linearRampToValueAtTime(0.18, now + 0.04);
                gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.4);
                osc1.connect(gain1);
                gain1.connect(ctx.destination);
                osc1.start(now);
                osc1.stop(now + 0.4);

                const osc2 = ctx.createOscillator();
                const gain2 = ctx.createGain();
                osc2.type = 'triangle';
                osc2.frequency.setValueAtTime(880.00, now + 0.12); // A5
                gain2.gain.setValueAtTime(0, now + 0.12);
                gain2.gain.linearRampToValueAtTime(0.22, now + 0.16);
                gain2.gain.exponentialRampToValueAtTime(0.001, now + 0.65);
                osc2.connect(gain2);
                gain2.connect(ctx.destination);
                osc2.start(now + 0.12);
                osc2.stop(now + 0.65);
            } catch (err) {}
        }

        // Load active tasks from localStorage while pruning stale or expired entries
        function getTasks() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                if (!raw) return [];
                const tasks = JSON.parse(raw);
                if (!Array.isArray(tasks)) return [];

                const now = Date.now();
                // Discard stalled temp tasks, recently completed/failed items, or tasks older than 2 minutes
                const valid = tasks.filter(t => {
                    if (!t || !t.uuid) return false;
                    if (t.uuid.startsWith('temp-') && (now - (t.createdAt || 0)) > 20000) return false;
                    if (t.status === 'completed' && (now - (t.completedAt || t.createdAt || 0)) > 8000) return false;
                    if (t.status === 'failed' && (now - (t.createdAt || 0)) > 15000) return false;
                    if (now - (t.createdAt || 0) > 120000) return false;
                    return true;
                });
                return valid.slice(-2); // Keep at most 2 concurrent tasks to prevent UI clutter
            } catch (e) {
                return [];
            }
        }

        // Persist the export task list to localStorage (capped at the 2 most recent tasks)
        function saveTasks(tasks) {
            try {
                // Limit stored tasks to a maximum of 2
                const trimmed = (tasks || []).slice(-2);
                localStorage.setItem(STORAGE_KEY, JSON.stringify(trimmed));
            } catch (e) {}
        }

        // Insert or merge a task record in storage and immediately re-render its toast card
        function updateOrAddTask(task) {
            let tasks = getTasks();
            const index = tasks.findIndex(t => t.uuid === task.uuid);
            if (index >= 0) {
                tasks[index] = Object.assign({}, tasks[index], task);
            } else {
                tasks.push(task);
            }
            saveTasks(tasks);
            renderToast(task);
        }

        // Stop polling, remove the task from storage, and animate-out its toast element
        function removeTask(uuid) {
            if (activePollers[uuid]) {
                clearInterval(activePollers[uuid]);
                delete activePollers[uuid];
            }
            let tasks = getTasks();
            tasks = tasks.filter(t => t.uuid !== uuid);
            saveTasks(tasks);

            const el = document.getElementById('export-toast-' + uuid);
            if (el) {
                el.classList.add('opacity-0', 'translate-y-4', 'scale-95');
                setTimeout(() => el.remove(), 250);
            }
        }

        // Cancel all active pollers and clear every export toast from DOM and localStorage
        function clearAllTasks() {
            Object.keys(activePollers).forEach(id => {
                clearInterval(activePollers[id]);
                delete activePollers[id];
            });
            localStorage.removeItem(STORAGE_KEY);
            if (container) container.innerHTML = '';
        }

        // Trigger a direct browser file download for a completed export task
        function downloadTask(uuid) {
            const tasks = getTasks();
            const task = tasks.find(t => t.uuid === uuid);
            if (!task || !task.download_url) return;

            const isCsv = (task.file_name && task.file_name.toLowerCase().endsWith('.csv')) || (task.title && task.title.toLowerCase().includes('csv'));
            const isSql = (task.file_name && task.file_name.toLowerCase().endsWith('.sql')) || (task.title && task.title.toLowerCase().includes('sql'));
            let fallbackName = 'dokumen-export.pdf';
            if (isCsv) fallbackName = 'dataset_export.csv';
            else if (isSql) fallbackName = 'database_export.sql';

            const a = document.createElement('a');
            a.href = task.download_url;
            a.setAttribute('download', task.file_name || fallbackName);
            a.setAttribute('data-no-queue', 'true');
            a.className = 'no-queue pointer-events-auto';
            document.body.appendChild(a);
            a.click();
            setTimeout(() => a.remove(), 100);

            // Auto-dismiss the toast shortly after initiating the download
            setTimeout(() => removeTask(uuid), 1500);
        }

        // Translate UI labels via global client-side i18n helper when available
        function _t(str) {
            return (typeof window.erpTranslateText === 'function' ? window.erpTranslateText(str) : str);
        }

        // Create or update the toast DOM card based on task status (completed, failed, or pending)
        function renderToast(task) {
            if (!task || task.dismissed) return;
            const accent = getCurrentAccent();

            let el = document.getElementById('export-toast-' + task.uuid);
            if (!el) {
                el = document.createElement('div');
                el.id = 'export-toast-' + task.uuid;
                container.appendChild(el);
            }

            const isCompleted = task.status === 'completed';
            const isFailed = task.status === 'failed';

            if (isCompleted) {
                const isCsv = (task.file_name && task.file_name.toLowerCase().endsWith('.csv')) || (task.title && task.title.toLowerCase().includes('csv'));
                const isSql = (task.file_name && task.file_name.toLowerCase().endsWith('.sql')) || (task.title && task.title.toLowerCase().includes('sql'));
                let btnLabel = 'Unduh PDF';
                let badgeLabel = 'Siap Diunduh';
                let defaultTitle = 'Berkas Rekapitulasi PDF';
                if (isCsv) {
                    btnLabel = 'Unduh Berkas CSV';
                    badgeLabel = 'CSV Siap Diunduh';
                    defaultTitle = 'Dataset Ekspor CSV';
                } else if (isSql) {
                    btnLabel = 'Unduh Database SQL';
                    badgeLabel = 'SQL Siap Diunduh';
                    defaultTitle = 'Database Ekspor SQL';
                }

                el.className = `pointer-events-auto bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border ${accent.cardBorder} rounded-2xl p-4 shadow-2xl ${accent.cardGlow} transition-all duration-300 flex flex-col gap-2.5`;
                el.innerHTML = `
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl ${accent.iconBg} border ${accent.iconBorder} ${accent.iconText} flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                            </div>
                            <div>
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase ${accent.badgeBg} ${accent.badgeText} border ${accent.badgeBorder}">
                                    ${_t(badgeLabel)}
                                </span>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 leading-snug line-clamp-1">
                                    ${_t(task.title || defaultTitle)}
                                </h4>
                            </div>
                        </div>
                        <button onclick="window.ERPExportQueue.dismiss('${task.uuid}')" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-lg transition-colors" title="${_t('Tutup Notifikasi')}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        ${_t('Dokumen telah selesai diproses dan siap disimpan ke perangkat Anda.')}
                    </p>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="button" onclick="window.ERPExportQueue.download('${task.uuid}')" class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl ${accent.btnGradient} font-bold text-xs shadow-md active:scale-95 transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                            ${_t(btnLabel)}
                        </button>
                        <button type="button" onclick="window.ERPExportQueue.dismiss('${task.uuid}')" class="px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                            ${_t('Tutup')}
                        </button>
                    </div>
                `;

                // Auto-dismiss completed notifications after 5 seconds to keep the stack clean
                setTimeout(() => {
                    removeTask(task.uuid);
                }, 5000);

            } else if (isFailed) {
                el.className = 'pointer-events-auto bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-rose-300/80 dark:border-rose-700/80 rounded-2xl p-4 shadow-2xl transition-all duration-300 flex flex-col gap-2.5';
                el.innerHTML = `
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-rose-100 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </div>
                            <div>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60">
                                    ${_t('Gagal Diproses')}
                                </span>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 leading-snug line-clamp-1">
                                    ${_t(task.title || 'Ekspor Dokumen Gagal')}
                                </h4>
                            </div>
                        </div>
                        <button onclick="window.ERPExportQueue.dismiss('${task.uuid}')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    <p class="text-xs text-rose-600 dark:text-rose-400">
                        ${_t(task.error || 'Terjadi kesalahan saat memproses dokumen.')}
                    </p>
                `;

                // Auto-dismiss error notifications after 8 seconds
                setTimeout(() => {
                    removeTask(task.uuid);
                }, 8000);

            } else {
                // Processing / Pending state with animated spinner and progress bar
                el.className = `pointer-events-auto bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border ${accent.cardBorder} rounded-2xl p-4 shadow-2xl ${accent.cardGlow} transition-all duration-300 flex flex-col gap-2.5`;
                el.innerHTML = `
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl ${accent.iconBg} border ${accent.iconBorder} ${accent.iconText} flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                            </div>
                            <div>
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide uppercase ${accent.badgeBg} ${accent.badgeText} border ${accent.badgeBorder}">
                                    ${_t('Memproses di Antrean')}
                                </span>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-0.5 leading-snug line-clamp-1">
                                    ${_t(task.title || 'Menyiapkan Berkas...')}
                                </h4>
                            </div>
                        </div>
                        <button onclick="window.ERPExportQueue.dismiss('${task.uuid}')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        ${_t('Dokumen sedang disusun di latar belakang antrean.')}
                    </p>

                    <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-gradient-to-r ${accent.barGradient} h-full rounded-full animate-pulse w-3/4"></div>
                    </div>
                `;
            }
        }

        // Map of active setInterval polling handles keyed by task UUID
        const activePollers = {};

        // Poll the backend status URL every 2 seconds until the queued export completes or fails
        function startPolling(task) {
            if (!task.status_url || activePollers[task.uuid]) return;

            let pollCount = 0;
            activePollers[task.uuid] = setInterval(async () => {
                pollCount++;
                if (pollCount > 60) { // Stop polling after 2 minutes (60 x 2s)
                    clearInterval(activePollers[task.uuid]);
                    delete activePollers[task.uuid];
                    removeTask(task.uuid);
                    return;
                }

                try {
                    const res = await fetch(task.status_url, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) {
                        if (res.status === 404) {
                            clearInterval(activePollers[task.uuid]);
                            delete activePollers[task.uuid];
                            removeTask(task.uuid);
                        }
                        return;
                    }
                    const data = await res.json();
                    
                    if (data.status === 'completed') {
                        clearInterval(activePollers[task.uuid]);
                        delete activePollers[task.uuid];
                        updateOrAddTask({
                            uuid: task.uuid,
                            status: 'completed',
                            completedAt: Date.now(),
                            download_url: data.download_url,
                            file_name: data.file_name,
                            title: data.title || task.title
                        });
                        playChime();
                    } else if (data.status === 'failed') {
                        clearInterval(activePollers[task.uuid]);
                        delete activePollers[task.uuid];
                        updateOrAddTask({
                            uuid: task.uuid,
                            status: 'failed',
                            error: data.error || _t('Pembuatan berkas gagal di antrean')
                        });
                    }
                } catch (e) {
                    console.error('Polling export error:', e);
                }
            }, 2000);
        }

        // Submit an export request via fetch, handling either immediate binary downloads or async queued JSON jobs
        async function queueExport(url, optTitle, method = 'GET', bodyData = null) {
            const tempUuid = 'temp-' + Date.now();
            updateOrAddTask({
                uuid: tempUuid,
                title: optTitle || _t('Menyiapkan Berkas Data...'),
                status: 'pending',
                createdAt: Date.now()
            });

            try {
                const fetchOptions = {
                    method: method.toUpperCase(),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                };

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (csrfToken) {
                    fetchOptions.headers['X-CSRF-TOKEN'] = csrfToken;
                }

                if (bodyData && fetchOptions.method !== 'GET') {
                    if (bodyData instanceof FormData) {
                        fetchOptions.body = bodyData;
                    } else if (typeof bodyData === 'object') {
                        fetchOptions.headers['Content-Type'] = 'application/json';
                        fetchOptions.body = JSON.stringify(bodyData);
                    } else {
                        fetchOptions.body = bodyData;
                    }
                }

                const res = await fetch(url, fetchOptions);

                if (!res.ok) {
                    removeTask(tempUuid);
                    return;
                }

                const contentType = res.headers.get('content-type') || '';
                const disposition = res.headers.get('content-disposition') || '';

                const isAttachment = disposition.includes('attachment');
                const isBinaryFile = contentType.includes('application/pdf') ||
                                     contentType.includes('octet-stream') ||
                                     contentType.includes('text/csv') ||
                                     contentType.includes('application/zip') ||
                                     contentType.includes('application/x-zip') ||
                                     contentType.includes('application/vnd') ||
                                     contentType.includes('text/x-sql') ||
                                     contentType.includes('application/sql');

                // Handle synchronous binary responses by streaming them into an object URL download
                if (isAttachment || isBinaryFile) {
                    const blob = await res.blob();
                    const blobUrl = window.URL.createObjectURL(blob);

                    let filename = (optTitle && optTitle.toLowerCase().includes('csv')) ? 'dataset_export.csv' : 'dokumen.pdf';
                    if (disposition && disposition.indexOf('filename=') !== -1) {
                        const filenameRegex = /filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/;
                        const matches = filenameRegex.exec(disposition);
                        if (matches != null && matches[1]) {
                            filename = matches[1].replace(/['"]/g, '');
                        }
                    }

                    const a = document.createElement('a');
                    a.href = blobUrl;
                    a.download = filename;
                    a.setAttribute('data-no-queue', 'true');
                    a.className = 'no-queue pointer-events-auto';
                    document.body.appendChild(a);
                    a.click();
                    setTimeout(() => {
                        a.remove();
                        window.URL.revokeObjectURL(blobUrl);
                    }, 500);

                    updateOrAddTask({
                        uuid: tempUuid,
                        title: optTitle || filename,
                        status: 'completed',
                        file_name: filename,
                        completedAt: Date.now(),
                        download_url: null,
                        errorMessage: null
                    });
                    playChime();
                    setTimeout(() => removeTask(tempUuid), 5000);
                    return;
                }

                // Fallback to standard navigation if the endpoint returned an HTML page
                if (contentType.includes('text/html')) {
                    removeTask(tempUuid);
                    window.location.href = url;
                    return;
                }

                let data = null;
                try {
                    data = await res.json();
                } catch (jsonErr) {
                    removeTask(tempUuid);
                    return;
                }
                removeTask(tempUuid);

                // Register queued backend job and start polling (or download immediately if already finished)
                if (data && data.success && data.task_uuid) {
                    const isCsv = (data.file_name && data.file_name.toLowerCase().endsWith('.csv')) ||
                                  (data.title && data.title.toLowerCase().includes('csv')) ||
                                  (optTitle && optTitle.toLowerCase().includes('csv'));
                    const isSql = (data.file_name && data.file_name.toLowerCase().endsWith('.sql')) ||
                                  (data.title && data.title.toLowerCase().includes('sql')) ||
                                  (optTitle && optTitle.toLowerCase().includes('sql'));
                    let defaultName = 'dokumen.pdf';
                    if (isCsv) defaultName = 'dataset_export.csv';
                    else if (isSql) defaultName = 'database_export.sql';

                    const newTask = {
                        uuid: data.task_uuid,
                        title: data.title || optTitle || _t(isCsv ? 'Berkas Rekapitulasi CSV' : 'Berkas Rekapitulasi PDF'),
                        status: data.status || 'pending',
                        file_name: data.file_name,
                        status_url: data.status_url,
                        download_url: data.download_url,
                        createdAt: Date.now()
                    };
                    updateOrAddTask(newTask);

                    if (newTask.status === 'completed') {
                        newTask.completedAt = Date.now();
                        playChime();
                        if (newTask.download_url) {
                            const dlLink = document.createElement('a');
                            dlLink.href = newTask.download_url;
                            dlLink.setAttribute('download', newTask.file_name || defaultName);
                            dlLink.setAttribute('data-no-queue', 'true');
                            dlLink.className = 'no-queue pointer-events-auto';
                            document.body.appendChild(dlLink);
                            dlLink.click();
                            setTimeout(() => dlLink.remove(), 200);
                        }
                        setTimeout(() => removeTask(newTask.uuid), 5000);
                    } else {
                        startPolling(newTask);
                    }
                }
            } catch (err) {
                removeTask(tempUuid);
                console.error('Export queue trigger error:', err);
            }
        }

        // Intercept all system export anchor links (Universal PDF, Dataset, Asset, Report Card, etc.)
        document.addEventListener('click', function (e) {
            const link = e.target.closest('a');
            if (!link) return;

            // Skip links explicitly opted out or internal final download triggers
            if (link.hasAttribute('data-no-queue') || link.classList.contains('no-queue')) {
                return;
            }

            const href = link.getAttribute('href');
            if (!href || href === '#' || href.startsWith('javascript:')) return;

            // Ignore completed-file download endpoints to prevent re-queuing loops
            if (href.includes('/export/download') || href.includes('/download/latest')) {
                return;
            }

            // Detect export URLs via attribute or known route patterns
            const isQueueAttr = link.getAttribute('data-queue-export') === 'true';
            const isUniversalExport = href.includes('/export/pdf/universal');
            const isAsetExport = href.includes('aset-export-pdf');
            const isEnterpriseExport = href.includes('enterprise-export');
            const isReportCardPdf = href.includes('/grades/report-card') && href.includes('download=1');
            const isViolationPdf = (href.includes('/violations/') && href.endsWith('/pdf')) || href.includes('bk.violations.pdf');
            const isAssetPdf = (href.includes('/aset/') && href.endsWith('/pdf'));
            const isGeneralExport = href.includes('/export/') && !href.includes('/export/download') && !href.includes('/export/status');

            if (isQueueAttr || isUniversalExport || isAsetExport || isEnterpriseExport || isReportCardPdf || isViolationPdf || isAssetPdf || isGeneralExport) {
                e.preventDefault();

                let title = link.getAttribute('data-export-title');
                if (!title) {
                    const text = (link.textContent || '').trim().replace(/\s+/g, ' ');
                    title = text.length > 3 ? text : _t('Berkas Rekapitulasi Data');
                }

                // If button text is generic, derive a descriptive title from the `model` query parameter
                const lowerTitle = title.toLowerCase();
                if (lowerTitle === 'cetak pdf' || lowerTitle === 'download' || lowerTitle === 'cetak laporan pdf' || lowerTitle.includes('download pdf')) {
                    try {
                        const parsed = new URL(href, window.location.origin);
                        const model = parsed.searchParams.get('model');
                        if (model) {
                            title = _t('Rekapitulasi ' + model.replace(/([A-Z])/g, ' $1').trim() + ' (PDF)');
                        }
                    } catch(err) {}
                }

                queueExport(href, title);
            }
        }, false);

        // Intercept all system export form submissions (including /admin/datasets/export)
        document.addEventListener('submit', function (e) {
            const form = e.target.closest('form');
            if (!form) return;

            if (form.getAttribute('data-no-queue') === 'true' || form.classList.contains('no-queue')) {
                return;
            }

            const action = form.getAttribute('action') || window.location.href;
            const submitBtn = e.submitter || form.querySelector('button[type="submit"], input[type="submit"]');

            const isQueueAttr = form.getAttribute('data-queue-export') === 'true' ||
                                (submitBtn && submitBtn.getAttribute('data-queue-export') === 'true');
            const isExportAction = action.includes('/admin/datasets/export') ||
                                   action.includes('/datasets/export') ||
                                   (action.includes('/export') && !action.includes('/export/download') && !action.includes('/export/status'));

            if (!isQueueAttr && !isExportAction) return;

            e.preventDefault();

            let title = form.getAttribute('data-export-title');
            if (!title && submitBtn) {
                title = submitBtn.getAttribute('data-export-title') || submitBtn.textContent?.trim() || submitBtn.value?.trim();
            }
            if (!title) {
                const datasetInput = form.querySelector('input[name="dataset"]');
                title = datasetInput && datasetInput.value ? _t(`Dataset ${datasetInput.value.toUpperCase()} (CSV)`) : _t('Memproses Ekspor Data...');
            }

            const method = (form.getAttribute('method') || 'POST').toUpperCase();
            const formData = new FormData(form);

            queueExport(action, title, method, formData);
        }, false);

        // Re-render visible export toasts when the user changes the dashboard accent color
        function handleAccentChange() {
            const tasks = getTasks();
            tasks.forEach(task => {
                if (!task.dismissed && document.getElementById('export-toast-' + task.uuid)) {
                    renderToast(task);
                }
            });
        }

        window.addEventListener('erp-accent-change', handleAccentChange);
        window.addEventListener('storage', (e) => {
            if (e.key === 'simaset_accent') {
                handleAccentChange();
            }
        });

        // Resume active background exports and prune expired tasks on initial page load
        function initResume() {
            // Clean stale or spammy tasks before rendering
            const tasks = getTasks();
            saveTasks(tasks); // Persist the pruned task list

            tasks.forEach(task => {
                if (!task.dismissed) {
                    renderToast(task);
                    if (task.status === 'pending' || task.status === 'processing') {
                        startPolling(task);
                    }
                }
            });
        }

        // Expose Public Export Queue API for programmatic triggering
        window.ERPExportQueue = {
            queue: queueExport,
            queuePost: function(url, data, title) { return queueExport(url, title, 'POST', data); },
            download: downloadTask,
            dismiss: removeTask,
            clearAll: clearAllTasks,
            refreshAccents: handleAccentChange
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initResume);
        } else {
            initResume();
        }
    })();
</script>
