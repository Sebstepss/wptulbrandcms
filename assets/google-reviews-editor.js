/**
 * TulBrand CMS – Google Reviews – Gutenberg Block Editor Script
 */
(function () {
    'use strict';

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var useEffect = wp.element.useEffect;
    var useState = wp.element.useState;
    var useRef = wp.element.useRef;
    var registerBlock = wp.blocks.registerBlockType;

    var useBlockProps = wp.blockEditor.useBlockProps;
    var InspectorControls = wp.blockEditor.InspectorControls;

    var PanelBody = wp.components.PanelBody;
    var PanelRow = wp.components.PanelRow;
    var TextControl = wp.components.TextControl;
    var RangeControl = wp.components.RangeControl;
    var ToggleControl = wp.components.ToggleControl;
    var ColorPicker = wp.components.ColorPicker;
    var Button = wp.components.Button;
    var Spinner = wp.components.Spinner;
    var Notice = wp.components.Notice;
    var __ = wp.i18n.__;

    var ajaxUrl = (window.tblGoogleReviews || {}).ajaxUrl || '';
    var nonce = (window.tblGoogleReviews || {}).nonce || '';
    var hasApiKey = !!(window.tblGoogleReviews || {}).apiKey;

    /* ── Helper: estrellas SVG ──────────────────────────────── */
    function StarsEl(props) {
        var rating = props.rating || 5;
        var color = props.color || '#F5A623';
        var stars = [];
        for (var i = 1; i <= 5; i++) {
            stars.push(el('svg', {
                key: i,
                width: 14, height: 14,
                viewBox: '0 0 24 24',
                fill: i <= rating ? color : '#ddd',
                xmlns: 'http://www.w3.org/2000/svg',
            }, el('path', { d: 'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z' })));
        }
        return el('div', { style: { display: 'flex', gap: '2px', alignItems: 'center' } }, stars);
    }

    /* ── Preview de tarjeta en el editor ───────────────────── */
    function ReviewCard(props) {
        var r = props.review;
        var accent = props.accent || '#F5A623';
        var cardBg = props.cardBg || '#ffffff';
        var textC = props.textColor || '#222222';

        return el('div', {
            className: 'tbl-gr-card',
            style: { background: cardBg, color: textC },
        },
            el('div', { className: 'tbl-gr-card-header' },
                el('div', { className: 'tbl-gr-avatar-wrap' },
                    r.profile_photo_url
                        ? el('img', { className: 'tbl-gr-avatar', src: r.profile_photo_url, alt: r.author_name })
                        : el('div', { className: 'tbl-gr-avatar tbl-gr-avatar-fallback' }, (r.author_name || 'A').charAt(0))
                ),
                el('div', { className: 'tbl-gr-author-info' },
                    el('span', { className: 'tbl-gr-author-name' }, r.author_name || 'Autor'),
                    el('span', { className: 'tbl-gr-author-badges' }, 'Local Guide · 15 reseñas · 19 fotos')
                ),
                el('div', { className: 'tbl-gr-card-menu' }, '⋮')
            ),
            el('div', { className: 'tbl-gr-card-stars' },
                el(StarsEl, { rating: r.rating || 5, color: accent }),
                el('span', { className: 'tbl-gr-date' }, r.relative_time_description || 'Hace un mes')
            ),
            el('div', { className: 'tbl-gr-card-text' },
                el('p', { className: 'tbl-gr-review-text' },
                    r.text ? (r.text.length > 180 ? r.text.substring(0, 180) + '…' : r.text) : 'Texto de la reseña de ejemplo...'
                )
            ),
            el('div', { className: 'tbl-gr-card-footer' },
                el('svg', { className: 'tbl-gr-google-g', viewBox: '0 0 24 24', width: 18, height: 18 },
                    el('path', { d: 'M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z', fill: '#4285F4' }),
                    el('path', { d: 'M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z', fill: '#34A853' }),
                    el('path', { d: 'M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z', fill: '#FBBC05' }),
                    el('path', { d: 'M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z', fill: '#EA4335' })
                ),
                el('span', { className: 'tbl-gr-verified' }, 'Reseña de Google')
            )
        );
    }

    /* ── BLOQUE ─────────────────────────────────────────────── */
    registerBlock('tulbrand/google-reviews', {
        title: '⭐ Google Reviews',
        description: 'Muestra reseñas de Google en un carrusel elegante.',
        category: 'widgets',
        icon: 'star-filled',
        keywords: ['google', 'reviews', 'reseñas', 'carousel'],
        supports: { html: false, align: ['wide', 'full'] },

        attributes: {
            placeId: { type: 'string', default: '' },
            placeName: { type: 'string', default: '' },
            placeRating: { type: 'number', default: 0 },
            totalReviews: { type: 'number', default: 0 },
            minRating: { type: 'number', default: 5 },
            maxCards: { type: 'number', default: 10 },
            showPhotos: { type: 'boolean', default: true },
            showDate: { type: 'boolean', default: true },
            autoplay: { type: 'boolean', default: true },
            autoplayDelay: { type: 'number', default: 4000 },
            accentColor: { type: 'string', default: '#F5A623' },
            cardBg: { type: 'string', default: '#ffffff' },
            textColor: { type: 'string', default: '#222222' },
            showSummary: { type: 'boolean', default: true },
        },

        edit: function (props) {
            var attrs = props.attributes;
            var setAttrs = props.setAttributes;

            var _useState = useState({ loading: false, results: [], reviews: [], error: '' });
            var state = _useState[0];
            var setState = _useState[1];

            var searchRef = useRef(null);

            // ── Buscar lugar ─────────────────────────────────
            function searchPlace(query) {
                if (!query || query.length < 3) return;
                setState(function (s) { return Object.assign({}, s, { loading: true, results: [], error: '' }); });

                var body = new URLSearchParams({
                    action: 'tulbrand_search_place',
                    nonce: nonce,
                    query: query,
                });

                fetch(ajaxUrl, { method: 'POST', body: body })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.success) {
                            setState(function (s) { return Object.assign({}, s, { loading: false, results: data.data.predictions || [] }); });
                        } else {
                            setState(function (s) { return Object.assign({}, s, { loading: false, error: data.data || 'Error al buscar.' }); });
                        }
                    })
                    .catch(function () {
                        setState(function (s) { return Object.assign({}, s, { loading: false, error: 'Error de conexión.' }); });
                    });
            }

            // ── Seleccionar lugar y cargar reseñas ───────────
            function selectPlace(placeId, description) {
                setAttrs({ placeId: placeId, placeName: description });
                setState(function (s) { return Object.assign({}, s, { results: [], loading: true, reviews: [] }); });

                var body = new URLSearchParams({
                    action: 'tulbrand_get_reviews',
                    nonce: nonce,
                    place_id: placeId,
                    min_rating: attrs.minRating,
                    max_cards: attrs.maxCards,
                });

                fetch(ajaxUrl, { method: 'POST', body: body })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.success) {
                            var d = data.data;
                            setAttrs({
                                placeRating: d.rating || 0,
                                totalReviews: d.total || 0,
                                placeName: d.place_name || description,
                            });
                            setState(function (s) { return Object.assign({}, s, { loading: false, reviews: d.reviews || [] }); });
                        } else {
                            setState(function (s) { return Object.assign({}, s, { loading: false, error: data.data || 'Error al cargar reseñas.' }); });
                        }
                    })
                    .catch(function () {
                        setState(function (s) { return Object.assign({}, s, { loading: false, error: 'Error de conexión.' }); });
                    });
            }

            // ── Panel Inspector ──────────────────────────────
            var inspector = el(InspectorControls, { key: 'tbl-gr-inspector' },

                // --- Lugar ---
                el(PanelBody, { title: '📍 Lugar de Google', initialOpen: true },
                    !hasApiKey && el(Notice, { status: 'warning', isDismissible: false },
                        'Configura tu API Key en TulBrand CMS → Addons → Google Reviews.'
                    ),
                    el(PanelRow, null,
                        el('div', { style: { width: '100%' } },
                            el('div', { style: { display: 'flex', gap: '8px', marginBottom: '8px' } },
                                el('input', {
                                    ref: searchRef,
                                    type: 'text',
                                    placeholder: 'Buscar negocio en Google…',
                                    defaultValue: attrs.placeName,
                                    style: { flex: 1, padding: '6px 10px', border: '1px solid #ddd', borderRadius: '4px' },
                                    onKeyDown: function (e) {
                                        if (e.key === 'Enter') searchPlace(e.target.value);
                                    },
                                }),
                                el(Button, {
                                    variant: 'primary',
                                    onClick: function () {
                                        if (searchRef.current) searchPlace(searchRef.current.value);
                                    },
                                    disabled: state.loading,
                                }, state.loading ? el(Spinner) : '🔍')
                            ),
                            // Resultados de búsqueda
                            state.results.length > 0 && el('ul', { className: 'tbl-gr-search-results' },
                                state.results.map(function (p) {
                                    return el('li', {
                                        key: p.place_id,
                                        onClick: function () { selectPlace(p.place_id, p.description); },
                                    }, p.description);
                                })
                            ),
                            // Lugar seleccionado
                            attrs.placeId && el('p', { style: { color: '#1a7a1a', fontSize: '12px', margin: '4px 0' } },
                                '✅ ' + attrs.placeName +
                                (attrs.placeRating ? ' · ' + attrs.placeRating.toFixed(1) + '★ (' + attrs.totalReviews + ' reseñas)' : '')
                            ),
                            state.error && el('p', { style: { color: '#b32d2e', fontSize: '12px' } }, '⚠️ ' + state.error)
                        )
                    )
                ),

                // --- Opciones ---
                el(PanelBody, { title: '⚙️ Opciones', initialOpen: false },
                    el(RangeControl, {
                        label: 'Calificación mínima',
                        value: attrs.minRating,
                        min: 3, max: 5, step: 1,
                        onChange: function (v) { setAttrs({ minRating: v }); },
                    }),
                    el(RangeControl, {
                        label: 'Máximo de reseñas',
                        value: attrs.maxCards,
                        min: 1, max: 20, step: 1,
                        onChange: function (v) { setAttrs({ maxCards: v }); },
                    }),
                    el(ToggleControl, {
                        label: 'Resumen de valoración',
                        checked: attrs.showSummary,
                        onChange: function (v) { setAttrs({ showSummary: v }); },
                    }),
                    el(ToggleControl, {
                        label: 'Mostrar fotos',
                        checked: attrs.showPhotos,
                        onChange: function (v) { setAttrs({ showPhotos: v }); },
                    }),
                    el(ToggleControl, {
                        label: 'Mostrar fecha',
                        checked: attrs.showDate,
                        onChange: function (v) { setAttrs({ showDate: v }); },
                    })
                ),

                // --- Carrusel ---
                el(PanelBody, { title: '🎠 Carrusel', initialOpen: false },
                    el(ToggleControl, {
                        label: 'Autoplay',
                        checked: attrs.autoplay,
                        onChange: function (v) { setAttrs({ autoplay: v }); },
                    }),
                    attrs.autoplay && el(RangeControl, {
                        label: 'Velocidad (ms)',
                        value: attrs.autoplayDelay,
                        min: 1000, max: 8000, step: 500,
                        onChange: function (v) { setAttrs({ autoplayDelay: v }); },
                    })
                ),

                // --- Diseño ---
                el(PanelBody, { title: '🎨 Diseño', initialOpen: false },
                    el('p', { style: { fontSize: '12px', marginBottom: '8px' } }, 'Color de acento (estrellas)'),
                    el(ColorPicker, {
                        color: attrs.accentColor,
                        onChangeComplete: function (c) { setAttrs({ accentColor: c.hex || c.color || '#F5A623' }); },
                        disableAlpha: true,
                    }),
                    el('p', { style: { fontSize: '12px', margin: '12px 0 8px' } }, 'Fondo de tarjeta'),
                    el(ColorPicker, {
                        color: attrs.cardBg,
                        onChangeComplete: function (c) { setAttrs({ cardBg: c.hex || c.color || '#ffffff' }); },
                        disableAlpha: true,
                    }),
                    el('p', { style: { fontSize: '12px', margin: '12px 0 8px' } }, 'Color de texto'),
                    el(ColorPicker, {
                        color: attrs.textColor,
                        onChangeComplete: function (c) { setAttrs({ textColor: c.hex || c.color || '#222222' }); },
                        disableAlpha: true,
                    })
                )
            );

            // ── Vista del bloque en el editor ────────────────
            var blockProps = useBlockProps({ className: 'tbl-gr-editor-preview' });

            var reviews = state.reviews.length > 0 ? state.reviews : (
                attrs.placeId ? [] : [
                    { author_name: 'María García', rating: 5, relative_time_description: 'Hace una semana', text: 'Increíble experiencia, el servicio fue excelente y la comida deliciosa. Totalmente recomendado para toda la familia.', profile_photo_url: '' },
                    { author_name: 'Carlos López', rating: 5, relative_time_description: 'Hace un mes', text: 'Nos encanta el ambiente y la atención al cliente. La calidad del producto supera las expectativas. Volveremos sin duda.', profile_photo_url: '' },
                    { author_name: 'Ana Martínez', rating: 5, relative_time_description: 'Hace 2 meses', text: 'El mejor lugar de la zona, sin dudas. Trato amable y precios muy razonables. 100% recomendado.', profile_photo_url: '' },
                ]
            );

            return el(Fragment, null,
                inspector,
                el('div', blockProps,
                    // Sin API key
                    !hasApiKey && el('div', { className: 'tbl-gr-no-apikey' },
                        el('span', null, '🔑 Configura tu Google Places API Key en '),
                        el('strong', null, 'TulBrand CMS → Addons → Google Reviews')
                    ),

                    // Loading
                    state.loading && el('div', { className: 'tbl-gr-loading' }, el(Spinner), ' Cargando reseñas…'),

                    // Summary bar
                    attrs.showSummary && (attrs.placeRating > 0 || !attrs.placeId) && el('div', { className: 'tbl-gr-summary tbl-gr-summary-preview' },
                        el('div', { className: 'tbl-gr-summary-inner' },
                            el('div', { className: 'tbl-gr-summary-rating' },
                                el('span', { className: 'tbl-gr-big-rating' }, attrs.placeRating ? attrs.placeRating.toFixed(1) : '5.0'),
                                el(StarsEl, { rating: attrs.placeRating || 5, color: attrs.accentColor }),
                                el('span', { className: 'tbl-gr-sum-count' }, (attrs.totalReviews || '—') + ' reseñas')
                            ),
                            el('div', { className: 'tbl-gr-summary-name' }, attrs.placeName || 'Nombre del negocio')
                        )
                    ),

                    // Tarjetas de preview
                    reviews.length > 0 && el('div', { className: 'tbl-gr-editor-cards' },
                        reviews.slice(0, 3).map(function (r, i) {
                            return el(ReviewCard, {
                                key: i,
                                review: r,
                                accent: attrs.accentColor,
                                cardBg: attrs.cardBg,
                                textColor: attrs.textColor,
                            });
                        })
                    ),

                    // Placeholder vacío
                    !attrs.placeId && reviews.length === 0 && !state.loading && el('div', { className: 'tbl-gr-placeholder' },
                        el('span', { style: { fontSize: '32px' } }, '⭐'),
                        el('p', null, 'Busca tu negocio en Google desde el panel lateral')
                    )
                )
            );
        },

        save: function () {
            return null; // Server-side render
        },
    });

})();
