/**
 * PiySchool Micro-Interactions Engine
 * High-performance, GPU-accelerated micro-interactions & tactile physics
 */
(function () {
    'use strict';

    // Respect user's motion preferences
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let listenersBound = false;

    /* -------------------------------------------------------------------------
       1. UNIVERSAL CLICK RIPPLE EFFECT (Event Delegation — Bound Once)
       ------------------------------------------------------------------------- */
    function initRippleEffect() {
        if (listenersBound) return;
        document.addEventListener('pointerdown', function (e) {
            const target = e.target.closest(
                'button:not(:disabled), .btn:not(:disabled), a[role="button"], a[class*="rounded-xl"][class*="px-"], a[class*="rounded-2xl"][class*="px-"], a[class*="rounded-lg"][class*="px-"], .clickable-item, input[type="submit"], input[type="button"], .interactive-click'
            );
            if (!target) return;

            const rect = target.getBoundingClientRect();
            let container = target.querySelector('.piy-ripple-container');
            if (!container) {
                container = document.createElement('div');
                container.className = 'piy-ripple-container';
                target.appendChild(container);
            }

            const size = Math.max(rect.width, rect.height) * 2;
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;

            const ripple = document.createElement('span');
            ripple.className = 'piy-ripple-wave';
            ripple.style.width = ripple.style.height = `${size}px`;
            ripple.style.left = `${x}px`;
            ripple.style.top = `${y}px`;

            container.appendChild(ripple);

            setTimeout(() => {
                ripple.remove();
                if (container.children.length === 0) {
                    container.remove();
                }
            }, 650);
        }, { passive: true });
    }

    /* -------------------------------------------------------------------------
       2. READING / SCROLL PROGRESS BAR
       ------------------------------------------------------------------------- */
    function initScrollProgress() {
        let progressBar = document.getElementById('piy-scroll-progress');
        if (!progressBar) {
            progressBar = document.createElement('div');
            progressBar.id = 'piy-scroll-progress';
            document.body.appendChild(progressBar);
        }

        const updateProgress = () => {
            const doc = document.documentElement;
            const scrollTop = window.pageYOffset || doc.scrollTop;
            const scrollHeight = doc.scrollHeight - doc.clientHeight;
            let progress = 0;
            if (scrollHeight > 0) {
                progress = Math.min(100, Math.max(0, (scrollTop / scrollHeight) * 100));
            }

            const mainContent = document.getElementById('app-main-content') || document.querySelector('main');
            if (mainContent && mainContent.scrollHeight > mainContent.clientHeight) {
                const mainScroll = (mainContent.scrollTop / (mainContent.scrollHeight - mainContent.clientHeight)) * 100;
                if (mainScroll > progress) progress = mainScroll;
            }

            progressBar.style.width = `${progress}%`;
        };

        if (!listenersBound) {
            window.addEventListener('scroll', () => {
                requestAnimationFrame(updateProgress);
            }, { passive: true });
        }

        const mainContent = document.getElementById('app-main-content') || document.querySelector('main');
        if (mainContent && !mainContent.dataset.scrollProgressBound) {
            mainContent.dataset.scrollProgressBound = '1';
            mainContent.addEventListener('scroll', () => {
                requestAnimationFrame(updateProgress);
            }, { passive: true });
        }
    }

    /* -------------------------------------------------------------------------
       3. FLOATING BACK-TO-TOP BUTTON (Ditiadakan Khusus di Landing Page)
       ------------------------------------------------------------------------- */
    function initBackToTop() {
        // Hapus & tiadakan tombol scroll-to-top pada landing page
        if (
            document.body.hasAttribute('data-no-back-to-top') ||
            document.body.classList.contains('landing-page') ||
            window.location.pathname === '/' ||
            window.location.pathname === ''
        ) {
            const existingBtn = document.getElementById('piy-back-to-top');
            if (existingBtn) existingBtn.remove();
            return;
        }

        let btn = document.getElementById('piy-back-to-top');
        if (!btn) {
            btn = document.createElement('button');
            btn.id = 'piy-back-to-top';
            btn.type = 'button';
            btn.setAttribute('aria-label', 'Kembali ke Atas');
            btn.setAttribute('title', 'Kembali ke Atas');
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>';
            document.body.appendChild(btn);

            btn.addEventListener('click', () => {
                const mainContent = document.getElementById('app-main-content') || document.querySelector('main');
                if (mainContent && mainContent.scrollTop > 0) {
                    mainContent.scrollTo({ top: 0, behavior: 'smooth' });
                }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        const checkScroll = () => {
            const mainContent = document.getElementById('app-main-content') || document.querySelector('main');
            const scrolled = (window.pageYOffset || document.documentElement.scrollTop) > 260 ||
                (mainContent && mainContent.scrollTop > 260);
            btn.classList.toggle('visible', Boolean(scrolled));
        };

        if (!listenersBound) {
            window.addEventListener('scroll', checkScroll, { passive: true });
        }
        const mainContent = document.getElementById('app-main-content') || document.querySelector('main');
        if (mainContent && !mainContent.dataset.backToTopBound) {
            mainContent.dataset.backToTopBound = '1';
            mainContent.addEventListener('scroll', checkScroll, { passive: true });
        }
    }

    /* -------------------------------------------------------------------------
       4. INTERACTIVE NUMBER COUNTER ANIMATION
       ------------------------------------------------------------------------- */
    function initNumberCounters() {
        if (prefersReducedMotion) return;

        const counterElements = document.querySelectorAll(
            '[data-counter], .stat-number, .counter-value, .stat-value'
        );

        if (!counterElements.length) return;

        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    obs.unobserve(el);

                    const originalText = el.textContent.trim();
                    const cleanNum = originalText.replace(/[^0-9]/g, '');
                    if (!cleanNum) return;

                    const targetVal = parseInt(cleanNum, 10);
                    if (isNaN(targetVal) || targetVal === 0) return;

                    const prefix = originalText.match(/^[^0-9]+/)?.[0] || '';
                    const suffix = originalText.match(/[^0-9]+$/)?.[0] || '';
                    const hasCommas = originalText.includes(',');
                    const hasDots = originalText.includes('.');

                    const duration = 1200;
                    const startTime = performance.now();

                    function updateNumber(now) {
                        const elapsed = now - startTime;
                        const progress = Math.min(elapsed / duration, 1);
                        const easeVal = 1 - Math.pow(1 - progress, 3);
                        const currentVal = Math.floor(easeVal * targetVal);

                        let formatted = currentVal.toString();
                        if (hasDots) {
                            formatted = currentVal.toLocaleString('id-ID');
                        } else if (hasCommas) {
                            formatted = currentVal.toLocaleString('en-US');
                        }

                        el.textContent = `${prefix}${formatted}${suffix}`;

                        if (progress < 1) {
                            requestAnimationFrame(updateNumber);
                        } else {
                            el.textContent = originalText;
                        }
                    }

                    requestAnimationFrame(updateNumber);
                }
            });
        }, { threshold: 0.2 });

        counterElements.forEach(el => observer.observe(el));
    }

    /* -------------------------------------------------------------------------
       5. 3D TILT EFFECT ON CARDS
       ------------------------------------------------------------------------- */
    function init3DTilt() {
        if (prefersReducedMotion) return;

        const tiltCards = document.querySelectorAll('.tilt-card, [data-tilt]');
        tiltCards.forEach(card => {
            if (card.dataset.tiltBound) return;
            card.dataset.tiltBound = '1';
            let isHovered = false;

            card.addEventListener('mouseenter', () => {
                isHovered = true;
                card.style.transition = 'transform 0.1s ease-out';
            });

            card.addEventListener('mousemove', (e) => {
                if (!isHovered) return;
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;

                const rotateX = ((y - centerY) / centerY) * -6;
                const rotateY = ((x - centerX) / centerX) * 6;

                card.style.transform = `perspective(1000px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translateY(-4px)`;
            });

            card.addEventListener('mouseleave', () => {
                isHovered = false;
                card.style.transition = 'transform 0.5s cubic-bezier(0.16, 1, 0.3, 1)';
                card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0px)';
            });
        });
    }

    /* -------------------------------------------------------------------------
       6. COPY TO CLIPBOARD INTERACTION
       ------------------------------------------------------------------------- */
    function initCopyMicroInteraction() {
        if (listenersBound) return;
        document.addEventListener('click', function (e) {
            const copyBtn = e.target.closest('[data-copy]');
            if (!copyBtn) return;

            const textToCopy = copyBtn.getAttribute('data-copy');
            if (!textToCopy) return;

            navigator.clipboard.writeText(textToCopy).then(() => {
                const originalHtml = copyBtn.innerHTML;
                copyBtn.classList.add('bg-emerald-600', 'text-white');
                copyBtn.innerHTML = `
                    <svg class="w-4 h-4 inline-block mr-1 text-white animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Tersalin!</span>
                `;
                setTimeout(() => {
                    copyBtn.innerHTML = originalHtml;
                    copyBtn.classList.remove('bg-emerald-600', 'text-white');
                }, 1800);
            }).catch(console.error);
        });
    }

    /* -------------------------------------------------------------------------
       7. TABLE ROW & LIST ITEM HOVER ACCENT
       ------------------------------------------------------------------------- */
    function initTableRowAccents() {
        const rows = document.querySelectorAll('table tbody tr');
        rows.forEach(tr => {
            if (!tr.classList.contains('cursor-pointer') && tr.querySelector('a, button')) {
                tr.classList.add('hover:bg-slate-50/80', 'dark:hover:bg-slate-800/50', 'transition-colors');
            }
        });
    }

    /* -------------------------------------------------------------------------
       INITIALIZATION
       ------------------------------------------------------------------------- */
    function initAll() {
        const savedAccent = localStorage.getItem('simaset_accent') || 'blue';
        document.documentElement.setAttribute('data-accent', savedAccent);
        initRippleEffect();
        initScrollProgress();
        initBackToTop();
        initNumberCounters();
        init3DTilt();
        initCopyMicroInteraction();
        initTableRowAccents();
        listenersBound = true;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

    // Re-initialize dynamic elements on SPA navigation, Livewire, or Turbo
    window.addEventListener('erp-spa-navigated', initAll);
    window.addEventListener('livewire:load', initAll);
    window.addEventListener('turbo:load', initAll);
})();
