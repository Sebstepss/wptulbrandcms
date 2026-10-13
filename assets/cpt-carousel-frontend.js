/**
 * TulBrand CMS — CPT Carousel Frontend Script
 * Slider/carousel ligero sin dependencias externas.
 */
(function () {
    'use strict';

    function initCarousel(wrap) {
        var track = wrap.querySelector('.tbl-carousel-track');
        var dotsWrap = wrap.querySelector('.tbl-carousel-dots');
        var prevBtn = wrap.querySelector('.tbl-prev');
        var nextBtn = wrap.querySelector('.tbl-next');
        var slides = Array.prototype.slice.call(track.querySelectorAll('.tbl-carousel-slide'));
        var navStyle = wrap.dataset.navstyle || 'dots';
        var autoPlay = wrap.dataset.autoplay === 'true';
        var speed = parseInt(wrap.dataset.speed, 10) || 4000;
        var totalSlides = slides.length;
        var current = 0;
        var autoTimer = null;
        var startX = 0;
        var isDragging = false;

        if (totalSlides === 0) return;

        // Calcular visible slides según breakpoints
        function getVisible() {
            var vDesktop = parseInt(wrap.dataset.visible, 10) || 3;
            var vMd = parseInt(wrap.dataset.visibleMd, 10) || 2;
            var vSm = parseInt(wrap.dataset.visibleSm, 10) || 1;
            var w = wrap.offsetWidth;
            if (w <= 600) return vSm;
            if (w <= 1024) return vMd;
            return vDesktop;
        }

        function getGap() {
            var style = getComputedStyle(wrap);
            return parseInt(style.getPropertyValue('--tbl-gap'), 10) || 24;
        }

        function setSlideWidths() {
            var visible = getVisible();
            var gap = getGap();
            var trackW = wrap.querySelector('.tbl-carousel-track-wrap').offsetWidth;
            var slideW = (trackW - gap * (visible - 1)) / visible;
            slides.forEach(function (s) {
                s.style.width = slideW + 'px';
                s.style.marginRight = gap + 'px';
            });
        }

        function getSlideStep() {
            if (slides.length === 0) return 0;
            var gap = getGap();
            return slides[0].offsetWidth + gap;
        }

        function getMaxIndex() {
            var visible = getVisible();
            return Math.max(0, totalSlides - visible);
        }

        function goTo(index, animate) {
            var max = getMaxIndex();
            current = Math.max(0, Math.min(index, max));
            var step = getSlideStep();
            var offset = current * step;
            if (animate !== false) {
                track.style.transition = 'transform 0.45s cubic-bezier(0.25,0.46,0.45,0.94)';
            } else {
                track.style.transition = 'none';
            }
            track.style.transform = 'translateX(-' + offset + 'px)';
            updateDots();
        }

        function next() { goTo(current + 1); }
        function prev() { goTo(current - 1); }

        // Dots
        function buildDots() {
            if (!dotsWrap) return;
            dotsWrap.innerHTML = '';
            var max = getMaxIndex();
            for (var i = 0; i <= max; i++) {
                var dot = document.createElement('button');
                dot.className = 'tbl-carousel-dot';
                dot.setAttribute('aria-label', 'Ir a slide ' + (i + 1));
                (function (idx) {
                    dot.addEventListener('click', function () { goTo(idx); });
                })(i);
                dotsWrap.appendChild(dot);
            }
            updateDots();
        }

        function updateDots() {
            if (!dotsWrap) return;
            var dots = dotsWrap.querySelectorAll('.tbl-carousel-dot');
            dots.forEach(function (d, i) {
                d.classList.toggle('active', i === current);
            });
        }

        // Autoplay
        function startAuto() {
            if (!autoPlay) return;
            stopAuto();
            autoTimer = setInterval(function () {
                if (current >= getMaxIndex()) {
                    goTo(0);
                } else {
                    next();
                }
            }, speed);
        }
        function stopAuto() {
            if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
        }

        // Arrows
        if (prevBtn) prevBtn.addEventListener('click', function () { prev(); startAuto(); });
        if (nextBtn) nextBtn.addEventListener('click', function () { next(); startAuto(); });

        // Touch / drag
        track.addEventListener('touchstart', function (e) {
            startX = e.touches[0].clientX;
            isDragging = true;
            stopAuto();
        }, { passive: true });
        track.addEventListener('touchend', function (e) {
            if (!isDragging) return;
            var diff = startX - e.changedTouches[0].clientX;
            if (Math.abs(diff) > 40) { diff > 0 ? next() : prev(); }
            isDragging = false;
            startAuto();
        }, { passive: true });
        track.addEventListener('mousedown', function (e) {
            startX = e.clientX;
            isDragging = true;
            stopAuto();
        });
        document.addEventListener('mouseup', function (e) {
            if (!isDragging) return;
            var diff = startX - e.clientX;
            if (Math.abs(diff) > 40) { diff > 0 ? next() : prev(); }
            isDragging = false;
            startAuto();
        });

        // Init
        function init() {
            setSlideWidths();
            buildDots();
            goTo(0, false);
            startAuto();
        }

        // Resize
        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                setSlideWidths();
                buildDots();
                goTo(Math.min(current, getMaxIndex()), false);
            }, 150);
        });

        // Pause on hover
        wrap.addEventListener('mouseenter', function () { stopAuto(); });
        wrap.addEventListener('mouseleave', function () { startAuto(); });

        init();
    }

    function initAll() {
        var wraps = document.querySelectorAll('.tbl-cpt-carousel-wrap');
        wraps.forEach(function (w) { initCarousel(w); });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
