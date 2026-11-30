{{--
    Interactive Per-Role Product Tour / Guided Onboarding Overlay
    Purpose: Guides users through key interface areas tailored to their active role with a spotlight highlight and floating card.
    Key variables:
      - $tourUser: Currently authenticated user (or resolved from session 'user_id').
      - $tourRole: Active role name used to select role-specific tour steps.
      - $tourCatalog: Role label, subtitle, and step array from TutorialController::getRoleTourCatalog().
      - $hasTourCol, $dbTourCompleted, $forceStartTour, $shouldAutoStartTour, $tourStorageKey: Completion & auto-start flags.
    Main user actions:
      - Navigate steps via Next/Previous buttons, step dots, or Left/Right arrow keys; skip via Escape/backdrop/button; finish to persist completion.
--}}
@php
    // Resolve the authenticated user (falling back to session user_id if needed)
    $tourUser = auth()->user();
    if (!$tourUser && session('user_id')) {
        $tourUser = \App\Core\Models\User::withoutGlobalScope('school')->find((int) session('user_id'));
    }

    // Determine active role and load its guided tour steps catalog
    $tourRole = session('role') ?? $tourUser?->roles?->first()?->name ?? 'Teacher';
    $tourCatalog = \App\Http\Controllers\TutorialController::getRoleTourCatalog($tourRole);

    // Check database column availability before reading tour_completed_at
    $hasTourCol = \Illuminate\Support\Facades\Schema::hasTable('users')
        && \Illuminate\Support\Facades\Schema::hasColumn('users', 'tour_completed_at');

    $dbTourCompleted = $hasTourCol
        ? (bool) ($tourUser?->tour_completed_at !== null)
        : (bool) session('product_tour_completed', false);

    // Auto-start tour on first visit or when explicitly requested via session flag
    $forceStartTour = (bool) session('force_start_product_tour', false);
    $shouldAutoStartTour = $forceStartTour || (!$dbTourCompleted && !session('product_tour_completed', false));
    $tourStorageKey = 'piyschool_tour_v1_u' . ($tourUser?->id ?? session('user_id', 0)) . '_' . Str::slug($tourRole);
@endphp

