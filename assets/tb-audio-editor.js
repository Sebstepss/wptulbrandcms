(function () {
    'use strict';

    var wp              = window.wp;
    var el              = wp.element.createElement;
    var Fragment        = wp.element.Fragment;
    var registerBlockType = wp.blocks.registerBlockType;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var MediaUpload     = wp.blockEditor.MediaUpload;
    var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
    var PanelBody       = wp.components.PanelBody;
    var SelectControl   = wp.components.SelectControl;
    var ToggleControl   = wp.components.ToggleControl;
    var TextControl     = wp.components.TextControl;
    var Button          = wp.components.Button;
    var ColorPalette    = wp.components.ColorPalette;
    var RadioControl    = wp.components.RadioControl;
    var CheckboxControl = wp.components.CheckboxControl;

    var COLORS = [
        { name: 'Negro',       color: '#000000' },
        { name: 'Blanco',      color: '#ffffff' },
        { name: 'Gris',        color: '#737373' },
        { name: 'Gris claro',  color: '#f5f5f5' },
        { name: 'Azul',        color: '#3b82f6' },
        { name: 'Verde',       color: '#22c55e' },
        { name: 'Rojo',        color: '#ef4444' },
        { name: 'Púrpura',     color: '#8b5cf6' },
        { name: 'Naranja',     color: '#f97316' },
        { name: 'Rosa',        color: '#ec4899' },
    ];

    // SVG helpers devuelven un elemento React
    function svgEl(path, pct) {
        pct = pct || '45%';
        return el('svg', {
            viewBox: '0 0 24 24',
            xmlns:   'http://www.w3.org/2000/svg',
            width:   pct, height: pct,
            fill:    'currentColor',
        }, el('path', { d: path }));
    }

    var PATH_PLAY  = 'M8 5v14l11-7z';
    var PATH_NOTE  = 'M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z';
    var BTN_SIZES  = { small: 48, medium: 64, large: 80 };

    function circleBtn(sz, primary) {
        return el('div', {
            style: {
                width:          sz + 'px',
                height:         sz + 'px',
                borderRadius:   '50%',
                background:     primary,
                display:        'flex',
                alignItems:     'center',
                justifyContent: 'center',
                flexShrink:     0,
                color:          '#fff',
            },
        }, svgEl(PATH_PLAY, '45%'));
    }

    registerBlockType('tulbrand/tb-audio', {
        title:       'TB Audio Player',
        description: 'Reproductor de audio con presets: círculo, player y playlist.',
        icon:        'controls-play',
        category:    'media',
        keywords:    ['audio', 'music', 'player', 'tulbrand'],

        attributes: {
            preset:             { type: 'string',  default: 'player' },
            audioUrl:           { type: 'string',  default: '' },
            autoplay:           { type: 'boolean', default: false },
            loop:               { type: 'boolean', default: false },
            trackTitle:         { type: 'string',  default: '' },
            trackArtist:        { type: 'string',  default: '' },
            primaryColor:       { type: 'string',  default: '#000000' },
            backgroundColor:    { type: 'string',  default: '#f5f5f5' },
            textColor:          { type: 'string',  default: '#000000' },
            size:               { type: 'string',  default: 'medium' },
            tracks:             { type: 'array',   default: [], items: { type: 'object' } },
            stickyPlayer:       { type: 'boolean', default: false },
            stickyBreakpoints:  { type: 'array',   default: ['mobile'], items: { type: 'string' } },
        },

        edit: function (props) {
            var a   = props.attributes;
            var set = props.setAttributes;
            var sz  = BTN_SIZES[a.size] || 64;

            function toggleBreakpoint(bp, checked) {
                var bps = (a.stickyBreakpoints || ['mobile']).slice();
                var idx = bps.indexOf(bp);
                if (checked && idx === -1) { bps.push(bp); }
                else if (!checked && idx !== -1) { bps.splice(idx, 1); }
                set({ stickyBreakpoints: bps });
            }

            function addTrack() {
                set({ tracks: a.tracks.concat([{ title: '', artist: '', url: '' }]) });
            }
            function updTrack(i, field, val) {
                set({ tracks: a.tracks.map(function (t, idx) {
                    return idx === i ? Object.assign({}, t, { [field]: val }) : t;
                }) });
            }
            function delTrack(i) {
                set({ tracks: a.tracks.filter(function (_, idx) { return idx !== i; }) });
            }

            // ── Inspector ──────────────────────────────────────────────────────
            var inspector = el(InspectorControls, null,

                el(PanelBody, { title: '🎵 Preset', initialOpen: true },
                    el(RadioControl, {
                        selected: a.preset,
                        options: [
                            { label: '⭕  Círculo  —  solo botón play',    value: 'circle'   },
                            { label: '▶  Player  —  play/pausa + barra',   value: 'player'   },
                            { label: '📋  Playlist  —  lista de pistas',   value: 'playlist' },
                        ],
                        onChange: function (v) { set({ preset: v }); },
                    })
                ),

                // Fuente de audio (circle + player)
                a.preset !== 'playlist' && el(PanelBody, { title: '🔊 Fuente de Audio', initialOpen: true },
                    el(TextControl, {
                        label:       'URL del audio',
                        placeholder: 'https://...',
                        value:       a.audioUrl,
                        onChange:    function (v) { set({ audioUrl: v }); },
                    }),
                    el('p', { style: { textAlign: 'center', color: '#aaa', margin: '4px 0', fontSize: '12px' } }, '— o —'),
                    el(MediaUploadCheck, null,
                        el(MediaUpload, {
                            onSelect:     function (m) { set({ audioUrl: m.url }); },
                            allowedTypes: ['audio'],
                            render:       function (ref) {
                                return el(Button, {
                                    variant: 'secondary', onClick: ref.open,
                                    style: { width: '100%', justifyContent: 'center' },
                                }, '📁 Subir / elegir archivo');
                            },
                        })
                    ),
                    a.audioUrl && el('p', {
                        style: { fontSize: '11px', color: '#888', marginTop: '6px', wordBreak: 'break-all' },
                    }, a.audioUrl),
                ),

                // Track info (player)
                a.preset === 'player' && el(PanelBody, { title: '🏷 Información del Track', initialOpen: false },
                    el(TextControl, {
                        label: 'Título', value: a.trackTitle,
                        onChange: function (v) { set({ trackTitle: v }); },
                    }),
                    el(TextControl, {
                        label: 'Artista', value: a.trackArtist,
                        onChange: function (v) { set({ trackArtist: v }); },
                    }),
                ),

                // Playlist tracks
                a.preset === 'playlist' && el(PanelBody, { title: '📋 Tracks de la Playlist', initialOpen: true },
                    a.tracks.map(function (track, i) {
                        return el('div', {
                            key: i,
                            style: { border: '1px solid #e0e0e0', borderRadius: '8px', padding: '10px', marginBottom: '10px' },
                        },
                            el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '6px' } },
                                el('strong', { style: { fontSize: '12px' } }, 'Track ' + (i + 1)),
                                el(Button, {
                                    variant: 'tertiary', isDestructive: true,
                                    onClick: function () { delTrack(i); },
                                    style: { minHeight: 'auto', padding: '2px 6px', fontSize: '12px' },
                                }, '✕')
                            ),
                            el(TextControl, { label: 'Título',  value: track.title,  onChange: function (v) { updTrack(i, 'title',  v); } }),
                            el(TextControl, { label: 'Artista', value: track.artist, onChange: function (v) { updTrack(i, 'artist', v); } }),
                            el(TextControl, {
                                label: 'URL del audio', placeholder: 'https://...',
                                value: track.url, onChange: function (v) { updTrack(i, 'url', v); },
                            }),
                            el(MediaUploadCheck, null,
                                el(MediaUpload, {
                                    onSelect:     function (m) { updTrack(i, 'url', m.url); },
                                    allowedTypes: ['audio'],
                                    render:       function (ref) {
                                        return el(Button, {
                                            variant: 'secondary', onClick: ref.open,
                                            style: { width: '100%', justifyContent: 'center' },
                                        }, '📁 Subir archivo');
                                    },
                                })
                            ),
                        );
                    }),
                    el(Button, {
                        variant: 'primary', onClick: addTrack,
                        style: { width: '100%', justifyContent: 'center', marginTop: '8px' },
                    }, '+ Agregar Track')
                ),

                // Reproducción
                el(PanelBody, { title: '⚙ Reproducción', initialOpen: false },
                    el(ToggleControl, {
                        label: 'Autoplay', checked: a.autoplay,
                        onChange: function (v) { set({ autoplay: v }); },
                    }),
                    el(ToggleControl, {
                        label: 'Loop', checked: a.loop,
                        onChange: function (v) { set({ loop: v }); },
                    }),
                ),

                // Diseño
                el(PanelBody, { title: '🎨 Diseño', initialOpen: false },
                    el(SelectControl, {
                        label: 'Tamaño', value: a.size,
                        options: [
                            { label: 'Pequeño', value: 'small'  },
                            { label: 'Mediano', value: 'medium' },
                            { label: 'Grande',  value: 'large'  },
                        ],
                        onChange: function (v) { set({ size: v }); },
                    }),
                    el('p', { style: { fontWeight: '600', fontSize: '12px', margin: '8px 0 4px' } }, 'Color Principal'),
                    el(ColorPalette, {
                        value: a.primaryColor, colors: COLORS,
                        onChange: function (v) { set({ primaryColor: v || '#000000' }); },
                    }),
                    el('p', { style: { fontWeight: '600', fontSize: '12px', margin: '12px 0 4px' } }, 'Color de Fondo'),
                    el(ColorPalette, {
                        value: a.backgroundColor, colors: COLORS,
                        onChange: function (v) { set({ backgroundColor: v || '#f5f5f5' }); },
                    }),
                    el('p', { style: { fontWeight: '600', fontSize: '12px', margin: '12px 0 4px' } }, 'Color de Texto'),
                    el(ColorPalette, {
                        value: a.textColor, colors: COLORS,
                        onChange: function (v) { set({ textColor: v || '#000000' }); },
                    }),
                ),
                // Reproductor fijo
                el(PanelBody, { title: '📌 Reproductor Fijo', initialOpen: false },
                    el(ToggleControl, {
                        label:   'Activar reproductor fijo',
                        help:    'El reproductor queda fijo en la parte inferior de la pantalla.',
                        checked: a.stickyPlayer,
                        onChange: function (v) { set({ stickyPlayer: v }); },
                    }),
                    a.stickyPlayer && el('div', { style: { marginTop: '12px' } },
                        el('p', { style: { fontWeight: '600', fontSize: '12px', margin: '0 0 8px' } }, 'Activar en:'),
                        el(CheckboxControl, {
                            label:   'Mobile (≤ 767px)',
                            checked: (a.stickyBreakpoints || ['mobile']).indexOf('mobile') !== -1,
                            onChange: function (v) { toggleBreakpoint('mobile', v); },
                        }),
                        el(CheckboxControl, {
                            label:   'Tablet (768px – 1023px)',
                            checked: (a.stickyBreakpoints || ['mobile']).indexOf('tablet') !== -1,
                            onChange: function (v) { toggleBreakpoint('tablet', v); },
                        }),
                        el(CheckboxControl, {
                            label:   'Desktop (≥ 1024px)',
                            checked: (a.stickyBreakpoints || ['mobile']).indexOf('desktop') !== -1,
                            onChange: function (v) { toggleBreakpoint('desktop', v); },
                        }),
                        el('p', {
                            style: { fontSize: '11px', color: '#888', marginTop: '10px', lineHeight: '1.5' },
                        }, 'ℹ La vista fija solo es visible en el frontend, no en el editor.')
                    )
                ),

            ); // end inspector

            // ── Preview en el editor ───────────────────────────────────────────
            var preview;
            var previewBase = {
                background:   a.backgroundColor,
                borderRadius: '12px',
                fontFamily:   '-apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
            };

            if (a.preset === 'circle') {
                preview = el('div', {
                    style: Object.assign({}, previewBase, {
                        padding: '32px', textAlign: 'center',
                        display: 'flex', flexDirection: 'column',
                        alignItems: 'center', gap: '12px',
                    }),
                },
                    circleBtn(sz, a.primaryColor),
                    !a.audioUrl && el('p', {
                        style: { color: '#bbb', fontSize: '12px', margin: 0 },
                    }, 'Sin audio — configúralo en el panel lateral')
                );

            } else if (a.preset === 'player') {
                preview = el('div', {
                    style: Object.assign({}, previewBase, {
                        padding: '16px 20px', display: 'flex',
                        alignItems: 'center', gap: '16px',
                    }),
                },
                    circleBtn(sz, a.primaryColor),
                    el('div', { style: { flex: 1, minWidth: 0 } },
                        (a.trackTitle || a.trackArtist) && el('div', { style: { marginBottom: '8px' } },
                            a.trackTitle  && el('div', { style: { color: a.textColor, fontWeight: '600', fontSize: '14px', lineHeight: '1.2' } }, a.trackTitle),
                            a.trackArtist && el('div', { style: { color: a.textColor, opacity: 0.55, fontSize: '12px' } }, a.trackArtist),
                        ),
                        el('div', { style: { background: 'rgba(0,0,0,0.1)', borderRadius: '4px', height: '4px', overflow: 'hidden' } },
                            el('div', { style: { width: '30%', height: '100%', background: a.primaryColor } })
                        ),
                        el('div', { style: { display: 'flex', justifyContent: 'space-between', marginTop: '4px' } },
                            el('span', { style: { color: a.textColor, opacity: 0.5, fontSize: '11px' } }, '0:00'),
                            el('span', { style: { color: a.textColor, opacity: 0.5, fontSize: '11px' } }, '0:00'),
                        ),
                        !a.audioUrl && el('p', { style: { color: '#bbb', fontSize: '11px', margin: '6px 0 0' } }, 'Sin audio configurado'),
                    )
                );

            } else {
                // playlist
                var firstTrack = a.tracks[0];
                preview = el('div', { style: Object.assign({}, previewBase, { overflow: 'hidden' }) },
                    el('div', {
                        style: {
                            padding: '14px 18px', borderBottom: '1px solid rgba(0,0,0,0.07)',
                            display: 'flex', alignItems: 'center', gap: '12px',
                        },
                    },
                        el('div', {
                            style: {
                                width: '38px', height: '38px', borderRadius: '50%',
                                background: a.primaryColor, display: 'flex',
                                alignItems: 'center', justifyContent: 'center',
                                flexShrink: 0, color: '#fff',
                            },
                        }, svgEl(PATH_PLAY, '45%')),
                        el('div', null,
                            el('div', { style: { color: a.textColor, fontWeight: '600', fontSize: '13px' } },
                                firstTrack ? (firstTrack.title || 'Track 1') : 'Sin tracks'
                            ),
                            firstTrack && firstTrack.artist && el('div', { style: { color: a.textColor, opacity: 0.5, fontSize: '11px' } }, firstTrack.artist),
                        )
                    ),
                    // Mini progress bar
                    el('div', { style: { padding: '8px 18px' } },
                        el('div', { style: { background: 'rgba(0,0,0,0.1)', borderRadius: '4px', height: '3px' } },
                            el('div', { style: { width: '0%', height: '100%', background: a.primaryColor } })
                        )
                    ),
                    a.tracks.length === 0
                        ? el('p', { style: { padding: '14px 18px', color: '#bbb', fontSize: '12px', margin: 0 } }, 'Agrega tracks desde el panel lateral →')
                        : a.tracks.map(function (track, i) {
                            return el('div', {
                                key: i,
                                style: {
                                    padding: '10px 18px',
                                    display: 'flex', alignItems: 'center', gap: '10px',
                                    borderBottom: i < a.tracks.length - 1 ? '1px solid rgba(0,0,0,0.05)' : 'none',
                                    background: i === 0 ? 'rgba(0,0,0,0.03)' : 'transparent',
                                },
                            },
                                el('span', {
                                    style: { width: '18px', textAlign: 'center', flexShrink: 0, color: i === 0 ? a.primaryColor : a.textColor, opacity: i === 0 ? 1 : 0.4 },
                                }, i === 0 ? svgEl(PATH_NOTE, '14px') : (i + 1)),
                                el('div', { style: { flex: 1, minWidth: 0 } },
                                    el('div', { style: { color: a.textColor, fontSize: '13px', fontWeight: i === 0 ? '600' : '400', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' } },
                                        track.title || ('Track ' + (i + 1))
                                    ),
                                    track.artist && el('div', { style: { color: a.textColor, opacity: 0.45, fontSize: '11px' } }, track.artist),
                                ),
                            );
                        })
                );
            }

            var stickyBadge = a.stickyPlayer && el('div', {
                style: {
                    marginTop:    '8px',
                    padding:      '7px 12px',
                    background:   'rgba(99,102,241,0.08)',
                    borderRadius: '8px',
                    border:       '1px solid rgba(99,102,241,0.22)',
                    fontSize:     '11px',
                    color:        '#6366f1',
                    fontWeight:   '500',
                },
            }, '📌 Fijo en: ' + (a.stickyBreakpoints || ['mobile']).map(function (bp) {
                return bp === 'mobile' ? 'Mobile' : bp === 'tablet' ? 'Tablet' : 'Desktop';
            }).join(' · ') || 'ningún breakpoint seleccionado');

            return el(Fragment, null,
                inspector,
                el('div', { className: 'tba-editor-wrap' }, preview, stickyBadge)
            );
        },

        save: function () {
            return null; // renderizado en PHP via render_callback
        },
    });

})();
