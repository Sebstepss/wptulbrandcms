/**
 * TulBrand CMS – Google Reviews – Frontend JavaScript
 * Carrusel de reseñas + "Leer más" modal
 */
(function () {
    'use strict';

    /* ── Inicializar todos los carruseles de reseñas ─────────── */
    function initAll() {
        document.querySelectorAll('.tbl-gr-wrapper').forEach(function (wrapper) {
            initCarousel(wrapper);
        });
        initReadMore();
    }

    /* ── Carrusel ──────────────────────────────────────────────── */
    function initCarousel(wrapper) {
        var carousel = wrapper.querySelector('.tbl-gr-carousel');
        var track = wrapper.querySelector('.tbl-gr-track');
        var cards = Array.prototype.slice.call(wrapper.querySelectorAll('.tbl-gr-card'));
        var prevBtn = wrapper.querySelector('.tbl-gr-prev');
        var nextBtn = wrapper.querySelector('.tbl-gr-next');
        var dots = Array.prototype.slice.call(wrapper.querySelectorAll('.tbl-gr-dot'));

        if (!track || cards.length === 0) return;

        var autoplay = wrapper.dataset.autoplay === 'true';
        var delay = parseInt(wrapper.dataset.delay) || 4000;
        var currentIdx = 0;
        var total = cards.length;
        var cardWidth = 0;
        var gap = 16;
        var timer = null;
        var isDragging = false;
        var dragStartX = 0;
        var dragCurrentX = 0;

        /* Calcular ancho de la primera tarjeta */
        function calcWidth() {
            cardWidth = cards[0].offsetWidth;
        }

        /* Ir a índice */
        function goTo(idx, instant) {
            currentIdx = Math.max(0, Math.min(idx, total - 1));

            var offset = currentIdx * (cardWidth + gap);

            if (instant) {
                track.style.transition = 'none';
            }
            track.style.transform = 'translateX(-' + offset + 'px)';
            if (instant) {
                track.getBoundingClientRect(); // force reflow
                track.style.transition = '';
            }

            // Dots
            dots.forEach(function (d, i) {
                d.classList.toggle('active', i === currentIdx);
            });

            // Flechas
            if (prevBtn) prevBtn.style.opacity = currentIdx === 0 ? '0.4' : '1';
            if (nextBtn) nextBtn.style.opacity = currentIdx === total - 1 ? '0.4' : '1';
        }

        function next() {
            var nextIdx = currentIdx + 1;
            if (nextIdx >= total) nextIdx = 0;
            goTo(nextIdx, false);
        }

        function prev() {
            var prevIdx = currentIdx - 1;
            if (prevIdx < 0) prevIdx = total - 1;
            goTo(prevIdx, false);
        }

        /* Autoplay */
        function startAuto() {
            if (!autoplay) return;
            stopAuto();
            timer = setInterval(next, delay);
        }

        function stopAuto() {
            if (timer) clearInterval(timer);
        }

        /* Listeners flechas */
        if (prevBtn) {
            prevBtn.addEventListener('click', function () { prev(); startAuto(); });
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', function () { next(); startAuto(); });
        }

        /* Listeners dots */
        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () { goTo(i, false); startAuto(); });
        });

        /* Drag / Swipe */
        function onStart(x) {
            isDragging = true;
            dragStartX = x;
            dragCurrentX = x;
            carousel.classList.add('is-dragging');
            stopAuto();
        }

        function onMove(x) {
            if (!isDragging) return;
            dragCurrentX = x;
            var diff = dragStartX - dragCurrentX;
            var offset = currentIdx * (cardWidth + gap) + diff;
            track.style.transform = 'translateX(-' + offset + 'px)';
        }

        function onEnd() {
            if (!isDragging) return;
            isDragging = false;
            carousel.classList.remove('is-dragging');
            var diff = dragStartX - dragCurrentX;
            if (diff > 60) { next(); }
            else if (diff < -60) { prev(); }
            else { goTo(currentIdx, false); }
            startAuto();
        }

        /* Touch */
        carousel.addEventListener('touchstart', function (e) { onStart(e.touches[0].clientX); }, { passive: true });
        carousel.addEventListener('touchmove', function (e) { onMove(e.touches[0].clientX); }, { passive: true });
        carousel.addEventListener('touchend', onEnd);

        /* Mouse */
        carousel.addEventListener('mousedown', function (e) { onStart(e.clientX); });
        document.addEventListener('mousemove', function (e) { if (isDragging) onMove(e.clientX); });
        document.addEventListener('mouseup', onEnd);

        /* Pausa en hover */
        wrapper.addEventListener('mouseenter', stopAuto);
        wrapper.addEventListener('mouseleave', startAuto);

        /* Teclado */
        wrapper.setAttribute('tabindex', '0');
        wrapper.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { prev(); startAuto(); }
            if (e.key === 'ArrowRight') { next(); startAuto(); }
        });

        /* Resize */
        var resizeTimer;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                calcWidth();
                goTo(currentIdx, true);
            }, 200);
        });

        /* Init */
        calcWidth();
        goTo(0, true);
        startAuto();
    }

    /* ── Modal "Leer más" ──────────────────────────────────────── */
    function initReadMore() {
        document.querySelectorAll('.tbl-gr-read-more').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var p = btn.closest('.tbl-gr-review-text');
                var full = p ? p.dataset.full : '';
                if (!full) return;

                var card = btn.closest('.tbl-gr-card');
                var name = card ? (card.querySelector('.tbl-gr-author-name') || {}).textContent : '';
                var ratingDiv = card ? card.querySelector('.tbl-gr-card-stars') : null;

                openModal(name, full, ratingDiv);
            });
        });
    }

    function openModal(name, text, ratingEl) {
        var backdrop = document.createElement('div');
        backdrop.className = 'tbl-gr-modal-backdrop';

        var modal = document.createElement('div');
        modal.className = 'tbl-gr-modal';

        var closeBtn = document.createElement('button');
        closeBtn.className = 'tbl-gr-modal-close';
        closeBtn.innerHTML = '✕';
        closeBtn.setAttribute('aria-label', 'Cerrar');

        var title = document.createElement('h3');
        title.textContent = name || 'Reseña';
        title.style.cssText = 'margin:0 0 12px;font-size:16px;';

        var stars = '';
        if (ratingEl) {
            stars = ratingEl.innerHTML;
        }

        var starsDiv = document.createElement('div');
        starsDiv.innerHTML = stars;
        starsDiv.style.marginBottom = '14px';

        var p = document.createElement('p');
        p.textContent = text;
        p.style.cssText = 'margin:0;font-size:14px;line-height:1.7;color:#333;white-space:pre-wrap;';

        modal.appendChild(closeBtn);
        modal.appendChild(title);
        modal.appendChild(starsDiv);
        modal.appendChild(p);
        document.body.appendChild(backdrop);
        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';

        function close() {
            backdrop.remove();
            modal.remove();
            document.body.style.overflow = '';
        }

        closeBtn.addEventListener('click', close);
        backdrop.addEventListener('click', close);
        document.addEventListener('keydown', function keyHandler(e) {
            if (e.key === 'Escape') { close(); document.removeEventListener('keydown', keyHandler); }
        });
    }

    /* ── Entry point ───────────────────────────────────────────── */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

})();