{{-- Interactive Tour Modal Container (controlled by Alpine.js component piyProductTour) --}}
<div id="piyschool-product-tour"
     data-tour-role="{{ $tourRole }}"
     data-tour-role-label="{{ $tourCatalog['role_label'] }}"
     data-tour-auto-start="{{ $shouldAutoStartTour ? 'true' : 'false' }}"
     x-data="piyProductTour({
        autoStart: @js($shouldAutoStartTour),
        forceStart: @js($forceStartTour),
        storageKey: @js($tourStorageKey),
        roleName: @js($tourRole),
        roleLabel: @js($tourCatalog['role_label']),
        roleSubtitle: @js($tourCatalog['subtitle']),
        userName: @js($tourUser?->name ?? session('nama', 'Pengguna')),
        completeUrl: @js(route('tutorials.tour.complete')),
        csrfToken: @js(csrf_token()),
        steps: @js($tourCatalog['steps'])
     })"
     x-init="initTour()"
     @erp-start-product-tour.window="startTour(true)"
     @keydown.escape.window="if (active) skipTour()"
     @keydown.right.window="if (active) nextStep()"
     @keydown.left.window="if (active) prevStep()"
     x-show="active"
     x-cloak
     class="fixed inset-0 z-[99990] pointer-events-none"
     aria-live="polite"
     role="dialog"
     aria-modal="true"
     aria-label="Panduan Interaktif PiySchool">

    {{-- Dimmed Backdrop Overlay (clicking skips the tour) --}}
    <div x-show="active"
         x-transition.opacity.duration.250ms
         @click="skipTour()"
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-[2px] pointer-events-auto"></div>

    {{-- Target Element Spotlight Highlight Box with Pulse Beacon --}}
    <div x-show="active && spotlight.visible"
         x-transition.duration.200ms
         class="fixed z-[99991] rounded-2xl pointer-events-none transition-all duration-300 ease-out ring-4 ring-white/90 dark:ring-indigo-400/90 shadow-[0_0_0_9999px_rgba(2,6,23,0.62)]"
         :style="`top:${spotlight.top}px; left:${spotlight.left}px; width:${spotlight.width}px; height:${spotlight.height}px;`">
        <span class="absolute -top-1.5 -right-1.5 flex h-4 w-4">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75" :class="accentClasses[accentColor].bg"></span>
            <span class="relative inline-flex rounded-full h-4 w-4 border-2 border-white" :class="accentClasses[accentColor].bg"></span>
        </span>
    </div>

    {{-- Floating Interactive Tour Card (inherits active accentColor & dark mode) --}}
    <div x-show="active"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         class="fixed z-[99995] pointer-events-auto w-[92vw] max-w-md bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-700 rounded-3xl shadow-2xl overflow-hidden transition-all duration-300"
         :style="cardPositionStyle">

        {{-- Top Step Progress Bar --}}
        <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800">
            <div class="h-full transition-all duration-300"
                 :class="accentClasses[accentColor].bg"
                 :style="`width: ${((currentIndex + 1) / steps.length) * 100}%`"></div>
        </div>

        {{-- Tour Card Header: Role Badge, Step Counter & Close Button --}}
        <div class="px-5 pt-4 pb-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
                     :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].text">
                    <i class="fa-solid text-sm" :class="currentStep.icon || 'fa-compass'"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full"
                              :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].text"
                              x-text="roleLabel"></span>
                    </div>
                    <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 mt-0.5"
                       x-text="currentStep.badge || (`Langkah ${currentIndex + 1} dari ${steps.length}`)"></p>
                </div>
            </div>

            <button type="button"
                    @click="skipTour()"
                    class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                    title="Tutup & Lewati Panduan">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Step Body Content --}}
        <div class="p-5 space-y-3.5">
            <div x-show="currentIndex === 0" class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                Halo <strong class="text-slate-800 dark:text-slate-100" x-text="userName"></strong>! <span x-text="roleSubtitle"></span>
            </div>

            <h3 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white leading-snug"
                x-text="currentStep.title">{{ $tourCatalog['steps'][0]['title'] ?? '' }}</h3>

            <p class="text-xs sm:text-[13px] text-slate-600 dark:text-slate-300 leading-relaxed"
               x-text="currentStep.description">{{ $tourCatalog['steps'][0]['description'] ?? '' }}</p>

            {{-- Role Workflow Tip Callout Box --}}
            <div x-show="currentStep.flow_tip"
                 class="p-3 rounded-2xl border text-[11px] leading-relaxed flex items-start gap-2.5"
                 :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].border">
                <i class="fa-solid fa-lightbulb mt-0.5 shrink-0" :class="accentClasses[accentColor].text"></i>
                <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="currentStep.flow_tip"></span>
            </div>

            {{-- Clickable Step Dot Indicators --}}
            <div class="flex items-center justify-between pt-1">
                <div class="flex items-center gap-1.5">
                    <template x-for="(st, idx) in steps" :key="idx">
                        <button type="button"
                                @click="goToStep(idx)"
                                class="h-2 rounded-full transition-all duration-200"
                                :class="idx === currentIndex ? ('w-6 ' + accentClasses[accentColor].bg) : 'w-2 bg-slate-200 dark:bg-slate-700 hover:bg-slate-300'"
                                :aria-label="'Ke langkah ' + (idx + 1)"></button>
                    </template>
                </div>
                <span class="text-[11px] font-bold text-slate-400" x-text="`${currentIndex + 1} / ${steps.length}`"></span>
            </div>
        </div>

        {{-- Navigation Footer: Skip, Previous, Next, and Finish Buttons --}}
        <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-800/70 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <button type="button"
                        @click="skipTour()"
                        class="text-xs font-bold text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition">
                    Lewati Tur
                </button>
            </div>

            <div class="flex items-center gap-2">
                <button type="button"
                        x-show="currentIndex > 0"
                        @click="prevStep()"
                        class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-100 text-xs font-bold transition">
                    &larr; Sebelumnya
                </button>

                <button type="button"
                        x-show="currentIndex < steps.length - 1"
                        @click="nextStep()"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold shadow-md hover:opacity-95 transition"
                        :class="accentClasses[accentColor].bg">
                    <span>Lanjut &rarr;</span>
                </button>

                <button type="button"
                        x-show="currentIndex === steps.length - 1"
                        @click="finishTour()"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold shadow-md hover:opacity-95 transition"
                        :class="accentClasses[accentColor].bg">
                    <i class="fa-solid fa-check mr-1"></i>
                    <span>Selesai &amp; Mulai</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Alpine.js Product Tour Controller Script --}}
