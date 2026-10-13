/**
 * TulBrand CMS – Block Carousel – Frontend JavaScript
 * Compatible con todos los navegadores modernos (sin dependencias externas)
 */
(function () {
    'use strict';

    /**
     * Inicializa un carrusel dado su elemento wrapper
     * @param {HTMLElement} wrapper
     */
    function initCarousel(wrapper) {
        var rawConfig = wrapper.getAttribute('data-tbl-carousel');
        if (!rawConfig) return;

        var cfg;
        try {
            cfg = JSON.parse(rawConfig);
        } catch (e) {
            console.warn('[TBL Carousel] Config JSON inválido', e);
            return;
        }

        // Configuración con defaults
        var animation = cfg.animation || 'slide';
        var autoplay = !!cfg.autoplay;
        var autoplayDelay = parseInt(cfg.autoplayDelay) || 3000;
        var infinite = cfg.infinite !== false; // true por defecto
        var slidesVisible = parseInt(cfg.slidesVisible) || 1;
        var gap = parseInt(cfg.gap) || 0;

        // Elementos DOM
        var track = wrapper.querySelector('.tbl-carousel-track');
        var slides = Array.prototype.slice.call(wrapper.querySelectorAll('.tbl-carousel-slide'));
        var prevBtn = wrapper.querySelector('.tbl-carousel-prev');
        var nextBtn = wrapper.querySelector('.tbl-carousel-next');
        var dots = Array.prototype.slice.call(wrapper.querySelectorAll('.tbl-carousel-dot'));

        if (!track || slides.length === 0) return;

        var totalSlides = slides.length;
        var currentIdx = 0;
        var autoplayTimer = null;
        var isDragging = false;
        var dragStartX = 0;
        var dragCurrentX = 0;
        var isFadeFlip = (animation === 'fade' || animation === 'flip');

        // ── Configurar tamaño de slides ─────────────────────────────────────
        function setupSlides() {
            var containerWidth = wrapper.querySelector('.tbl-carousel-track-container').offsetWidth;
            var slideWidth = (containerWidth - gap * (slidesVisible - 1)) / slidesVisible;

            slides.forEach(function (slide, i) {
                slide.style.width = slideWidth + 'px';
                if (i < slides.length - 1) {
                    slide.style.marginRight = gap + 'px';
                } else {
                    slide.style.marginRight = '0px';
                }
            });

            if (isFadeFlip) {
                // Para fade/flip necesitamos que el wrapper tenga altura del slide activo
                wrapper.querySelector('.tbl-carousel-track-container').style.position = 'relative';
                slides.forEach(function (slide) {
                    slide.style.width = containerWidth + 'px';
                });
            }
        }

        // ── Calcular offset para slide ──────────────────────────────────────
        function getOffset(idx) {
            if (isFadeFlip) return 0;

            var slideEl = slides[idx];
            var slideW = parseFloat(slideEl.style.width) || slideEl.offsetWidth;
            var totalGap = gap;
            return idx * (slideW + totalGap);
        }

        // ── Mover el track / activar slide ──────────────────────────────────
        function goTo(idx, instant) {
            if (!isFadeFlip) {
                // Animación tipo slide / zoom / coverflow / cube
                var offset = getOffset(idx);
                if (instant) {
                    track.style.transition = 'none';
                }
                track.style.transform = 'translateX(-' + offset + 'px)';
                if (instant) {
                    // Force reflow
                    track.getBoundingClientRect();
                    track.style.transition = '';
                }
            }

            // Clases activas (slide y fade/flip las necesitan)
            slides.forEach(function (s) { s.classList.remove('tbl-active'); });
            slides[idx].classList.add('tbl-active');

            // Actualizar dots
            dots.forEach(function (d, i) {
                d.classList.toggle('active', i === idx);
            });

            // Actualizar arrows si no es infinito
            if (prevBtn) prevBtn.disabled = !infinite && idx === 0;
            if (nextBtn) nextBtn.disabled = !infinite && idx === totalSlides - 1;
        }

        // ── Siguiente / Anterior ────────────────────────────────────────────
        function next() {
            var nextIdx;
            if (currentIdx >= totalSlides - 1) {
                if (!infinite) return;
                nextIdx = 0;
            } else {
                nextIdx = currentIdx + 1;
            }
            currentIdx = nextIdx;
            goTo(currentIdx, false);
        }

        function prev() {
            var prevIdx;
            if (currentIdx <= 0) {
                if (!infinite) return;
                prevIdx = totalSlides - 1;
            } else {
                prevIdx = currentIdx - 1;
            }
            currentIdx = prevIdx;
            goTo(currentIdx, false);
        }

        // ── Autoplay ────────────────────────────────────────────────────────
        function startAutoplay() {
            if (!autoplay) return;
            stopAutoplay();
            autoplayTimer = setInterval(function () {
                next();
            }, autoplayDelay);
        }

        function stopAutoplay() {
            if (autoplayTimer) clearInterval(autoplayTimer);
        }

        // ── Listeners ───────────────────────────────────────────────────────
        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                prev();
                startAutoplay();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                next();
                startAutoplay();
            });
        }

        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                currentIdx = i;
                goTo(currentIdx, false);
                startAutoplay();
            });
        });

        // ── Swipe / Drag (touch + mouse) ─────────────────────────────────────
        function onDragStart(x) {
            isDragging = true;
            dragStartX = x;
            dragCurrentX = x;
            wrapper.classList.add('is-dragging');
            stopAutoplay();
        }

        function onDragMove(x) {
            if (!isDragging) return;
            dragCurrentX = x;

            if (!isFadeFlip) {
                var diff = dragStartX - dragCurrentX;
                var offset = getOffset(currentIdx) + diff;
                track.style.transform = 'translateX(-' + offset + 'px)';
            }
        }

        function onDragEnd() {
            if (!isDragging) return;
            isDragging = false;
            wrapper.classList.remove('is-dragging');

            var diff = dragStartX - dragCurrentX;

            if (Math.abs(diff) > 50) {
                if (diff > 0) {
                    next();
                } else {
                    prev();
                }
            } else {
                goTo(currentIdx, false);
            }
            startAutoplay();
        }

        // Touch
        wrapper.addEventListener('touchstart', function (e) {
            onDragStart(e.touches[0].clientX);
        }, { passive: true });

        wrapper.addEventListener('touchmove', function (e) {
            onDragMove(e.touches[0].clientX);
        }, { passive: true });

        wrapper.addEventListener('touchend', onDragEnd);

        // Mouse
        wrapper.addEventListener('mousedown', function (e) {
            onDragStart(e.clientX);
        });

        document.addEventListener('mousemove', function (e) {
            onDragMove(e.clientX);
        });

        document.addEventListener('mouseup', onDragEnd);

        // ── Pausa en hover ──────────────────────────────────────────────────
        wrapper.addEventListener('mouseenter', stopAutoplay);
        wrapper.addEventListener('mouseleave', startAutoplay);

        // ── Teclado (accesibilidad) ──────────────────────────────────────────
        wrapper.setAttribute('tabindex', '0');
        wrapper.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { prev(); startAutoplay(); }
            if (e.key === 'ArrowRight') { next(); startAutoplay(); }
        });

        // ── Resize ──────────────────────────────────────────────────────────
        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                setupSlides();
                goTo(currentIdx, true);
            }, 200);
        });

        // ── Init ─────────────────────────────────────────────────────────────
        setupSlides();
        goTo(0, true);
        startAutoplay();
    }

    // ── Inicializar todos los carruseles de la página ──────────────────────────
    document.addEventListener('DOMContentLoaded', function () {
        var wrappers = document.querySelectorAll('.tbl-carousel-wrapper[data-tbl-carousel]');
        wrappers.forEach(function (wrapper) {
            initCarousel(wrapper);
        });
    });

})();
