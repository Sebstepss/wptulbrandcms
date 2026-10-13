document.addEventListener('DOMContentLoaded', function () {

    // 1. Blocks in popup mode
    const popups = document.querySelectorAll('.tbl-popup-mode');
    popups.forEach(function (popup) {
        const triggerSelector = popup.getAttribute('data-tbl-trigger');
        const closeClass = popup.getAttribute('data-tbl-close');

        if (triggerSelector) {
            const triggers = document.querySelectorAll(triggerSelector);
            triggers.forEach(function (trigger) {
                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    popup.classList.add('show-popup');
                    document.body.classList.add('tbl-popup-active');
                });
            });
        }

        if (closeClass) {
            popup.addEventListener('click', function (e) {
                const exactClass = closeClass.replace('.', '');
                if (e.target.closest('.' + exactClass)) {
                    e.preventDefault();
                    popup.classList.remove('show-popup');
                    document.body.classList.remove('tbl-popup-active');
                }
            });
        }

        popup.addEventListener('click', function (e) {
            if (e.target === popup) {
                popup.classList.remove('show-popup');
                document.body.classList.remove('tbl-popup-active');
            }
        });
    });

    // 2. Blocks in hidden mode (shown by a trigger)
    const hiddens = document.querySelectorAll('.tbl-hidden-mode');
    hiddens.forEach(function (hiddenBlock) {
        const triggerSelector = hiddenBlock.getAttribute('data-tbl-trigger');
        if (triggerSelector) {
            const triggers = document.querySelectorAll(triggerSelector);
            triggers.forEach(function (trigger) {
                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    hiddenBlock.classList.toggle('is-active');
                    hiddenBlock.classList.toggle('hidden', !hiddenBlock.classList.contains('is-active'));
                });
            });
        }
    });

    // 3. Blocks in toggle mode (the block itself acts as a button)
    const toggles = document.querySelectorAll('.tbl-toggle-mode');
    toggles.forEach(function (toggleBlock) {
        const targetSelector = toggleBlock.getAttribute('data-tbl-trigger');
        if (targetSelector) {
            toggleBlock.style.cursor = 'pointer';
            toggleBlock.addEventListener('click', function (e) {
                const link = e.target.closest('a');
                if (link && link.getAttribute('href') && link.getAttribute('href') !== '#') return;

                e.preventDefault();
                const targets = document.querySelectorAll(targetSelector);
                targets.forEach(function (target) {
                    target.classList.toggle('is-active');
                    if (target.style.display === 'none') {
                        target.style.display = 'block';
                    } else if (target.style.display === 'block') {
                        target.style.display = 'none';
                    } else if (!target.classList.contains('tbl-hidden-mode')) {
                        target.classList.toggle('hidden');
                    }
                });
            });
        }
    });

    // 4. Schedule-based visibility
    (function () {
        var scheduled = document.querySelectorAll('[data-tbl-schedule]');
        if (!scheduled.length) return;

        // Returns a Date object whose y/m/d/h/min fields reflect the WP timezone.
        function getWpDate() {
            var now = new Date();
            var tz  = window.tblVis && window.tblVis.timezone;

            if (tz) {
                try {
                    // en-CA gives YYYY-MM-DD, en-GB gives HH:MM:SS in 24h
                    var dateStr = now.toLocaleDateString('en-CA', { timeZone: tz });
                    var timeStr = now.toLocaleTimeString('en-GB', { timeZone: tz, hour12: false });
                    var d = dateStr.split('-');
                    var t = timeStr.split(':');
                    return new Date(
                        parseInt(d[0]), parseInt(d[1]) - 1, parseInt(d[2]),
                        parseInt(t[0]), parseInt(t[1]), parseInt(t[2] || 0)
                    );
                } catch (_e) { /* fall through to offset fallback */ }
            }

            // Fallback: shift UTC by the offset in minutes provided by PHP
            var offsetMs = ((window.tblVis && window.tblVis.offsetMinutes) || 0) * 60000;
            var utcMs    = now.getTime() + now.getTimezoneOffset() * 60000;
            return new Date(utcMs + offsetMs);
        }

        function toMinutes(hhmm) {
            var p = (hhmm || '00:00').split(':');
            return parseInt(p[0] || 0) * 60 + parseInt(p[1] || 0);
        }

        // Handles ranges that cross midnight (e.g. 22:00 – 06:00)
        function inTimeRange(start, end, nowMin) {
            var s = toMinutes(start), e = toMinutes(end);
            return s <= e ? (nowMin >= s && nowMin < e) : (nowMin >= s || nowMin < e);
        }

        function isActive(s, wp) {
            var nowMin = wp.getHours() * 60 + wp.getMinutes();
            var wday   = wp.getDay();               // 0 = Sunday
            var mday   = wp.getDate();              // 1-31
            var month  = wp.getMonth() + 1;         // 1-12
            var year   = wp.getFullYear();

            function pad(n) { return String(n).padStart(2, '0'); }

            switch (s.recurrence) {
                case 'daily':
                    return inTimeRange(s.timeStart, s.timeEnd, nowMin);

                case 'weekly':
                    return (s.days || []).indexOf(wday) !== -1
                        && inTimeRange(s.timeStart, s.timeEnd, nowMin);

                case 'monthly':
                    return mday === (s.dayOfMonth || 1)
                        && inTimeRange(s.timeStart, s.timeEnd, nowMin);

                case 'yearly':
                    return month === (s.month || 1)
                        && mday  === (s.dayOfMonth || 1)
                        && inTimeRange(s.timeStart, s.timeEnd, nowMin);

                case 'once':
                    if (!s.dateTimeStart || !s.dateTimeEnd) return false;
                    // Compare as ISO strings (both in WP timezone)
                    var nowStr = year + '-' + pad(month) + '-' + pad(mday)
                               + 'T' + pad(wp.getHours()) + ':' + pad(wp.getMinutes());
                    return nowStr >= s.dateTimeStart && nowStr < s.dateTimeEnd;

                default:
                    return false;
            }
        }

        function evaluate() {
            var wp = getWpDate();
            scheduled.forEach(function (el) {
                try {
                    var s      = JSON.parse(el.getAttribute('data-tbl-schedule'));
                    var active = isActive(s, wp);
                    // 'show' → visible during period (hidden otherwise)
                    // 'hide' → hidden during period (visible otherwise)
                    el.classList.toggle('tbl-schedule-hidden', s.mode === 'show' ? !active : active);
                } catch (_e) {}
            });
        }

        evaluate();
        setInterval(evaluate, 60000); // re-check every minute
    })();

});