<script>
    // Factory function returning reactive state and methods for the guided tour modal
    window.piyProductTour = function (config) {
        return {
            active: false,
            currentIndex: 0,
            steps: Array.isArray(config.steps) && config.steps.length ? config.steps : [],
            roleName: config.roleName || 'Teacher',
            roleLabel: config.roleLabel || 'Pengguna PiySchool',
            roleSubtitle: config.roleSubtitle || '',
            userName: config.userName || 'Pengguna',
            storageKey: config.storageKey || 'piyschool_tour_done',
            completeUrl: config.completeUrl,
            csrfToken: config.csrfToken,
            spotlight: {
                visible: false,
                top: 0,
                left: 0,
                width: 0,
                height: 0,
            },
            cardPositionStyle: 'top: 50%; left: 50%; transform: translate(-50%, -50%);',

            // Computed getter for the currently active step object
            get currentStep() {
                return this.steps[this.currentIndex] || {};
            },

            // Attach resize listener and auto-launch the tour if forced or not yet completed
            initTour() {
                window.addEventListener('resize', () => {
                    if (this.active) this.updateSpotlight();
                });

                if (config.forceStart) {
                    try { localStorage.removeItem(this.storageKey); } catch (e) {}
                    setTimeout(() => this.startTour(true), 350);
                    return;
                }

                let localDone = false;
                try {
                    localDone = localStorage.getItem(this.storageKey) === '1';
                } catch (e) {}

                if (config.autoStart && !localDone && this.steps.length > 0) {
                    setTimeout(() => this.startTour(false), 450);
                }
            },

            // Open the tour at step 0; resets localStorage completion flag when triggered manually
            startTour(manual = false) {
                if (!this.steps.length) return;
                if (manual) {
                    try { localStorage.removeItem(this.storageKey); } catch (e) {}
                }
                this.currentIndex = 0;
                this.active = true;
                this.$nextTick(() => this.updateSpotlight());
            },

            // Advance to the next step or finish if on the last step
            nextStep() {
                if (this.currentIndex < this.steps.length - 1) {
                    this.currentIndex++;
                    this.$nextTick(() => this.updateSpotlight());
                } else {
                    this.finishTour();
                }
            },

            // Return to the previous step
            prevStep() {
                if (this.currentIndex > 0) {
                    this.currentIndex--;
                    this.$nextTick(() => this.updateSpotlight());
                }
            },

            // Jump directly to a specific step index from the dot indicator
            goToStep(idx) {
                if (idx >= 0 && idx < this.steps.length) {
                    this.currentIndex = idx;
                    this.$nextTick(() => this.updateSpotlight());
                }
            },

            // Measure the target DOM element and position both the spotlight and tour card
            updateSpotlight() {
                const step = this.currentStep;
                const selector = step ? step.target : null;
                const vw = window.innerWidth;
                const vh = window.innerHeight;

                // On mobile viewports or steps without a selector, center the card without a spotlight
                if (!selector || vw < 640) {
                    this.spotlight.visible = false;
                    this.cardPositionStyle = 'top: 50%; left: 50%; transform: translate(-50%, -50%);';
                    return;
                }

                const el = document.querySelector(selector);
                if (!el) {
                    this.spotlight.visible = false;
                    this.cardPositionStyle = 'top: 50%; left: 50%; transform: translate(-50%, -50%);';
                    return;
                }

                const rect = el.getBoundingClientRect();
                if (rect.width === 0 || rect.height === 0) {
                    this.spotlight.visible = false;
                    this.cardPositionStyle = 'top: 50%; left: 50%; transform: translate(-50%, -50%);';
                    return;
                }

                // Pad the highlight box slightly around the target bounding box
                const pad = 6;
                const top = Math.max(8, rect.top - pad);
                const left = Math.max(8, rect.left - pad);
                const width = Math.min(vw - left - 8, rect.width + pad * 2);
                const height = Math.min(vh - top - 8, rect.height + pad * 2);

                this.spotlight = {
                    visible: true,
                    top,
                    left,
                    width,
                    height,
                };

                // Adaptively position the tour card beside sidebar targets or below topbar targets without overflowing the viewport
                const cardW = Math.min(448, vw * 0.92);
                const cardH = 340;

                if (selector.includes('sidebar')) {
                    const cLeft = Math.min(vw - cardW - 20, Math.max(20, left + width + 20));
                    const cTop = Math.min(vh - cardH - 20, Math.max(24, top + 16));
                    this.cardPositionStyle = `top: ${cTop}px; left: ${cLeft}px; transform: none;`;
                } else if (selector.includes('topbar')) {
                    const cLeft = Math.min(vw - cardW - 20, Math.max(20, left + width - cardW));
                    const cTop = Math.min(vh - cardH - 20, Math.max(84, top + height + 14));
                    this.cardPositionStyle = `top: ${cTop}px; left: ${cLeft}px; transform: none;`;
                } else {
                    this.cardPositionStyle = 'top: 50%; left: 50%; transform: translate(-50%, -50%);';
                }
            },

            // Save tour completion locally and notify the backend endpoint
            persistCompletion() {
                try {
                    localStorage.setItem(this.storageKey, '1');
                } catch (e) {}

                if (this.completeUrl) {
                    fetch(this.completeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ role: this.roleName }),
                    }).catch(() => {});
                }
            },

            // Dismiss the tour early and mark it completed
            skipTour() {
                this.active = false;
                this.spotlight.visible = false;
                this.persistCompletion();
            },

            // Complete the final step, hide the overlay, and persist completion
            finishTour() {
                this.active = false;
                this.spotlight.visible = false;
                this.persistCompletion();
            },
        };
    };
</script>

