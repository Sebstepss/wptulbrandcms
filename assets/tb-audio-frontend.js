(function () {
    'use strict';

    function fmt(s) {
        if (!isFinite(s) || isNaN(s)) return '0:00';
        var m = Math.floor(s / 60), sec = Math.floor(s % 60);
        return m + ':' + (sec < 10 ? '0' : '') + sec;
    }

    function svgPlay()       { return '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="44%" height="44%"><path d="M8 5v14l11-7z"/></svg>'; }
    function svgPause()      { return '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="44%" height="44%"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>'; }
    function svgNote()       { return '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="14" height="14"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>'; }
    function svgList()       { return '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor"><path d="M3 13h2v-2H3v2zm0 4h2v-2H3v2zm0-8h2V7H3v2zm4 4h14v-2H7v2zm0 4h14v-2H7v2zM7 7v2h14V7H7z"/></svg>'; }
    function svgChevronUp()  { return '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor"><path d="M7.41 15.41L12 10.83l4.59 4.58L18 14l-6-6-6 6z"/></svg>'; }

    function esc(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ── Persistencia ───────────────────────────────────────────────
    function stateKey(idx) { return 'tba_' + window.location.pathname + '__' + idx; }
    function loadState(key)       { try { return JSON.parse(localStorage.getItem(key)); } catch(e) { return null; } }
    function saveState(key, data) { try { localStorage.setItem(key, JSON.stringify(data)); } catch(e) {} }
    function clearState(key)      { try { localStorage.removeItem(key); } catch(e) {} }

    // Seek solo para archivos con duración finita (no streams en vivo)
    function seekTo(audio, time) {
        if (!time || time <= 0) return;
        function doSeek() {
            if (isFinite(audio.duration) && audio.duration > 0) {
                audio.currentTime = Math.min(time, audio.duration - 0.1);
            }
            // Si duration es Infinity (stream en vivo) → no hacer seek
        }
        if (audio.readyState >= 1) { doSeek(); }
        else {
            audio.addEventListener('loadedmetadata', function h() {
                audio.removeEventListener('loadedmetadata', h);
                doSeek();
            });
        }
    }

    // ── Autoplay: intenta play, si el navegador lo bloquea muestra CTA ─
    // Chrome/Firefox/Safari bloquean audio.play() sin interacción previa.
    // La única solución real es un clic del usuario.
    function attemptAutoplay(audio, playerEl, onPlaying) {
        audio.muted = false;
        audio.play()
            .then(function () {
                onPlaying();
            })
            .catch(function (err) {
                // NotAllowedError = política de autoplay del navegador
                // Mostramos CTA para que el usuario haga clic una vez
                showPlayCTA(playerEl, audio, onPlaying);
            });
    }

    // Overlay "Toca para escuchar" — un clic lo inicia con sonido real
    function showPlayCTA(playerEl, audio, onPlaying) {
        if (playerEl.querySelector('.tba-play-cta')) return;

        var cta = document.createElement('div');
        cta.className = 'tba-play-cta';
        cta.innerHTML =
            '<div class="tba-cta-inner">'
            + '<div class="tba-cta-btn">'
            + '<svg viewBox="0 0 24 24" fill="white" width="50%" height="50%"><path d="M8 5v14l11-7z"/></svg>'
            + '</div>'
            + '<span class="tba-cta-label">Toca para escuchar</span>'
            + '</div>';

        var cs = window.getComputedStyle(playerEl);
        if (cs.position === 'static') playerEl.style.position = 'relative';
        playerEl.appendChild(cta);

        cta.addEventListener('click', function () {
            cta.remove();
            audio.muted = false;
            audio.play()
                .then(function () { onPlaying(); })
                .catch(function (e) { console.error('[TBA] clic play bloqueado:', e.message); });
        });
    }

    // ── CIRCLE ─────────────────────────────────────────────────────
    function initCircle(el, cfg, key) {
        if (!cfg.audioUrl) return;

        var audio  = new Audio(cfg.audioUrl);
        audio.loop = cfg.loop;

        var btn = document.createElement('div');
        btn.className = 'tba-circle-btn';
        btn.innerHTML = svgPlay();
        el.appendChild(btn);

        function setIcon(p) { btn.innerHTML = p ? svgPause() : svgPlay(); }

        var saveTimer = null;
        function schedSave() {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(function () {
                saveState(key, { time: audio.currentTime, playing: !audio.paused });
            }, 3000);
        }

        btn.addEventListener('click', function () {
            var cta = el.querySelector('.tba-play-cta');
            if (cta) { cta.click(); return; }
            if (audio.paused) {
                audio.muted = false;
                audio.play().then(function () { setIcon(true); }).catch(function () {});
            } else {
                audio.pause(); setIcon(false);
                saveState(key, { time: audio.currentTime, playing: false });
            }
        });

        audio.addEventListener('timeupdate', function () { schedSave(); });
        audio.addEventListener('pause',      function () { saveState(key, { time: audio.currentTime, playing: false }); });
        audio.addEventListener('ended',      function () { setIcon(false); clearState(key); });

        var state = loadState(key);
        if (state) { seekTo(audio, state.time); }
        if (cfg.autoplay || (state && state.playing)) {
            attemptAutoplay(audio, el, function () { setIcon(true); });
        }
    }

    // ── PLAYER ─────────────────────────────────────────────────────
    function initPlayer(el, cfg, key) {
        if (!cfg.audioUrl) return;

        var audio  = new Audio(cfg.audioUrl);
        audio.loop = cfg.loop;

        var html = '<div class="tba-player-btn">' + svgPlay() + '</div>';
        html += '<div class="tba-player-info">';
        if (cfg.title)  html += '<div class="tba-track-title">'  + esc(cfg.title)  + '</div>';
        if (cfg.artist) html += '<div class="tba-track-artist">' + esc(cfg.artist) + '</div>';
        html += '<div class="tba-progress-wrap"><div class="tba-progress-fill"></div></div>';
        html += '<div class="tba-time-row"><span class="tba-time-cur">0:00</span><span class="tba-time-tot">0:00</span></div>';
        html += '</div>';
        el.innerHTML = html;

        var playBtn = el.querySelector('.tba-player-btn');
        var fill    = el.querySelector('.tba-progress-fill');
        var bar     = el.querySelector('.tba-progress-wrap');
        var timeCur = el.querySelector('.tba-time-cur');
        var timeTot = el.querySelector('.tba-time-tot');

        function setIcon(p) { playBtn.innerHTML = p ? svgPause() : svgPlay(); }

        var saveTimer = null;
        function schedSave() {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(function () {
                saveState(key, { time: audio.currentTime, playing: !audio.paused });
            }, 3000);
        }

        playBtn.addEventListener('click', function () {
            var cta = el.querySelector('.tba-play-cta');
            if (cta) { cta.click(); return; }
            if (audio.paused) {
                audio.muted = false;
                audio.play().then(function () { setIcon(true); }).catch(function () {});
            } else {
                audio.pause(); setIcon(false);
                saveState(key, { time: audio.currentTime, playing: false });
            }
        });

        audio.addEventListener('timeupdate', function () {
            if (!audio.duration || !isFinite(audio.duration)) return;
            fill.style.width    = ((audio.currentTime / audio.duration) * 100) + '%';
            timeCur.textContent = fmt(audio.currentTime);
            schedSave();
        });
        audio.addEventListener('loadedmetadata', function () {
            timeTot.textContent = isFinite(audio.duration) ? fmt(audio.duration) : '∞';
        });
        audio.addEventListener('pause', function () { saveState(key, { time: audio.currentTime, playing: false }); });
        audio.addEventListener('ended', function () { setIcon(false); clearState(key); });

        bar.addEventListener('click', function (e) {
            if (!audio.duration || !isFinite(audio.duration)) return;
            var rect = bar.getBoundingClientRect();
            audio.currentTime = ((e.clientX - rect.left) / rect.width) * audio.duration;
        });

        var state = loadState(key);
        if (state) { seekTo(audio, state.time); }
        if (cfg.autoplay || (state && state.playing)) {
            attemptAutoplay(audio, el, function () { setIcon(true); });
        }
    }

    // ── PLAYLIST ───────────────────────────────────────────────────
    function initPlaylist(el, cfg, key) {
        var tracks = cfg.tracks || [];
        if (tracks.length === 0) return;

        var current = 0;
        var audio   = new Audio();

        function buildHTML() {
            var t0 = tracks[0];
            var h  = '<div class="tba-playlist-header"><div class="tba-player-btn">' + svgPlay() + '</div>';
            h += '<div class="tba-playlist-now"><div class="tba-track-title">' + esc(t0.title || 'Track 1') + '</div>';
            if (t0.artist) h += '<div class="tba-track-artist">' + esc(t0.artist) + '</div>';
            h += '</div></div>';
            h += '<div class="tba-playlist-progress"><div class="tba-progress-wrap"><div class="tba-progress-fill"></div></div>';
            h += '<div class="tba-time-row"><span class="tba-time-cur">0:00</span><span class="tba-time-tot">0:00</span></div></div>';
            h += '<ul class="tba-playlist-tracks">';
            tracks.forEach(function (t, i) {
                h += '<li class="tba-playlist-track' + (i === 0 ? ' tba-active' : '') + '" data-index="' + i + '">';
                h += '<span class="tba-track-num">' + (i === 0 ? svgNote() : (i + 1)) + '</span>';
                h += '<div class="tba-track-meta"><div class="tba-track-title">' + esc(t.title || 'Track ' + (i + 1)) + '</div>';
                if (t.artist) h += '<div class="tba-track-artist">' + esc(t.artist) + '</div>';
                h += '</div><span class="tba-track-dur">—</span></li>';
            });
            h += '</ul>';
            el.innerHTML = h;
        }

        buildHTML();

        var playBtn   = el.querySelector('.tba-player-btn');
        var fill      = el.querySelector('.tba-progress-fill');
        var bar       = el.querySelector('.tba-progress-wrap');
        var timeCur   = el.querySelector('.tba-time-cur');
        var timeTot   = el.querySelector('.tba-time-tot');
        var nowTitle  = el.querySelector('.tba-playlist-now .tba-track-title');
        var nowArtist = el.querySelector('.tba-playlist-now .tba-track-artist');
        var trackEls  = el.querySelectorAll('.tba-playlist-track');
        var durEls    = el.querySelectorAll('.tba-track-dur');

        function setIcon(p) { playBtn.innerHTML = p ? svgPause() : svgPlay(); }

        function updateTrackUI(i) {
            trackEls.forEach(function (row, idx) {
                row.classList.toggle('tba-active', idx === i);
                var numEl = row.querySelector('.tba-track-num');
                if (numEl) numEl.innerHTML = idx === i ? svgNote() : (idx + 1);
            });
        }

        function loadTrack(i, andPlay) {
            current = i;
            var t = tracks[i];
            if (!t || !t.url) return;
            audio.src = t.url; audio.load();
            if (nowTitle)  nowTitle.textContent = t.title || ('Track ' + (i + 1));
            if (nowArtist) { nowArtist.textContent = t.artist || ''; nowArtist.style.display = t.artist ? '' : 'none'; }
            updateTrackUI(i);
            fill.style.width = '0%'; timeCur.textContent = '0:00'; timeTot.textContent = '—';
            if (andPlay) { audio.play().then(function () { setIcon(true); }).catch(function () {}); }
        }

        var saveTimer = null;
        function schedSave() {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(function () {
                saveState(key, { track: current, time: audio.currentTime, playing: !audio.paused });
            }, 3000);
        }

        playBtn.addEventListener('click', function () {
            var cta = el.querySelector('.tba-play-cta');
            if (cta) { cta.click(); return; }
            if (audio.paused) {
                audio.muted = false;
                audio.play().then(function () { setIcon(true); }).catch(function () {});
            } else {
                audio.pause(); setIcon(false);
            }
        });

        trackEls.forEach(function (row) {
            row.addEventListener('click', function () { loadTrack(parseInt(row.dataset.index), true); });
        });

        audio.addEventListener('timeupdate', function () {
            if (!audio.duration || !isFinite(audio.duration)) return;
            fill.style.width    = ((audio.currentTime / audio.duration) * 100) + '%';
            timeCur.textContent = fmt(audio.currentTime);
            schedSave();
        });
        audio.addEventListener('loadedmetadata', function () {
            var d = isFinite(audio.duration) ? fmt(audio.duration) : '∞';
            timeTot.textContent = d;
            if (durEls[current]) durEls[current].textContent = d;
        });
        audio.addEventListener('pause',  function () { saveState(key, { track: current, time: audio.currentTime, playing: false }); });
        audio.addEventListener('ended',  function () {
            if (current + 1 < tracks.length) { loadTrack(current + 1, true); }
            else if (cfg.loop)               { loadTrack(0, true); }
            else                             { setIcon(false); clearState(key); }
        });

        bar.addEventListener('click', function (e) {
            if (!audio.duration || !isFinite(audio.duration)) return;
            var rect = bar.getBoundingClientRect();
            audio.currentTime = ((e.clientX - rect.left) / rect.width) * audio.duration;
        });

        var state = loadState(key);
        if (state) {
            loadTrack(state.track || 0, false);
            if (state.time > 0) {
                audio.addEventListener('canplay', function h() {
                    audio.removeEventListener('canplay', h);
                    if (isFinite(audio.duration)) audio.currentTime = state.time;
                });
            }
        } else {
            loadTrack(0, false);
        }
        if (cfg.autoplay || (state && state.playing)) {
            audio.addEventListener('canplay', function h() {
                audio.removeEventListener('canplay', h);
                attemptAutoplay(audio, el, function () { setIcon(true); });
            });
        }
    }

    // ── Sticky / Fixed Player ──────────────────────────────────────
    function initSticky(el, cfg) {
        var breakpoints = cfg.stickyBreakpoints || ['mobile'];

        var spacer = document.createElement('div');
        spacer.className = 'tba-sticky-spacer';
        el.parentNode.insertBefore(spacer, el.nextSibling);

        function isActive() {
            var w = window.innerWidth;
            return breakpoints.some(function (bp) {
                if (bp === 'mobile'  && w <= 767)              return true;
                if (bp === 'tablet'  && w >= 768 && w <= 1023) return true;
                if (bp === 'desktop' && w >= 1024)             return true;
                return false;
            });
        }

        function applySticky() {
            if (isActive()) {
                el.classList.add('tba-sticky-active');
                spacer.style.height  = el.offsetHeight + 'px';
                spacer.style.display = 'block';
            } else {
                el.classList.remove('tba-sticky-active');
                spacer.style.display = 'none';
                var tracks = el.querySelector('.tba-playlist-tracks');
                if (tracks) {
                    tracks.classList.remove('tba-sticky-open');
                    if (toggleBtn) {
                        toggleBtn.classList.remove('tba-sticky-toggle-open');
                        toggleBtn.innerHTML = svgList();
                        isOpen = false;
                    }
                }
            }
        }

        var toggleBtn = null;
        var isOpen    = false;

        if (cfg.preset === 'playlist') {
            var header    = el.querySelector('.tba-playlist-header');
            var trackList = el.querySelector('.tba-playlist-tracks');

            if (header && trackList) {
                toggleBtn = document.createElement('button');
                toggleBtn.className       = 'tba-playlist-sticky-toggle';
                toggleBtn.setAttribute('aria-label', 'Mostrar/ocultar lista');
                toggleBtn.innerHTML = svgList();
                header.appendChild(toggleBtn);

                toggleBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    isOpen = !isOpen;
                    trackList.classList.toggle('tba-sticky-open', isOpen);
                    toggleBtn.classList.toggle('tba-sticky-toggle-open', isOpen);
                    toggleBtn.innerHTML = isOpen ? svgChevronUp() : svgList();
                    // Update spacer after list animates
                    setTimeout(function () {
                        if (isActive()) spacer.style.height = el.offsetHeight + 'px';
                    }, 350);
                });

                document.addEventListener('click', function (e) {
                    if (isOpen && !el.contains(e.target)) {
                        isOpen = false;
                        trackList.classList.remove('tba-sticky-open');
                        toggleBtn.classList.remove('tba-sticky-toggle-open');
                        toggleBtn.innerHTML = svgList();
                    }
                });
            }
        }

        applySticky();
        window.addEventListener('resize', applySticky);
    }

    // ── Init ───────────────────────────────────────────────────────
    function initAll() {
        document.querySelectorAll('.tba-player[data-tba-config]').forEach(function (el, index) {
            var cfg;
            try { cfg = JSON.parse(el.dataset.tbaConfig); } catch (e) { return; }
            el.removeAttribute('data-tba-config');
            var key = stateKey(index);
            if (cfg.preset === 'circle')   initCircle(el, cfg, key);
            if (cfg.preset === 'player')   initPlayer(el, cfg, key);
            if (cfg.preset === 'playlist') initPlaylist(el, cfg, key);
            if (cfg.stickyPlayer)          initSticky(el, cfg);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

})();
