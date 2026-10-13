(function () {
    'use strict';

    function initAll() {
        document.querySelectorAll('.tbl-da-wrapper').forEach(function (wrapper) {
            var raw = wrapper.getAttribute('data-tbl-da');
            if (!raw) return;

            var cfg;
            try { cfg = JSON.parse(raw); } catch (e) { return; }

            if (cfg.preset === 'circular') initCircular(wrapper, cfg);
            if (cfg.preset === 'cards')    initCards(wrapper, cfg);
            // Ticker is handled entirely by CSS
        });
    }

    /* ── Circular ──────────────────────────────────────────────────── */
    function initCircular(wrapper, cfg) {
        var orbit = wrapper.querySelector('.tbl-da-orbit');
        if (!orbit) return;

        var items = Array.from(orbit.querySelectorAll(':scope > .tbl-da-item'));
        var n     = items.length;
        if (n === 0) return;

        var size   = Math.min(wrapper.offsetWidth, wrapper.offsetHeight) || 300;
        var radius = size * 0.38;
        var speed  = cfg.speed || 30;
        var loop   = cfg.loop !== false ? 'infinite' : '1';

        // Size the orbit container so its center aligns with the wrapper center
        orbit.style.width  = size + 'px';
        orbit.style.height = size + 'px';

        var step = (2 * Math.PI) / n;

        items.forEach(function (item, i) {
            var angle = step * i - Math.PI / 2; // start from top
            var x     = Math.cos(angle) * radius;
            var y     = Math.sin(angle) * radius;

            // Offset so the item's own center sits on the orbit point
            item.style.marginLeft = '-50%';
            item.style.marginTop  = '-50%';

            // Initial position transform + continuous counter-rotation to keep text upright
            item.style.animation = 'none';

            // We use two nested transforms via a wrapper technique:
            // the item's base translate comes from the orbit's rotation automatically,
            // but we must counter-rotate each item individually.
            item.style.transform = 'translate(' + x + 'px, ' + y + 'px)';
            item.style.animation =
                'tbl-da-orbit-spin-reverse ' + speed + 's linear ' + loop;
            item.style.animationDelay = '0s';
        });

        orbit.style.animation =
            'tbl-da-orbit-spin ' + speed + 's linear ' + loop;
    }

    /* ── Cards ─────────────────────────────────────────────────────── */
    function initCards(wrapper, cfg) {
        var deck  = wrapper.querySelector('.tbl-da-cards');
        if (!deck) return;

        var items = Array.from(deck.querySelectorAll(':scope > .tbl-da-item'));
        if (items.length === 0) return;

        var speed    = cfg.speed  || 30;
        var loop     = cfg.loop !== false;
        var interval = Math.max(1000, (speed * 1000) / items.length);
        var current  = 0;

        // Set deck height to the height of the tallest item
        function calibrate() {
            var maxH = 0;
            items.forEach(function (item) {
                item.classList.add('tbl-da-active');
                var h = item.offsetHeight;
                if (h > maxH) maxH = h;
                item.classList.remove('tbl-da-active');
            });
            deck.style.height = maxH + 'px';
        }

        calibrate();
        show(0);

        if (loop || items.length > 1) {
            setInterval(function () {
                current = (current + 1) % items.length;
                if (!loop && current === 0) return;
                show(current);
            }, interval);
        }

        function show(index) {
            items.forEach(function (item, i) {
                item.classList.toggle('tbl-da-active', i === index);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
