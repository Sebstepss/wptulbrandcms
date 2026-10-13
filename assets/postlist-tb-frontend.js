(function () {
    'use strict';

    function initCarousel(el) {
        var track    = el.querySelector('.pltb-carousel-track');
        var slides   = el.querySelectorAll('.pltb-carousel-slide');
        var prevBtn  = el.querySelector('.pltb-carousel-prev');
        var nextBtn  = el.querySelector('.pltb-carousel-next');
        var dotsWrap = el.querySelector('.pltb-carousel-dots');

        if (!track || slides.length === 0) return;

        var total    = slides.length;
        var autoplay = parseInt(el.dataset.pltbAutoplay, 10) || 0;
        var timer    = null;

        function getPerView() {
            var w  = el.offsetWidth;
            var raw = parseInt(el.dataset.pltbPerView, 10) || 3;
            if (w < 640) return 1;
            if (w < 1024) return Math.min(2, raw);
            return raw;
        }

        var perView  = getPerView();
        var pages    = Math.ceil(total / perView);
        var current  = 0;
        var dots     = [];

        // Set CSS var so CSS calc works
        el.style.setProperty('--pltb-per-view', perView);

        // Build dots
        for (var i = 0; i < pages; i++) {
            var dot = document.createElement('button');
            dot.className = 'pltb-carousel-dot' + (i === 0 ? ' pltb-dot-active' : '');
            dot.setAttribute('aria-label', 'Página ' + (i + 1));
            dotsWrap.appendChild(dot);
            dots.push(dot);
            (function (idx) {
                dot.addEventListener('click', function () { goTo(idx); });
            })(i);
        }

        function goTo(page) {
            current = Math.max(0, Math.min(page, pages - 1));
            var slideIdx = current * perView;
            var pct      = (slideIdx / total) * 100;
            track.style.transform = 'translateX(-' + pct + '%)';
            dots.forEach(function (d, di) {
                d.classList.toggle('pltb-dot-active', di === current);
            });
            if (prevBtn) prevBtn.style.opacity = current === 0 ? '0.35' : '1';
            if (nextBtn) nextBtn.style.opacity = current === pages - 1 ? '0.35' : '1';
        }

        if (prevBtn) prevBtn.addEventListener('click', function () { stopAuto(); goTo(current - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { stopAuto(); goTo(current + 1); });

        // Swipe support
        var startX = 0;
        track.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
        track.addEventListener('touchend',   function (e) {
            var diff = startX - e.changedTouches[0].clientX;
            if (Math.abs(diff) > 40) {
                stopAuto();
                goTo(diff > 0 ? current + 1 : current - 1);
            }
        }, { passive: true });

        // Autoplay
        function startAuto() {
            if (!autoplay) return;
            timer = setInterval(function () {
                goTo(current + 1 < pages ? current + 1 : 0);
            }, autoplay);
        }

        function stopAuto() {
            clearInterval(timer);
        }

        // Recalculate on resize
        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                var newPer = getPerView();
                if (newPer === perView) return;
                perView = newPer;
                pages   = Math.ceil(total / perView);
                el.style.setProperty('--pltb-per-view', perView);
                // Rebuild dots
                dotsWrap.innerHTML = '';
                dots = [];
                for (var j = 0; j < pages; j++) {
                    var d2 = document.createElement('button');
                    d2.className = 'pltb-carousel-dot';
                    d2.setAttribute('aria-label', 'Página ' + (j + 1));
                    dotsWrap.appendChild(d2);
                    dots.push(d2);
                    (function (idx) {
                        d2.addEventListener('click', function () { goTo(idx); });
                    })(j);
                }
                goTo(Math.min(current, pages - 1));
            }, 150);
        });

        goTo(0);
        startAuto();
    }

    function initAll() {
        document.querySelectorAll('.pltb-carousel[data-pltb-per-view]').forEach(initCarousel);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

})();
