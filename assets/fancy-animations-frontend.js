/**
 * TulBrand CMS — Fancy Animations Frontend JS
 * Maneja el trigger "scroll" via IntersectionObserver.
 * El CSS maneja hover, active y loop directamente.
 */
(function () {
    'use strict';

    /* ── Scroll trigger con IntersectionObserver ──────────── */
    function initScrollTrigger() {
        var scrollBlocks = document.querySelectorAll('.fa-block.fa-trigger-scroll');
        if (!scrollBlocks.length) return;

        if (!('IntersectionObserver' in window)) {
            // Fallback: activar todos directamente
            scrollBlocks.forEach(function (el) { el.classList.add('fa-in-view'); });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var el = entry.target;
                if (entry.isIntersecting) {
                    el.classList.add('fa-in-view');

                    // Si la animación tiene iteraciones finitas (no infinite),
                    // dejar de observar después de activarla (se dispara 1 vez).
                    var style = getComputedStyle(el);
                    var iterVal = style.getPropertyValue('--fa-iter').trim();
                    var isInfinite = iterVal === 'infinite' || iterVal === '';
                    if (!isInfinite) {
                        observer.unobserve(el);
                    }
                } else {
                    // Quitar la clase cuando sale del viewport
                    // (para que se vuelva a animar al hacer scroll de nuevo)
                    var iterVal = getComputedStyle(el).getPropertyValue('--fa-iter').trim();
                    if (iterVal !== 'infinite') {
                        el.classList.remove('fa-in-view');
                    }
                }
            });
        }, {
            threshold: 0.15,   // 15% del elemento visible para activar
            rootMargin: '0px 0px -40px 0px',  // un poco antes del borde inferior
        });

        scrollBlocks.forEach(function (el) {
            observer.observe(el);
        });
    }

    /* ── Init ─────────────────────────────────────────────── */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initScrollTrigger);
    } else {
        initScrollTrigger();
    }

})();
