(function () {
    'use strict';

    var el              = wp.element.createElement;
    var Fragment        = wp.element.Fragment;
    var useSelect       = wp.data.useSelect;
    var registerBlockType = wp.blocks.registerBlockType;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var PanelBody       = wp.components.PanelBody;
    var RadioControl    = wp.components.RadioControl;
    var ToggleControl   = wp.components.ToggleControl;
    var RangeControl    = wp.components.RangeControl;
    var SelectControl   = wp.components.SelectControl;
    var TextControl     = wp.components.TextControl;
    var Button          = wp.components.Button;
    var CheckboxControl = wp.components.CheckboxControl;
    var ColorPalette    = wp.components.ColorPalette;

    // ── Paleta de colores ────────────────────────────────────────────
    var COLORS = [
        { name: 'Negro',      color: '#000000' }, { name: 'Blanco',     color: '#ffffff' },
        { name: 'Gris',       color: '#6b7280' }, { name: 'Gris claro', color: '#f3f4f6' },
        { name: 'Azul',       color: '#3b82f6' }, { name: 'Índigo',     color: '#6366f1' },
        { name: 'Púrpura',    color: '#8b5cf6' }, { name: 'Rosa',       color: '#ec4899' },
        { name: 'Rojo',       color: '#ef4444' }, { name: 'Naranja',    color: '#f97316' },
        { name: 'Amarillo',   color: '#eab308' }, { name: 'Verde',      color: '#22c55e' },
        { name: 'Teal',       color: '#14b8a6' }, { name: 'Cian',       color: '#06b6d4' },
    ];

    // ── Mock data para el preview ────────────────────────────────────
    var MOCK_GRAD = [
        'linear-gradient(135deg,#667eea,#764ba2)',
        'linear-gradient(135deg,#f093fb,#f5576c)',
        'linear-gradient(135deg,#4facfe,#00f2fe)',
        'linear-gradient(135deg,#43e97b,#38f9d7)',
        'linear-gradient(135deg,#fa709a,#fee140)',
        'linear-gradient(135deg,#30cfd0,#667eea)',
    ];
    var MOCK_TITLES = [
        'El titular más importante de la portada del día de hoy',
        'Segunda noticia destacada con información relevante',
        'Breve actualización sobre el tema del momento',
        'Cuarta nota del listado editorial de la semana',
        'Quinta actualización publicada en el portal',
        'Última nota del día en el portal informativo',
    ];
    var MOCK_CATS  = ['Noticias', 'Tecnología', 'Deportes', 'Cultura', 'Economía', 'Ciencia'];
    var MOCK_DATES = ['15 mayo 2026', '14 mayo 2026', '13 mayo 2026', '12 mayo 2026', '11 mayo 2026', '10 mayo 2026'];

    // ── CSS vars para el preview (objeto para inline style de React) ──
    var SHADOWS = {
        'none': 'none',
        'sm':   '0 1px 6px rgba(0,0,0,.08)',
        'md':   '0 4px 16px rgba(0,0,0,.13)',
        'lg':   '0 8px 28px rgba(0,0,0,.18)',
        'xl':   '0 20px 48px rgba(0,0,0,.24)',
    };

    function buildCssVars(a) {
        var v = {
            '--pltb-gap':          (a.gap || 20) + 'px',
            '--pltb-radius':       (a.cardRadius || 10) + 'px',
            '--pltb-shadow':       SHADOWS[a.cardShadow || 'sm'] || SHADOWS.sm,
            '--pltb-overlay-op':   ((a.overlayGradient || 85) / 100).toFixed(2),
            '--pltb-img-ratio':    a.imgRatio || '16/9',
            '--pltb-cat-radius':   (a.catRadius || 4) + 'px',
            '--pltb-title-weight': a.titleWeight || '700',
            '--pltb-rm-radius':    (a.rmRadius || 6) + 'px',
        };
        if (a.overlayCardBg) v['--pltb-overlay-card-bg'] = a.overlayCardBg;
        if (a.cardBg)        v['--pltb-card-bg']         = a.cardBg;
        if (a.catBg)         v['--pltb-cat-bg']          = a.catBg;
        if (a.catColor)      v['--pltb-cat-color']       = a.catColor;
        if (a.titleSize)     v['--pltb-title-size']      = a.titleSize + 'px';
        if (a.rmBg)          v['--pltb-rm-bg']           = a.rmBg;
        if (a.rmColor)       v['--pltb-rm-color']        = a.rmColor;
        return v;
    }

    // ── Render de card mock ───────────────────────────────────────────
    function mockCard(size, cs, a, idx) {
        var grad  = MOCK_GRAD[idx % MOCK_GRAD.length];
        var title = MOCK_TITLES[idx % MOCK_TITLES.length];
        var cat   = MOCK_CATS[idx % MOCK_CATS.length];
        var date  = MOCK_DATES[idx % MOCK_DATES.length];
        var rmCls = 'pltb-read-more pltb-rm-' + (a.rmStyle || 'link');

        if (cs === 'overlay') {
            return el('article', { className: 'pltb-card pltb-style-overlay pltb-size-' + size },
                el('div', { className: 'pltb-card-link', style: { display: 'block', position: 'relative', cursor: 'default' } },
                    a.showImage !== false && el('div', { className: 'pltb-card-img' },
                        el('div', { style: { position: 'absolute', inset: 0, background: grad } })
                    ),
                    el('div', { className: 'pltb-card-overlay' },
                        a.showCategory !== false && el('div', { className: 'pltb-cats' },
                            el('span', { className: 'pltb-cat' }, cat)
                        ),
                        a.showTags && el('div', { className: 'pltb-tags' },
                            el('span', { className: 'pltb-tag' }, '#tech'),
                            el('span', { className: 'pltb-tag' }, '#news')
                        ),
                        a.showTitle !== false && el('h3', { className: 'pltb-title' }, title),
                        a.showExcerpt && el('p', { className: 'pltb-excerpt' }, 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor.'),
                        (a.showDate !== false || a.showAuthor) && el('div', { className: 'pltb-meta' },
                            a.showDate !== false && el('time', { className: 'pltb-date' }, date),
                            a.showDate !== false && a.showAuthor && el('span', { className: 'pltb-sep' }, ' · '),
                            a.showAuthor && el('span', { className: 'pltb-author' }, 'Redacción')
                        )
                    )
                )
            );
        }

        // card-basic
        return el('article', { className: 'pltb-card pltb-style-card-basic pltb-size-' + size },
            a.showImage !== false && el('div', { className: 'pltb-card-img', style: { background: grad, aspectRatio: a.imgRatio || '16/9' } }),
            el('div', { className: 'pltb-card-body' },
                a.showCategory !== false && el('div', { className: 'pltb-cats' },
                    el('span', { className: 'pltb-cat' }, cat)
                ),
                a.showTitle !== false && el('h3', { className: 'pltb-title' }, title),
                (a.showDate !== false || a.showAuthor) && el('div', { className: 'pltb-meta' },
                    a.showDate !== false && el('time', { className: 'pltb-date' }, date),
                    a.showDate !== false && a.showAuthor && el('span', { className: 'pltb-sep' }, ' · '),
                    a.showAuthor && el('span', { className: 'pltb-author' }, 'Por Admin')
                ),
                a.showExcerpt && el('p', { className: 'pltb-excerpt' }, 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore.'),
                a.showTags && el('div', { className: 'pltb-tags' },
                    el('span', { className: 'pltb-tag' }, '#tecnología'),
                    el('span', { className: 'pltb-tag' }, '#noticias')
                ),
                a.showCommentCount && el('div', { className: 'pltb-meta', style: { marginTop: 0 } },
                    el('span', { className: 'pltb-comments' }, '4 comentarios')
                ),
                a.showReadMore !== false && el('span', { className: rmCls, style: { cursor: 'default' } },
                    a.readMoreText || 'Ver más',
                    (a.rmStyle || 'link') === 'link' && el('svg', {
                        viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: '2',
                        strokeLinecap: 'round', width: 13, height: 13, style: { marginLeft: '5px' },
                    }, el('path', { d: 'M5 12h14M12 5l7 7-7 7' }))
                )
            )
        );
    }

    // ── Preview según layout ─────────────────────────────────────────
    function buildPreview(a) {
        var cs   = a.cardStyle || 'overlay';
        var vars = buildCssVars(a);

        if (a.layout === 'banner') {
            var bannerStyle = Object.assign({}, vars, { '--pltb-banner-h': (a.bannerHeight || 420) + 'px' });
            return el('div', { className: 'pltb-wrapper pltb-layout-banner', style: bannerStyle },
                el('div', { className: 'pltb-banner', style: { '--pltb-banner-h': (a.bannerHeight || 420) + 'px' } },
                    mockCard('banner', cs, a, 0)
                )
            );
        }

        if (a.layout === 'carousel') {
            var pv   = Math.max(1, Math.min(5, a.carouselPerView || 3));
            var slides = [];
            for (var i = 0; i < pv; i++) {
                slides.push(el('div', { key: i, className: 'pltb-carousel-slide' }, mockCard('normal', cs, a, i)));
            }
            var carStyle = Object.assign({}, vars, { '--pltb-per-view': pv });
            return el('div', { className: 'pltb-wrapper pltb-layout-carousel', style: carStyle },
                el('div', { className: 'pltb-carousel', style: { '--pltb-per-view': pv } },
                    el('div', { className: 'pltb-carousel-track', style: { transform: 'none' } }, slides),
                    el('div', { className: 'pltb-carousel-btn pltb-carousel-prev', style: { cursor: 'default' } },
                        el('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: '2.5', strokeLinecap: 'round', width: 20, height: 20 },
                            el('polyline', { points: '15 18 9 12 15 6' })
                        )
                    ),
                    el('div', { className: 'pltb-carousel-btn pltb-carousel-next', style: { cursor: 'default' } },
                        el('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: '2.5', strokeLinecap: 'round', width: 20, height: 20 },
                            el('polyline', { points: '9 18 15 12 9 6' })
                        )
                    ),
                    el('div', { className: 'pltb-carousel-dots' },
                        el('button', { className: 'pltb-carousel-dot pltb-dot-active' }),
                        el('button', { className: 'pltb-carousel-dot' }),
                        el('button', { className: 'pltb-carousel-dot' })
                    )
                )
            );
        }

        // editorial-grid (default)
        return el('div', { className: 'pltb-wrapper pltb-layout-editorial-grid', style: vars },
            el('div', { className: 'pltb-editorial-grid' },
                el('div', { className: 'pltb-col pltb-col-main' },   mockCard('large',  cs, a, 0)),
                el('div', { className: 'pltb-col pltb-col-secondary' },
                    mockCard('medium', cs, a, 1),
                    mockCard('medium', cs, a, 2)
                ),
                el('div', { className: 'pltb-col pltb-col-tertiary' },
                    mockCard('small', cs, a, 3),
                    mockCard('small', cs, a, 4),
                    mockCard('small', cs, a, 5)
                )
            )
        );
    }

    // ── Helper: sección de color con label ───────────────────────────
    function colorField(label, value, onChange) {
        return el('div', { style: { marginBottom: '12px' } },
            el('p', { style: { fontWeight: '600', fontSize: '11px', textTransform: 'uppercase', letterSpacing: '0.5px', margin: '0 0 6px', color: '#555' } }, label),
            el(ColorPalette, { value: value, colors: COLORS, onChange: function(v) { onChange(v || ''); } })
        );
    }

    // ═══════════════════════════════════════════════════════════════
    registerBlockType('tulbrand/postlist-tb', {
        title:       'PostList TB',
        description: 'Lista posts: Editorial Grid, Banner y Carrusel.',
        icon:        'grid-view',
        category:    'widgets',
        keywords:    ['posts', 'noticias', 'grid', 'carrusel', 'tulbrand'],

        attributes: {
            layout:           { type: 'string',  default: 'editorial-grid' },
            cardStyle:        { type: 'string',  default: 'overlay' },
            postType:         { type: 'string',  default: 'post' },
            postsPerPage:     { type: 'number',  default: 6 },
            categoryIds:      { type: 'array',   default: [], items: { type: 'number' } },
            orderBy:          { type: 'string',  default: 'date' },
            order:            { type: 'string',  default: 'DESC' },
            showImage:        { type: 'boolean', default: true },
            showTitle:        { type: 'boolean', default: true },
            showExcerpt:      { type: 'boolean', default: false },
            excerptLength:    { type: 'number',  default: 20 },
            showDate:         { type: 'boolean', default: true },
            showAuthor:       { type: 'boolean', default: false },
            showCategory:     { type: 'boolean', default: true },
            showTags:         { type: 'boolean', default: false },
            showCommentCount: { type: 'boolean', default: false },
            showReadMore:     { type: 'boolean', default: true },
            readMoreText:     { type: 'string',  default: 'Ver más' },
            customMetas:      { type: 'array',   default: [], items: { type: 'object' } },
            bannerHeight:     { type: 'number',  default: 420 },
            carouselPerView:  { type: 'number',  default: 3 },
            carouselAutoplay: { type: 'boolean', default: false },
            carouselInterval: { type: 'number',  default: 4000 },
            // Diseño
            gap:              { type: 'number',  default: 20 },
            cardRadius:       { type: 'number',  default: 10 },
            cardShadow:       { type: 'string',  default: 'sm' },
            imgRatio:         { type: 'string',  default: '16/9' },
            overlayGradient:  { type: 'number',  default: 85 },
            overlayCardBg:    { type: 'string',  default: '' },
            cardBg:           { type: 'string',  default: '' },
            catBg:            { type: 'string',  default: '' },
            catColor:         { type: 'string',  default: '' },
            catRadius:        { type: 'number',  default: 4 },
            titleSize:        { type: 'number',  default: 0 },
            titleWeight:      { type: 'string',  default: '700' },
            rmStyle:          { type: 'string',  default: 'link' },
            rmBg:             { type: 'string',  default: '' },
            rmColor:          { type: 'string',  default: '' },
            rmRadius:         { type: 'number',  default: 6 },
        },

        edit: function (props) {
            var a   = props.attributes;
            var set = props.setAttributes;

            // Cargar post types y categorías
            var postTypes = useSelect(function (s) {
                return s('core').getPostTypes({ per_page: 100 });
            }, []);

            var categories = useSelect(function (s) {
                return s('core').getEntityRecords('taxonomy', 'category', { per_page: 100, _fields: 'id,name' });
            }, []);

            var ptOptions = postTypes
                ? postTypes.filter(function(pt) { return pt.viewable; }).map(function(pt) { return { label: pt.name, value: pt.slug }; })
                : [{ label: 'Entradas', value: 'post' }];

            function toggleCat(id, checked) {
                var ids = (a.categoryIds || []).slice();
                if (checked) { ids.push(id); } else { ids = ids.filter(function(x) { return x !== id; }); }
                set({ categoryIds: ids });
            }
            function addMeta()           { set({ customMetas: (a.customMetas || []).concat([{ key: '', label: '' }]) }); }
            function updMeta(i, f, v)    { set({ customMetas: (a.customMetas || []).map(function(m,idx) { return idx===i ? Object.assign({},m,{[f]:v}) : m; }) }); }
            function delMeta(i)          { set({ customMetas: (a.customMetas || []).filter(function(_,idx) { return idx!==i; }) }); }

            var panelStyle = { borderTop: '1px solid #e0e0e0', paddingTop: '4px' };

            var inspector = el(InspectorControls, null,

                // ── Layout ──────────────────────────────────────────
                el(PanelBody, { title: '🗂 Layout', initialOpen: true },
                    el(RadioControl, {
                        selected: a.layout,
                        options: [
                            { label: '📰 Editorial Grid — 1 + 2 + 3 col.', value: 'editorial-grid' },
                            { label: '🖼 Banner — noticia full-width',       value: 'banner'         },
                            { label: '🎠 Carrusel — posts deslizables',       value: 'carousel'       },
                        ],
                        onChange: function(v) { set({ layout: v }); },
                    }),
                    el('div', { style: { marginTop: '12px' } },
                        el(RadioControl, {
                            label: 'Estilo de tarjeta',
                            selected: a.cardStyle,
                            options: [
                                { label: 'Overlay — texto sobre imagen',     value: 'overlay'    },
                                { label: 'Card básica — imagen + texto abajo', value: 'card-basic' },
                            ],
                            onChange: function(v) { set({ cardStyle: v }); },
                        })
                    )
                ),

                // ── Consulta ────────────────────────────────────────
                el(PanelBody, { title: '🔍 Consulta de posts', initialOpen: false },
                    el(SelectControl, {
                        label: 'Tipo de post', value: a.postType, options: ptOptions,
                        onChange: function(v) { set({ postType: v }); },
                    }),
                    el(RangeControl, {
                        label: 'Número de posts', value: a.postsPerPage, min: 1, max: 24,
                        onChange: function(v) { set({ postsPerPage: v }); },
                    }),
                    el(SelectControl, {
                        label: 'Ordenar por', value: a.orderBy,
                        options: [
                            { label: 'Fecha',         value: 'date'          },
                            { label: 'Título',        value: 'title'         },
                            { label: 'Comentarios',   value: 'comment_count' },
                            { label: 'Aleatorio',     value: 'rand'          },
                            { label: 'Orden de menú', value: 'menu_order'    },
                        ],
                        onChange: function(v) { set({ orderBy: v }); },
                    }),
                    el(SelectControl, {
                        label: 'Dirección', value: a.order,
                        options: [
                            { label: 'Descendente (más nuevo)', value: 'DESC' },
                            { label: 'Ascendente (más antiguo)', value: 'ASC' },
                        ],
                        onChange: function(v) { set({ order: v }); },
                    }),
                    categories && categories.length > 0 && el('div', { style: { marginTop: '12px' } },
                        el('p', { style: { fontWeight: '600', fontSize: '12px', margin: '0 0 8px' } }, 'Filtrar por categoría:'),
                        categories.map(function(cat) {
                            return el(CheckboxControl, {
                                key: cat.id, label: cat.name,
                                checked: (a.categoryIds || []).indexOf(cat.id) !== -1,
                                onChange: function(v) { toggleCat(cat.id, v); },
                            });
                        })
                    )
                ),

                // ── Metadatos ───────────────────────────────────────
                el(PanelBody, { title: '📋 Metadatos a mostrar', initialOpen: false },
                    el(ToggleControl, { label: 'Imagen destacada',     checked: a.showImage,        onChange: function(v) { set({ showImage:        v }); } }),
                    el(ToggleControl, { label: 'Título',               checked: a.showTitle,        onChange: function(v) { set({ showTitle:        v }); } }),
                    el(ToggleControl, { label: 'Extracto',             checked: a.showExcerpt,      onChange: function(v) { set({ showExcerpt:      v }); } }),
                    a.showExcerpt && el(RangeControl, { label: 'Palabras del extracto', value: a.excerptLength, min: 5, max: 80, onChange: function(v) { set({ excerptLength: v }); } }),
                    el(ToggleControl, { label: 'Fecha',                checked: a.showDate,         onChange: function(v) { set({ showDate:         v }); } }),
                    el(ToggleControl, { label: 'Autor',                checked: a.showAuthor,       onChange: function(v) { set({ showAuthor:       v }); } }),
                    el(ToggleControl, { label: 'Categoría',            checked: a.showCategory,     onChange: function(v) { set({ showCategory:     v }); } }),
                    el(ToggleControl, { label: 'Etiquetas',            checked: a.showTags,         onChange: function(v) { set({ showTags:         v }); } }),
                    el(ToggleControl, { label: 'Nº comentarios',       checked: a.showCommentCount, onChange: function(v) { set({ showCommentCount: v }); } }),
                    el('div', { style: { borderTop: '1px solid #eee', paddingTop: '12px', marginTop: '4px' } },
                        el('p', { style: { fontWeight: '600', fontSize: '12px', margin: '0 0 8px' } }, 'Meta personalizado:'),
                        (a.customMetas || []).map(function(meta, i) {
                            return el('div', { key: i, style: { background: '#f8f8f8', borderRadius: '6px', padding: '8px', marginBottom: '8px' } },
                                el(TextControl, { label: 'Meta key', placeholder: '_precio', value: meta.key,   onChange: function(v) { updMeta(i,'key',v); } }),
                                el(TextControl, { label: 'Etiqueta', placeholder: 'Precio',  value: meta.label, onChange: function(v) { updMeta(i,'label',v); } }),
                                el(Button, { variant: 'tertiary', isDestructive: true, onClick: function() { delMeta(i); }, style: { fontSize: '11px' } }, '✕ Eliminar')
                            );
                        }),
                        el(Button, { variant: 'secondary', onClick: addMeta, style: { width: '100%', justifyContent: 'center', marginTop: '4px' } }, '+ Agregar meta')
                    )
                ),

                // ── Botón Ver más ────────────────────────────────────
                el(PanelBody, { title: '🔗 Botón "Ver más"', initialOpen: false },
                    el(ToggleControl, {
                        label: 'Mostrar botón', checked: a.showReadMore,
                        onChange: function(v) { set({ showReadMore: v }); },
                    }),
                    a.showReadMore && el(TextControl, {
                        label: 'Texto', value: a.readMoreText,
                        onChange: function(v) { set({ readMoreText: v }); },
                    })
                ),

                // ── Opciones de banner ───────────────────────────────
                a.layout === 'banner' && el(PanelBody, { title: '🖼 Opciones de banner', initialOpen: false },
                    el(RangeControl, { label: 'Altura (px)', value: a.bannerHeight, min: 200, max: 900, step: 10, onChange: function(v) { set({ bannerHeight: v }); } })
                ),

                // ── Opciones de carrusel ─────────────────────────────
                a.layout === 'carousel' && el(PanelBody, { title: '🎠 Opciones de carrusel', initialOpen: false },
                    el(RangeControl, { label: 'Posts por vista', value: a.carouselPerView, min: 1, max: 5, onChange: function(v) { set({ carouselPerView: v }); } }),
                    el(ToggleControl, { label: 'Autoplay', checked: a.carouselAutoplay, onChange: function(v) { set({ carouselAutoplay: v }); } }),
                    a.carouselAutoplay && el(RangeControl, { label: 'Intervalo (ms)', value: a.carouselInterval, min: 1000, max: 10000, step: 500, onChange: function(v) { set({ carouselInterval: v }); } })
                ),

                // ════════════════════════════════════════════════════
                // ── DISEÑO — General ─────────────────────────────────
                el(PanelBody, { title: '🎨 Diseño — General', initialOpen: false },
                    el(RangeControl, {
                        label: 'Gap entre tarjetas (px)', value: a.gap, min: 0, max: 60,
                        onChange: function(v) { set({ gap: v }); },
                    }),
                    el(RangeControl, {
                        label: 'Radio de esquinas (px)', value: a.cardRadius, min: 0, max: 32,
                        onChange: function(v) { set({ cardRadius: v }); },
                    }),
                    el(RadioControl, {
                        label: 'Sombra',
                        selected: a.cardShadow,
                        options: [
                            { label: 'Sin sombra',   value: 'none' },
                            { label: 'Sutil',        value: 'sm'   },
                            { label: 'Media',        value: 'md'   },
                            { label: 'Grande',       value: 'lg'   },
                            { label: 'Extra grande', value: 'xl'   },
                        ],
                        onChange: function(v) { set({ cardShadow: v }); },
                    })
                ),

                // ── DISEÑO — Imagen ──────────────────────────────────
                el(PanelBody, { title: '🎨 Diseño — Imagen', initialOpen: false },
                    el(RadioControl, {
                        label: 'Proporción de imagen',
                        selected: a.imgRatio,
                        options: [
                            { label: '16:9 — Panorámico',  value: '16/9' },
                            { label: '4:3 — Estándar',     value: '4/3'  },
                            { label: '3:2 — Foto',         value: '3/2'  },
                            { label: '1:1 — Cuadrado',     value: '1/1'  },
                            { label: '21:9 — Cine',        value: '21/9' },
                        ],
                        onChange: function(v) { set({ imgRatio: v }); },
                    })
                ),

                // ── DISEÑO — Overlay (solo si overlay) ───────────────
                a.cardStyle === 'overlay' && el(PanelBody, { title: '🎨 Diseño — Overlay', initialOpen: false },
                    el(RangeControl, {
                        label: 'Intensidad del gradiente (%)', value: a.overlayGradient, min: 20, max: 100,
                        onChange: function(v) { set({ overlayGradient: v }); },
                    }),
                    colorField('Color de fondo de la card', a.overlayCardBg, function(v) { set({ overlayCardBg: v }); })
                ),

                // ── DISEÑO — Card básica (solo si card-basic) ────────
                a.cardStyle === 'card-basic' && el(PanelBody, { title: '🎨 Diseño — Card básica', initialOpen: false },
                    colorField('Color de fondo de la tarjeta', a.cardBg, function(v) { set({ cardBg: v }); })
                ),

                // ── DISEÑO — Categoría ───────────────────────────────
                el(PanelBody, { title: '🎨 Diseño — Badge de categoría', initialOpen: false },
                    colorField('Color de fondo del badge', a.catBg, function(v) { set({ catBg: v }); }),
                    colorField('Color de texto del badge', a.catColor, function(v) { set({ catColor: v }); }),
                    el(RangeControl, {
                        label: 'Radio del badge (px)', value: a.catRadius, min: 0, max: 24,
                        onChange: function(v) { set({ catRadius: v }); },
                    })
                ),

                // ── DISEÑO — Tipografía ──────────────────────────────
                el(PanelBody, { title: '🎨 Diseño — Tipografía del título', initialOpen: false },
                    el(RangeControl, {
                        label: 'Tamaño del título (0 = automático)', value: a.titleSize, min: 0, max: 48,
                        onChange: function(v) { set({ titleSize: v }); },
                    }),
                    el(SelectControl, {
                        label: 'Peso del título', value: a.titleWeight,
                        options: [
                            { label: 'Light (300)',     value: '300' },
                            { label: 'Normal (400)',    value: '400' },
                            { label: 'Medium (500)',    value: '500' },
                            { label: 'Semi bold (600)', value: '600' },
                            { label: 'Bold (700)',      value: '700' },
                            { label: 'Extra bold (800)', value: '800' },
                            { label: 'Black (900)',     value: '900' },
                        ],
                        onChange: function(v) { set({ titleWeight: v }); },
                    })
                ),

                // ── DISEÑO — Botón ───────────────────────────────────
                a.showReadMore && el(PanelBody, { title: '🎨 Diseño — Botón "Ver más"', initialOpen: false },
                    el(RadioControl, {
                        label: 'Estilo del botón',
                        selected: a.rmStyle,
                        options: [
                            { label: 'Enlace de texto →',   value: 'link'        },
                            { label: 'Botón sólido',        value: 'btn'         },
                            { label: 'Botón con borde',     value: 'btn-outline' },
                        ],
                        onChange: function(v) { set({ rmStyle: v }); },
                    }),
                    a.rmStyle !== 'link' && el(Fragment, null,
                        colorField('Color del botón', a.rmBg, function(v) { set({ rmBg: v }); }),
                        colorField('Color del texto', a.rmColor, function(v) { set({ rmColor: v }); }),
                        el(RangeControl, {
                            label: 'Radio del botón (px)', value: a.rmRadius, min: 0, max: 40,
                            onChange: function(v) { set({ rmRadius: v }); },
                        })
                    )
                )

            ); // end inspector

            return el(Fragment, null,
                inspector,
                el('div', { className: 'pltb-editor-preview' }, buildPreview(a))
            );
        },

        save: function () { return null; },
    });

})();
