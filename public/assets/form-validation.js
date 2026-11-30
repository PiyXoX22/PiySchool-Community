/**
 * ERP School - Universal Frontend Validation, Audio FX & Form Draft Engine
 * Solusi lengkap:
 * 1. Old Data Preservation Engine (sessionStorage) - Mencegah user mengulang input ("jangan ulang")
 * 2. Web Audio API Sound Synthesizer (Success, Error, Warning, Pop) - 100% native tanpa load aset eksternal
 * 3. Modern Floating Glassmorphic Pop-up / Toast Notification System
 * 4. Peningkatan Validasi Realtime:
 *    - Required dengan shake animation & visual feedback
 *    - Email RFC 5322 & Typo suggestion (@gmai.com -> @gmail.com)
 *    - Indonesian Phone / WhatsApp (08xx / +628xx format & length check)
 *    - Password strength gauge & matching confirmation
 *    - File size & type validation dengan instant alert
 * 5. Auto-detect flash session error/success dari backend Laravel
 */
(function () {
    'use strict';

    // Bersihkan feedback liar yang menempel di luar form atau di body
    function purgeStrayFeedbacks() {
        try {
            document.querySelectorAll('body > .client-field-feedback, body > p.client-field-feedback, .client-field-feedback:not(form *)').forEach(el => el.remove());
        } catch (_) {}
    }
    purgeStrayFeedbacks();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', purgeStrayFeedbacks);
    }

    /* ==========================================================================
       1. WEB AUDIO API SYNTHESIZER (NATIVE SOUND EFFECTS)
       ========================================================================== */
    const PiyAudio = (function () {
        let audioCtx = null;
        let isMuted = false;

        function getContext() {
            if (!audioCtx) {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (AudioContextClass) {
                    audioCtx = new AudioContextClass();
                }
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume();
            }
            return audioCtx;
        }

        // Unlock audio context pada gesture user pertama
        function unlockAudio() {
            const ctx = getContext();
            if (ctx && ctx.state === 'suspended') {
                ctx.resume();
            }
            ['click', 'keydown', 'touchstart'].forEach(evt => {
                window.removeEventListener(evt, unlockAudio);
            });
        }
        ['click', 'keydown', 'touchstart'].forEach(evt => {
            window.addEventListener(evt, unlockAudio, { once: true, passive: true });
        });

        function playTone(freq, type, duration, startTime = 0, gainLevel = 0.15) {
            if (isMuted) return;
            const ctx = getContext();
            if (!ctx) return;
            try {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = type;
                osc.frequency.setValueAtTime(freq, ctx.currentTime + startTime);

                gain.gain.setValueAtTime(gainLevel, ctx.currentTime + startTime);
                gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + startTime + duration);

                osc.connect(gain);
                gain.connect(ctx.destination);

                osc.start(ctx.currentTime + startTime);
                osc.stop(ctx.currentTime + startTime + duration);
            } catch (_) {}
        }

        return {
            // Melodic ascending chord chime (C5 -> E5 -> G5)
            playSuccess() {
                if (isMuted) return;
                playTone(523.25, 'sine', 0.18, 0.00, 0.14); // C5
                playTone(659.25, 'sine', 0.22, 0.09, 0.16); // E5
                playTone(783.99, 'sine', 0.35, 0.18, 0.20); // G5
            },
            // Double-tone low warning buzzer
            playError() {
                if (isMuted) return;
                playTone(160, 'sawtooth', 0.12, 0.00, 0.15);
                playTone(130, 'triangle', 0.14, 0.00, 0.20);
                playTone(110, 'sawtooth', 0.22, 0.13, 0.18);
                playTone(95, 'triangle', 0.25, 0.13, 0.22);
            },
            // Gentle bell tone
            playWarning() {
                if (isMuted) return;
                playTone(440, 'sine', 0.15, 0.00, 0.14);
                playTone(587.33, 'sine', 0.28, 0.08, 0.16);
            },
            // Soft tactile bubble pop
            playPop() {
                if (isMuted) return;
                const ctx = getContext();
                if (!ctx) return;
                try {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(800, ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(180, ctx.currentTime + 0.04);
                    gain.gain.setValueAtTime(0.12, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.04);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(ctx.currentTime);
                    osc.stop(ctx.currentTime + 0.04);
                } catch (_) {}
            },
            toggleMute() {
                isMuted = !isMuted;
                return isMuted;
            }
        };
    })();

    window.PiyAudio = PiyAudio;

    /* ==========================================================================
       2. MODERN GLASSMORPHIC TOAST NOTIFICATION SYSTEM
       ========================================================================== */
    function ensureToastContainer() {
        let container = document.getElementById('piyToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'piyToastContainer';
            container.className = 'fixed top-5 right-5 z-[999999] flex flex-col gap-3 pointer-events-none max-w-sm sm:max-w-md w-full px-4';
            document.body.appendChild(container);
        }
        return container;
    }

    function _t(str) {
        return typeof window.erpTranslateText === 'function' ? window.erpTranslateText(str) : str;
    }

    function showPiyToast(message, type = 'info', title = null) {
        if (!message) return;
        const translatedMessage = _t(String(message));
        const translatedTitle = title ? _t(String(title)) : null;
        if (window.PiyToast && window.PiyToast !== showPiyToast) {
            return window.PiyToast(translatedMessage, type, translatedTitle);
        }
        const container = ensureToastContainer();

        const toast = document.createElement('div');
        toast.className = 'pointer-events-auto transform translate-x-8 opacity-0 transition-all duration-300 ease-out flex items-start gap-3.5 p-4 rounded-2xl shadow-2xl backdrop-blur-xl border';

        let iconSvg = '';
        let colorClasses = '';
        let defaultTitle = '';

        if (type === 'success') {
            PiyAudio.playSuccess();
            defaultTitle = 'Berhasil!';
            colorClasses = 'bg-white/95 dark:bg-slate-900/95 border-emerald-500/30 text-slate-800 dark:text-slate-100 ring-1 ring-emerald-500/20';
            iconSvg = `
                <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            `;
        } else if (type === 'error') {
            PiyAudio.playError();
            defaultTitle = 'Terjadi Kesalahan';
            colorClasses = 'bg-white/95 dark:bg-slate-900/95 border-rose-500/30 text-slate-800 dark:text-slate-100 ring-1 ring-rose-500/20';
            iconSvg = `
                <div class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
            `;
        } else if (type === 'warning') {
            PiyAudio.playWarning();
            defaultTitle = 'Perhatian';
            colorClasses = 'bg-white/95 dark:bg-slate-900/95 border-amber-500/30 text-slate-800 dark:text-slate-100 ring-1 ring-amber-500/20';
            iconSvg = `
                <div class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
            `;
        } else {
            PiyAudio.playPop();
            defaultTitle = 'Informasi';
            colorClasses = 'bg-white/95 dark:bg-slate-900/95 border-indigo-500/30 text-slate-800 dark:text-slate-100 ring-1 ring-indigo-500/20';
            iconSvg = `
                <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            `;
        }

        toast.className += ' ' + colorClasses;
        toast.innerHTML = `
            ${iconSvg}
            <div class="flex-1 min-w-0 pr-1">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-400 mb-0.5">${translatedTitle || _t(defaultTitle)}</h4>
                <p class="text-xs sm:text-sm font-medium leading-snug">${translatedMessage}</p>
            </div>
            <button type="button" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors shrink-0 p-1 rounded-lg">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        `;

        const closeBtn = toast.querySelector('button');
        function dismissToast() {
            toast.classList.add('translate-x-8', 'opacity-0');
            setTimeout(() => {
                if (toast.parentElement) toast.parentElement.removeChild(toast);
            }, 300);
        }
        closeBtn.addEventListener('click', dismissToast);

        container.appendChild(toast);

        // Entrance animation
        requestAnimationFrame(() => {
            toast.classList.remove('translate-x-8', 'opacity-0');
            toast.classList.add('translate-x-0', 'opacity-100');
        });

        // Auto dismiss after 4.5 seconds
        setTimeout(dismissToast, 4500);
    }

    window.showPiyToast = showPiyToast;
    window.PiyToast = showPiyToast;

    /* ==========================================================================
       3. OLD DATA AUTO-DRAFT & RESTORE ENGINE (SESSIONSTORAGE)
       "Jangan ulang / preserve old inputs"
       ========================================================================== */
    const DRAFT_PREFIX = 'piy_draft_v1_';

    function getFormKey(form) {
        const path = window.location.pathname;
        const formId = form.id || form.getAttribute('name') || form.getAttribute('action') || 'default_form';
        return `${DRAFT_PREFIX}${path}__${formId}`;
    }

    function shouldSkipField(input) {
        if (!input.name) return true;
        const type = (input.type || '').toLowerCase();
        const name = (input.name || '').toLowerCase();

        // Skip sensitive fields, tokens, password, file inputs
        if (type === 'password' || type === 'file' || type === 'hidden' || type === 'submit' || type === 'button') {
            // Kecuali jika ada input hidden khusus yang butuh disimpan
            return true;
        }
        if (name === '_token' || name === '_method' || name.includes('password')) {
            return true;
        }
        return false;
    }

    function saveFieldDraft(form, input) {
        if (shouldSkipField(input)) return;
        try {
            const formKey = getFormKey(form);
            let drafts = JSON.parse(sessionStorage.getItem(formKey) || '{}');
            
            if (input.type === 'checkbox') {
                drafts[input.name] = input.checked;
            } else if (input.type === 'radio') {
                if (input.checked) drafts[input.name] = input.value;
            } else {
                drafts[input.name] = input.value;
            }
            sessionStorage.setItem(formKey, JSON.stringify(drafts));
        } catch (_) {}
    }

    function restoreFormDraft(form) {
        try {
            const formKey = getFormKey(form);
            const raw = sessionStorage.getItem(formKey);
            if (!raw) return;
            const drafts = JSON.parse(raw);

            let restoredCount = 0;
            const inputs = form.querySelectorAll('input, select, textarea');

            inputs.forEach(input => {
                if (shouldSkipField(input)) return;
                const savedVal = drafts[input.name];
                if (savedVal === undefined || savedVal === null) return;

                // Jangan timpa jika input sudah memiliki nilai dari server (misal old() Blade)
                const currentVal = input.value !== undefined ? input.value.trim() : '';
                if (currentVal !== '') return;

                if (input.type === 'checkbox') {
                    if (savedVal === true) {
                        input.checked = true;
                        restoredCount++;
                    }
                } else if (input.type === 'radio') {
                    if (input.value === savedVal) {
                        input.checked = true;
                        restoredCount++;
                    }
                } else {
                    input.value = savedVal;
                    restoredCount++;
                }
            });

            if (restoredCount > 0) {
                console.log(`[PiySchool] Berhasil memulihkan ${restoredCount} isian draft pada form.`);
            }
        } catch (_) {}
    }

    function clearFormDraft(form) {
        try {
            const formKey = getFormKey(form);
            sessionStorage.removeItem(formKey);
        } catch (_) {}
    }

    window.PiyForm = {
        saveDraft: saveFieldDraft,
        restoreDraft: restoreFormDraft,
        clearDraft: clearFormDraft
    };

    /* ==========================================================================
       4. ENHANCED FORM VALIDATION ENGINE
       ========================================================================== */
    const EMAIL_REGEX = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/;
    const COMMON_EMAIL_DOMAINS = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'icloud.com', 'sekolah.sch.id'];

    function suggestEmailCorrection(email) {
        const parts = email.split('@');
        if (parts.length !== 2) return null;
        const domain = parts[1].toLowerCase();

        // Common typos
        if (domain === 'gmai.com' || domain === 'gamil.com' || domain === 'gmaill.com' || domain === 'gmial.com') {
            return parts[0] + '@gmail.com';
        }
        if (domain === 'yaho.com' || domain === 'yahooo.com' || domain === 'yaho.co.id') {
            return parts[0] + '@yahoo.com';
        }
        if (domain === 'hotmial.com' || domain === 'hotmai.com') {
            return parts[0] + '@hotmail.com';
        }
        return null;
    }

    function findOrCreateFeedbackElement(input) {
        if (!input || !input.parentElement) return null;

        const form = input.closest('form');
        // KUNCI: JANGAN PERNAH membuat feedback jika input tidak berada di dalam formulir
        if (!form) return null;

        const fieldIdentifier = input.name || input.id || 'field';
        const candidates = form.querySelectorAll('.client-field-feedback');
        let feedback = null;
        for (let i = 0; i < candidates.length; i++) {
            if (candidates[i].getAttribute('data-for') === fieldIdentifier) {
                feedback = candidates[i];
                break;
            }
        }

        if (!feedback) {
            feedback = document.createElement('p');
            feedback.className = 'client-field-feedback hidden text-xs text-rose-500 mt-1 flex items-center gap-1 font-medium';
            feedback.setAttribute('data-for', fieldIdentifier);

            // Sisipkan feedback tepat di samping input di dalam kontainer input itu sendiri
            input.insertAdjacentElement('afterend', feedback);
        }
        return feedback;
    }

    function setFieldState(input, isValid, message) {
        const feedback = findOrCreateFeedbackElement(input);

        input.classList.remove(
            'border-rose-500', 'ring-2', 'ring-rose-500/20', 'focus:border-rose-500',
            'border-emerald-500', 'ring-emerald-500/20', 'focus:border-emerald-500'
        );

        if (isValid === true) {
            if (input.value && input.value.trim() !== '') {
                input.classList.add('border-emerald-500', 'ring-2', 'ring-emerald-500/20');
            }
            if (feedback) {
                feedback.classList.add('hidden');
                feedback.innerHTML = '';
            }
        } else if (isValid === false) {
            input.classList.add('border-rose-500', 'ring-2', 'ring-rose-500/20');
            if (feedback && message) {
                feedback.innerHTML = `
                    <svg class="w-3.5 h-3.5 text-rose-500 shrink-0 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                    <span>${message}</span>
                `;
                feedback.classList.remove('hidden');
            }
        } else {
            if (feedback) {
                feedback.classList.add('hidden');
                feedback.innerHTML = '';
            }
        }
    }

    function shakeElement(el) {
        el.classList.remove('animate-shake');
        void el.offsetWidth; // trigger reflow
        el.classList.add('animate-shake');
        setTimeout(() => el.classList.remove('animate-shake'), 450);
    }

    function isInputRequired(input) {
        if (!input) return false;
        if (input.hasAttribute('required') || input.getAttribute('aria-required') === 'true' || input.dataset.required === 'true') {
            return true;
        }

        // Check associated label
        const id = input.id;
        let labelEl = id ? document.querySelector(`label[for="${id}"]`) : null;
        if (!labelEl) {
            labelEl = input.closest('div')?.querySelector('label');
        }
        if (!labelEl) {
            labelEl = input.parentElement?.querySelector('label');
        }

        if (labelEl) {
            if (labelEl.querySelector('.text-red-500, .text-rose-500, .text-red-600, .text-rose-600, .text-danger, span[class*="red"], span[class*="rose"]') || labelEl.innerText.includes('*')) {
                return true;
            }
        }

        return false;
    }

    function getFieldLabel(input) {
        if (input.getAttribute('data-label')) return input.getAttribute('data-label');
        const id = input.id;
        if (id) {
            const labelEl = document.querySelector(`label[for="${id}"]`);
            if (labelEl) return labelEl.innerText.replace(/[*:]/g, '').trim();
        }
        const parentLabel = input.closest('div')?.querySelector('label');
        if (parentLabel) return parentLabel.innerText.replace(/[*:]/g, '').trim();
        return input.placeholder || input.name || 'Kolom ini';
    }

    function validateSingleInput(input, isSubmit = false) {
        if (input.type === 'hidden' || input.disabled || input.readOnly || input.name === '_token' || input.name === '_method') {
            return true;
        }

        const form = input.closest('form');

        // KUNCI: Jangan validasi input yang sedang tersembunyi (modal tertutup, tab inaktif, display none)
        if (input.offsetParent === null) {
            if (form) {
                const fieldId = input.name || input.id || 'field';
                const feedback = form.querySelector(`.client-field-feedback[data-for="${fieldId}"]`);
                if (feedback) {
                    feedback.classList.add('hidden');
                    feedback.innerHTML = '';
                }
            }
            return true;
        }

        const val = input.value !== undefined ? input.value.trim() : '';
        const isRequired = isInputRequired(input);
        const label = _t(getFieldLabel(input));

        // Required check
        if (!val) {
            if (isRequired) {
                if (isSubmit) {
                    setFieldState(input, false, _t(`${label} wajib diisi!`));
                    shakeElement(input);
                    return false;
                } else {
                    setFieldState(input, null);
                    return null;
                }
            } else {
                setFieldState(input, null);
                return true;
            }
        }

        const type = (input.getAttribute('type') || '').toLowerCase();
        const name = (input.name || '').toLowerCase();

        // Email validation & typo suggestion
        if (type === 'email' || name.includes('email')) {
            if (!val.includes('@') || !EMAIL_REGEX.test(val)) {
                setFieldState(input, false, _t('Email tidak valid (contoh: user@sekolah.sch.id)'));
                if (isSubmit) shakeElement(input);
                return false;
            }
            const suggestion = suggestEmailCorrection(val);
            if (suggestion) {
                setFieldState(input, false, _t(`Mungkin maksud Anda: ${suggestion}?`));
                return false;
            }
        }

        // Password validation & confirmation matching
        if (type === 'password') {
            const minLen = parseInt(input.getAttribute('minlength')) || 6;
            if (val.length < minLen) {
                setFieldState(input, false, _t(`${label} minimal ${minLen} karakter!`));
                if (isSubmit) shakeElement(input);
                return false;
            }

            if (name === 'password_confirmation' || name.includes('confirm')) {
                const form = input.closest('form');
                const originalPass = form ? form.querySelector('input[type="password"]:not([name*="confirm"])') : null;
                if (originalPass && val !== originalPass.value) {
                    setFieldState(input, false, _t('Konfirmasi password tidak cocok dengan password di atas!'));
                    if (isSubmit) shakeElement(input);
                    return false;
                }
            }
        }

        // Phone / WhatsApp validation (Indonesian Format 08xx or +628xx)
        if (type === 'tel' || name.includes('phone') || name.includes('wa') || name.includes('telepon') || name.includes('whatsapp') || name.includes('no_hp')) {
            const cleanPhone = val.replace(/\D/g, '');
            if (cleanPhone.length < 9 || cleanPhone.length > 15) {
                setFieldState(input, false, _t('Nomor HP/WhatsApp harus antara 9 - 15 digit!'));
                if (isSubmit) shakeElement(input);
                return false;
            }
            if (!cleanPhone.startsWith('08') && !cleanPhone.startsWith('628') && !val.startsWith('+62')) {
                setFieldState(input, false, _t('Format nomor Indonesia harus diawali 08... atau +628...'));
                return false;
            }
        }

        // Number check
        if (type === 'number') {
            const num = Number(val);
            const min = input.getAttribute('min');
            const max = input.getAttribute('max');
            if (isNaN(num)) {
                setFieldState(input, false, _t(`${label} harus berupa angka!`));
                if (isSubmit) shakeElement(input);
                return false;
            }
            if (min !== null && num < Number(min)) {
                setFieldState(input, false, _t(`${label} minimal bernilai ${min}!`));
                if (isSubmit) shakeElement(input);
                return false;
            }
            if (max !== null && num > Number(max)) {
                setFieldState(input, false, _t(`${label} maksimal bernilai ${max}!`));
                if (isSubmit) shakeElement(input);
                return false;
            }
        }

        // File validation (size & extensions)
        if (type === 'file' && input.files && input.files.length > 0) {
            const file = input.files[0];
            const maxMb = parseFloat(input.getAttribute('data-max-size')) || 10;
            const maxBytes = maxMb * 1024 * 1024;

            if (file.size > maxBytes) {
                setFieldState(input, false, _t(`Ukuran berkas (${(file.size / (1024 * 1024)).toFixed(1)} MB) melebihi batas maksimal ${maxMb} MB!`));
                input.value = '';
                shakeElement(input);
                PiyAudio.playError();
                showPiyToast(_t(`Ukuran berkas terlalu besar. Maksimal yang diperbolehkan ${maxMb} MB!`), 'error');
                return false;
            }
        }

        setFieldState(input, true);
        return true;
    }

    function initForm(form) {
        if (form.dataset.validationInitialized) return;
        form.dataset.validationInitialized = 'true';

        // Matikan default HTML5 pop-up tooltip agar konsisten
        form.setAttribute('novalidate', 'true');

        // Restore draft jika ada
        restoreFormDraft(form);

        const inputs = form.querySelectorAll('input, select, textarea');

        inputs.forEach(input => {
            // Realtime auto-draft & validation on input
            input.addEventListener('input', () => {
                saveFieldDraft(form, input);
                validateSingleInput(input, false);
            });

            // Blur validation
            input.addEventListener('blur', () => {
                saveFieldDraft(form, input);
                validateSingleInput(input, true);
            });

            // Change event for selects, checkboxes, radios
            if (input.tagName === 'SELECT' || input.type === 'checkbox' || input.type === 'radio' || input.type === 'file') {
                input.addEventListener('change', () => {
                    saveFieldDraft(form, input);
                    validateSingleInput(input, true);
                });
            }
        });

        // Intercept form submit
        form.addEventListener('submit', function (e) {
            let isAllValid = true;
            let firstInvalidEl = null;
            let invalidLabels = [];

            inputs.forEach(input => {
                const valid = validateSingleInput(input, true);
                if (valid === false) {
                    isAllValid = false;
                    if (!firstInvalidEl) firstInvalidEl = input;
                    const lbl = getFieldLabel(input);
                    if (lbl && !invalidLabels.includes(lbl)) invalidLabels.push(lbl);
                }
            });

            if (!isAllValid) {
                e.preventDefault();
                e.stopPropagation();

                PiyAudio.playError();

                if (firstInvalidEl) {
                    firstInvalidEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(() => firstInvalidEl.focus(), 150);
                }

                const toastMsg = invalidLabels.length === 1 
                    ? _t(`${_t(invalidLabels[0])} wajib diisi dengan benar.`) 
                    : _t(`Terdapat ${invalidLabels.length} kolom isian wajib yang belum valid. Harap periksa kembali.`);

                if (typeof window.showPiyToast === 'function') {
                    window.showPiyToast(toastMsg, 'error', _t('Validasi Formulir'));
                } else {
                    showPiyToast(toastMsg, 'error');
                }
                return false;
            }

            // Success click sound
            PiyAudio.playPop();

            // Submit Button Loading Feedback
            const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.dataset.originalHtml = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-75', 'cursor-not-allowed');

                if (submitBtn.tagName === 'BUTTON') {
                    submitBtn.innerHTML = `
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-current inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>${_t('Menyimpan...')}</span>
                    `;
                }
            }
        });

        // Clear draft on form reset
        form.addEventListener('reset', () => {
            setTimeout(() => clearFormDraft(form), 50);
        });
    }

    // Reset submit button state on back/forward cache navigation (prev page)
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(btn => {
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
                delete btn.dataset.originalHtml;
            }
            btn.disabled = false;
            btn.classList.remove('opacity-70', 'opacity-75', 'cursor-not-allowed');
        });
    });

    function autoInitAllForms() {
        document.querySelectorAll('form').forEach(form => {
            if (form.method && form.method.toUpperCase() === 'GET' && !form.querySelector('[required]')) {
                return;
            }
            initForm(form);
        });

        // Deteksi session flash message dari server Laravel
        checkServerFlashMessages();
    }

    /* ==========================================================================
       5. SERVER FLASH MESSAGE DETECTOR & DRAFT CLEANUP
       ========================================================================== */
    function checkServerFlashMessages() {
        // Flash toasts are universally handled by partials/flash_toast.blade.php
        // Here we only clean form drafts if a success alert is detected
        const hasSuccess = document.querySelector('[data-flash-type="success"], .alert-success, [role="alert"].bg-emerald-50, [role="alert"].bg-green-50');
        if (hasSuccess) {
            document.querySelectorAll('form').forEach(clearFormDraft);
        }
        // Initialize password eye toggles
        initPasswordToggles(document);
    }

    // =========================================================================
    // UNIVERSAL PASSWORD EYE TOGGLE ENGINE WITH DYNAMIC ACCENT COLOR SUPPORT
    // =========================================================================
    const ACCENT_COLOR_MAP = {
        blue: { hex: '#2563eb', hover: '#1d4ed8' },
        indigo: { hex: '#4f46e5', hover: '#4338ca' },
        emerald: { hex: '#059669', hover: '#047857' },
        amber: { hex: '#d97706', hover: '#b45309' },
        rose: { hex: '#e11d48', hover: '#be123c' },
        mono: { hex: '#0f172a', hover: '#000000' }
    };

    function getAccentColorHex() {
        const key = localStorage.getItem('simaset_accent') || 'blue';
        return ACCENT_COLOR_MAP[key] || ACCENT_COLOR_MAP.blue;
    }

    const SVG_EYE_OPEN = `<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>`;

    const SVG_EYE_SLASH = `<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" /></svg>`;

    function setupPasswordToggle(btn, input) {
        if (!btn || !input || btn.dataset.accentToggleSetup) return;
        btn.dataset.accentToggleSetup = 'true';

        function updateColor() {
            const isText = input.type === 'text';
            const accent = getAccentColorHex();
            if (isText) {
                btn.style.color = accent.hex;
                btn.innerHTML = SVG_EYE_SLASH;
            } else {
                btn.style.color = '';
                btn.innerHTML = SVG_EYE_OPEN;
            }
        }

        btn.addEventListener('click', (e) => {
            e.preventDefault();
            input.type = input.type === 'password' ? 'text' : 'password';
            updateColor();
        });

        btn.addEventListener('mouseenter', () => {
            if (input.type === 'password') {
                btn.style.color = getAccentColorHex().hover;
            }
        });

        btn.addEventListener('mouseleave', () => {
            if (input.type === 'password') {
                btn.style.color = '';
            }
        });

        updateColor();
    }

    function injectPasswordToggleStyles() {
        if (document.getElementById('erp-password-toggle-css')) return;
        const style = document.createElement('style');
        style.id = 'erp-password-toggle-css';
        style.textContent = `
            .erp-password-wrapper,
            .relative:has(input[type="password"]),
            .relative:has(input[name*="password"]),
            div[x-data*="show"] {
                position: relative !important;
            }
            .erp-password-toggle,
            button[aria-label*="password" i],
            button[id*="toggle" i],
            button[id*="Toggle" i],
            button[aria-label*="kata sandi" i] {
                position: absolute !important;
                right: 0.85rem !important;
                top: 50% !important;
                transform: translateY(-50%) !important;
                margin: 0 !important;
                z-index: 20 !important;
                background: transparent !important;
                border: none !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                cursor: pointer !important;
                padding: 0 !important;
                line-height: 1 !important;
            }
        `;
        document.head.appendChild(style);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', injectPasswordToggleStyles);
    } else {
        injectPasswordToggleStyles();
    }

    function initPasswordToggles(root = document) {
        injectPasswordToggleStyles();

        // 1. Hook and enforce styling on all existing toggle buttons
        root.querySelectorAll('.erp-password-toggle, button[aria-label*="password" i], button[id*="toggle" i], button[id*="Toggle" i]').forEach(btn => {
            const targetId = btn.getAttribute('data-target');
            const parent = btn.parentElement;
            const input = targetId ? document.getElementById(targetId) : parent?.querySelector('input[type="password"], input[type="text"], input[name*="password"]');

            if (parent) {
                parent.style.position = 'relative';
            }
            btn.style.position = 'absolute';
            btn.style.right = '0.85rem';
            btn.style.top = '50%';
            btn.style.transform = 'translateY(-50%)';
            btn.style.zIndex = '20';

            if (input) {
                input.style.paddingRight = '2.75rem';
                setupPasswordToggle(btn, input);
            }
        });

        // 2. Scan all password inputs without toggles
        const passwordInputs = root.querySelectorAll('input[type="password"], input[name*="password"]');
        passwordInputs.forEach(input => {
            const parent = input.parentElement;
            if (!parent) return;

            // If Alpine or template already has a button in this wrapper
            const existingBtn = parent.querySelector('button');
            if (existingBtn) {
                parent.style.position = 'relative';
                existingBtn.style.position = 'absolute';
                existingBtn.style.right = '0.85rem';
                existingBtn.style.top = '50%';
                existingBtn.style.transform = 'translateY(-50%)';
                existingBtn.style.zIndex = '20';
                input.style.paddingRight = '2.75rem';
                return;
            }

            if (input.closest('[x-data*="show"]') || input.dataset.hasToggle) return;

            input.dataset.hasToggle = 'true';

            // Ensure input has a dedicated relative wrapper so the eye icon is ALWAYS inside on the right
            let wrapper = parent;
            if (parent.querySelector('label') || parent.children.length > 1) {
                wrapper = document.createElement('div');
                wrapper.className = 'relative w-full erp-password-wrapper';
                wrapper.style.position = 'relative';
                wrapper.style.width = '100%';
                parent.insertBefore(wrapper, input);
                wrapper.appendChild(input);
            } else {
                wrapper.classList.add('relative', 'erp-password-wrapper');
                wrapper.style.position = 'relative';
            }

            input.style.paddingRight = '2.75rem';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'erp-password-toggle absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors focus:outline-none';
            btn.style.position = 'absolute';
            btn.style.right = '0.85rem';
            btn.style.top = '50%';
            btn.style.transform = 'translateY(-50%)';
            btn.style.zIndex = '20';
            btn.setAttribute('tabindex', '-1');
            btn.setAttribute('aria-label', 'Toggle password visibility');
            btn.innerHTML = SVG_EYE_OPEN;

            wrapper.appendChild(btn);
            setupPasswordToggle(btn, input);
        });
    }

    function refreshAllPasswordToggleAccents() {
        document.querySelectorAll('.erp-password-toggle').forEach(btn => {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : btn.parentElement?.querySelector('input');
            if (input && input.type === 'text') {
                btn.style.color = getAccentColorHex().hex;
            }
        });
    }

    window.addEventListener('erp-accent-change', refreshAllPasswordToggleAccents);
    window.addEventListener('storage', (e) => {
        if (e.key === 'simaset_accent') refreshAllPasswordToggleAccents();
    });

    // Auto run
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', autoInitAllForms);
    } else {
        autoInitAllForms();
    }

    // Dynamic DOM observer
    const observer = new MutationObserver(mutations => {
        mutations.forEach(mutation => {
            mutation.addedNodes.forEach(node => {
                if (node.nodeType === 1) {
                    if (node.tagName === 'FORM') {
                        initForm(node);
                    } else if (node.querySelectorAll) {
                        node.querySelectorAll('form').forEach(initForm);
                    }
                    initPasswordToggles(node);
                }
            });
        });
    });

    observer.observe(document.body || document.documentElement, {
        childList: true,
        subtree: true
    });

    window.ERPValidation = {
        init: initForm,
        validateInput: validateSingleInput,
        toast: showPiyToast,
        audio: PiyAudio,
        initPasswordToggles: initPasswordToggles,
        refreshAccents: refreshAllPasswordToggleAccents
    };
})();
