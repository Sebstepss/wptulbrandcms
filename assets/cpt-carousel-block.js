/**
 * TulBrand CMS — Bloque Gutenberg: CPT Carousel
 * Compatible con WordPress 6.x / Gutenberg moderno.
 */
(function (wp) {
    'use strict';

    var el = wp.element.createElement;
    var __ = wp.i18n.__;
    var registerBT = wp.blocks.registerBlockType;
    var useBlockProps = wp.blockEditor.useBlockProps;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var PanelBody = wp.components.PanelBody;
    var PanelRow = wp.components.PanelRow;
    var SelectControl = wp.components.SelectControl;
    var RangeControl = wp.components.RangeControl;
    var ToggleControl = wp.components.ToggleControl;
    var TextControl = wp.components.TextControl;
    var CheckboxControl = wp.components.CheckboxControl;
    var Spinner = wp.components.Spinner;

    var cptData = window.tulbrandCPTData || { cpts: [], restUrl: '', nonce: '' };
    var cpts = cptData.cpts || [];

    // Colores de preset rápidos
    var colorPresets = ['#000000', '#ffffff', '#111827', '#374151', '#6b7280', '#ef4444', '#f97316', '#eab308', '#22c55e', '#3b82f6', '#8b5cf6', '#ec4899'];

    /* =========================================================
       Registro del bloque
       ========================================================= */
    registerBT('tulbrand/cpt-carousel', {
        title: 'CPT Carousel',
        description: 'Muestra los items de un Custom Post Type en un carousel personalizable.',
        category: 'widgets',
        icon: el('svg', { xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: '2' },
            el('rect', { x: '2', y: '7', width: '20', height: '10', rx: '2' }),
            el('path', { d: 'M12 3v4M12 17v4M5 12H2M22 12h-3' })
        ),
        keywords: ['carousel', 'slider', 'cpt', 'custom post', 'tulbrand'],
        supports: { html: false, align: ['wide', 'full'] },

        attributes: {
            cptSlug: { type: 'string', default: '' },
            fields: { type: 'array', default: [], items: { type: 'string' } },
            postsPerPage: { type: 'number', default: 5 },
            autoPlay: { type: 'boolean', default: true },
            autoPlaySpeed: { type: 'number', default: 4000 },
            showTitle: { type: 'boolean', default: true },
            showExcerpt: { type: 'boolean', default: false },
            showImage: { type: 'boolean', default: true },
            showButton: { type: 'boolean', default: false },
            clickableItem: { type: 'boolean', default: false },
            buttonText: { type: 'string', default: 'Ver más' },
            cardBg: { type: 'string', default: '#ffffff' },
            cardRadius: { type: 'number', default: 12 },
            cardPadding: { type: 'number', default: 24 },
            // Título
            titleTag: { type: 'string', default: 'h3' },
            titleColor: { type: 'string', default: '' },
            // Texto
            textColor: { type: 'string', default: '' },
            accentColor: { type: 'string', default: '#000000' },
            // Layout
            slidesVisible: { type: 'number', default: 3 },
            gap: { type: 'number', default: 24 },
            // Imagen
            imgAspect: { type: 'string', default: 'custom' },
            imgHeight: { type: 'number', default: 220 },
            imgFit: { type: 'string', default: 'cover' },
            imgBorderW: { type: 'number', default: 0 },
            imgBorderColor: { type: 'string', default: '#cccccc' },
            imgBorderRadius: { type: 'number', default: -1 }, // -1 = heredar cardRadius
            // Navegación
            navStyle: { type: 'string', default: 'dots' },
            navColor: { type: 'string', default: '#000000' },
        },

        edit: EditComponent,
        save: function () { return null; }, // Server-side render
    });

    /* =========================================================
       Componente de edición
       ========================================================= */
    function EditComponent(props) {
        var attrs = props.attributes;
        var setAttr = props.setAttributes;
        var blockProps = useBlockProps({ className: 'tbl-cpt-carousel-editor-wrap' });

        var cptOptions = [{ label: '— Selecciona un CPT —', value: '' }]
            .concat(cpts.map(function (c) {
                return { label: c.label + ' (' + c.slug + ')', value: c.slug };
            }));

        var selectedCPT = null;
        if (attrs.cptSlug) {
            selectedCPT = cpts.find(function (c) { return c.slug === attrs.cptSlug; }) || null;
        }
        var availableFields = selectedCPT ? (selectedCPT.fields || []) : [];
        var previewItems = useCPTPreview(attrs);

        /* --- Inspector --- */
        var inspector = el(InspectorControls, null,

            // ---- CPT & Datos ----
            el(PanelBody, { title: '📦 Datos del CPT', initialOpen: true },
                el(SelectControl, {
                    label: 'Custom Post Type',
                    value: attrs.cptSlug,
                    options: cptOptions,
                    onChange: function (v) { setAttr({ cptSlug: v, fields: [] }); }
                }),
                attrs.cptSlug && el(RangeControl, {
                    label: 'Máx. items a mostrar',
                    value: attrs.postsPerPage,
                    min: 1, max: 50,
                    onChange: function (v) { setAttr({ postsPerPage: v }); }
                }),
                attrs.cptSlug && availableFields.length > 0 && el('div', { style: { marginTop: '12px' } },
                    el('p', { style: { fontWeight: '600', marginBottom: '8px', fontSize: '12px', textTransform: 'uppercase', color: '#374151' } }, 'Campos a mostrar'),
                    availableFields.map(function (field) {
                        var isChecked = attrs.fields.indexOf(field.key) !== -1;
                        return el(CheckboxControl, {
                            key: field.key,
                            label: field.label + ' [' + field.type + ']',
                            checked: isChecked,
                            onChange: function (checked) {
                                var newFields = isChecked
                                    ? attrs.fields.filter(function (k) { return k !== field.key; })
                                    : attrs.fields.concat([field.key]);
                                setAttr({ fields: newFields });
                            }
                        });
                    })
                )
            ),

            // ---- Contenido ----
            el(PanelBody, { title: '📝 Contenido de las tarjetas', initialOpen: false },
                el(ToggleControl, { label: 'Mostrar imagen destacada', checked: attrs.showImage, onChange: function (v) { setAttr({ showImage: v }); } }),
                el(ToggleControl, { label: 'Mostrar título', checked: attrs.showTitle, onChange: function (v) { setAttr({ showTitle: v }); } }),
                el(ToggleControl, { label: 'Mostrar resumen', checked: attrs.showExcerpt, onChange: function (v) { setAttr({ showExcerpt: v }); } }),
                el(ToggleControl, { label: 'Mostrar botón "Ver más"', checked: attrs.showButton, onChange: function (v) { setAttr({ showButton: v }); } }),
                attrs.showButton && el(TextControl, { label: 'Texto del botón', value: attrs.buttonText, onChange: function (v) { setAttr({ buttonText: v }); } }),
                el(ToggleControl, {
                    label: 'Item completo clickeable → single post',
                    checked: attrs.clickableItem,
                    onChange: function (v) { setAttr({ clickableItem: v }); },
                    help: 'Al activar, toda la tarjeta enlaza al post individual.'
                })
            ),

            // ---- Título ----
            el(PanelBody, { title: '🔤 Título', initialOpen: false },
                el(SelectControl, {
                    label: 'Etiqueta HTML (semántica)',
                    value: attrs.titleTag,
                    options: [
                        { label: 'H1 — Título principal', value: 'h1' },
                        { label: 'H2 — Título sección', value: 'h2' },
                        { label: 'H3 — Subtítulo (por defecto)', value: 'h3' },
                        { label: 'H4 — Sub-subtítulo', value: 'h4' },
                        { label: 'H5', value: 'h5' },
                        { label: 'H6', value: 'h6' },
                    ],
                    onChange: function (v) { setAttr({ titleTag: v }); },
                    help: 'El tamaño y peso los controla el tema activo del sitio.'
                }),
                el('p', { style: { fontWeight: '600', marginBottom: '6px', fontSize: '12px', textTransform: 'uppercase', color: '#374151', marginTop: '12px' } }, 'Color del título'),
                el('div', { style: { display: 'flex', flexWrap: 'wrap', gap: '6px', marginBottom: '6px' } },
                    colorPresets.map(function (c) {
                        return el('button', {
                            key: c,
                            onClick: function () { setAttr({ titleColor: c }); },
                            style: {
                                width: '24px', height: '24px', borderRadius: '50%',
                                background: c, border: attrs.titleColor === c ? '3px solid #111' : '2px solid #ccc',
                                cursor: 'pointer', padding: '0'
                            }
                        });
                    })
                ),
                el(TextControl, { label: 'HEX manual', value: attrs.titleColor, onChange: function (v) { setAttr({ titleColor: v }); } })
            ),

            // ---- Texto / Resumen ----
            el(PanelBody, { title: '📄 Color de texto y acento', initialOpen: false },
                el('p', { style: { fontWeight: '600', marginBottom: '6px', fontSize: '12px', textTransform: 'uppercase', color: '#374151' } }, 'Color del texto / resumen'),
                el('div', { style: { display: 'flex', flexWrap: 'wrap', gap: '6px', marginBottom: '6px' } },
                    colorPresets.map(function (c) {
                        return el('button', {
                            key: c,
                            onClick: function () { setAttr({ textColor: c }); },
                            style: {
                                width: '24px', height: '24px', borderRadius: '50%',
                                background: c, border: attrs.textColor === c ? '3px solid #111' : '2px solid #ccc',
                                cursor: 'pointer', padding: '0'
                            }
                        });
                    })
                ),
                el(TextControl, { label: 'Color texto (HEX)', value: attrs.textColor, onChange: function (v) { setAttr({ textColor: v }); } }),
                el('p', { style: { fontWeight: '600', marginBottom: '6px', fontSize: '12px', textTransform: 'uppercase', color: '#374151', marginTop: '12px' } }, 'Color de acento / botón'),
                el(TextControl, { label: 'Color acento (HEX)', value: attrs.accentColor, onChange: function (v) { setAttr({ accentColor: v }); } })
            ),

            // ---- Imagen ----
            el(PanelBody, { title: '🖼️ Imagen', initialOpen: false },
                el(SelectControl, {
                    label: 'Proporción de imagen',
                    value: attrs.imgAspect,
                    options: [
                        { label: 'Personalizada (altura libre)', value: 'custom' },
                        { label: 'Cuadrada 1:1', value: '1/1' },
                        { label: 'Retrato 4:5', value: '4/5' },
                        { label: 'Panorámica 16:9', value: '16/9' },
                        { label: 'Superwide 21:9', value: '21/9' },
                        { label: 'Banner 9:3', value: '9/3' },
                        { label: 'Paisaje 4:3', value: '4/3' },
                        { label: 'Golden ratio 1.618:1', value: '1618/1000' },
                    ],
                    onChange: function (v) { setAttr({ imgAspect: v }); }
                }),
                attrs.imgAspect === 'custom' && el(RangeControl, {
                    label: 'Altura de imagen (px)',
                    value: attrs.imgHeight,
                    min: 80, max: 600,
                    onChange: function (v) { setAttr({ imgHeight: v }); }
                }),
                el(SelectControl, {
                    label: 'Ajuste de imagen',
                    value: attrs.imgFit,
                    options: [
                        { label: 'Cover (recortar)', value: 'cover' },
                        { label: 'Contain (contener)', value: 'contain' },
                        { label: 'Fill (estirar)', value: 'fill' },
                    ],
                    onChange: function (v) { setAttr({ imgFit: v }); }
                }),
                el(RangeControl, {
                    label: 'Grosor del borde (px)',
                    value: attrs.imgBorderW,
                    min: 0, max: 12,
                    onChange: function (v) { setAttr({ imgBorderW: v }); }
                }),
                attrs.imgBorderW > 0 && el(TextControl, {
                    label: 'Color del borde (HEX)',
                    value: attrs.imgBorderColor,
                    onChange: function (v) { setAttr({ imgBorderColor: v }); }
                }),
                el(RangeControl, {
                    label: 'Radio del borde imagen (px, -1 = heredar tarjeta)',
                    value: attrs.imgBorderRadius,
                    min: -1, max: 120,
                    onChange: function (v) { setAttr({ imgBorderRadius: v }); }
                })
            ),

            // ---- Layout ----
            el(PanelBody, { title: '📐 Layout del Carousel', initialOpen: false },
                el(RangeControl, { label: 'Slides visibles (escritorio)', value: attrs.slidesVisible, min: 1, max: 6, onChange: function (v) { setAttr({ slidesVisible: v }); } }),
                el(RangeControl, { label: 'Separación entre tarjetas (px)', value: attrs.gap, min: 0, max: 60, onChange: function (v) { setAttr({ gap: v }); } })
            ),

            // ---- Autoplay ----
            el(PanelBody, { title: '▶️ Autoplay', initialOpen: false },
                el(ToggleControl, { label: 'Reproducción automática', checked: attrs.autoPlay, onChange: function (v) { setAttr({ autoPlay: v }); } }),
                attrs.autoPlay && el(RangeControl, { label: 'Velocidad (ms)', value: attrs.autoPlaySpeed, min: 1000, max: 10000, step: 500, onChange: function (v) { setAttr({ autoPlaySpeed: v }); } })
            ),

            // ---- Navegación ----
            el(PanelBody, { title: '🎛️ Navegación', initialOpen: false },
                el(SelectControl, {
                    label: 'Tipo de navegación',
                    value: attrs.navStyle,
                    options: [
                        { label: 'Puntos (dots)', value: 'dots' },
                        { label: 'Flechas (arrows)', value: 'arrows' },
                        { label: 'Ambos', value: 'both' },
                        { label: 'Sin navegación', value: 'none' },
                    ],
                    onChange: function (v) { setAttr({ navStyle: v }); }
                }),
                el('p', { style: { fontWeight: '600', marginBottom: '6px', fontSize: '12px', textTransform: 'uppercase', color: '#374151' } }, 'Color de navegación'),
                el('div', { style: { display: 'flex', flexWrap: 'wrap', gap: '6px', marginBottom: '8px' } },
                    colorPresets.map(function (c) {
                        return el('button', {
                            key: c,
                            onClick: function () { setAttr({ navColor: c }); },
                            style: {
                                width: '24px', height: '24px', borderRadius: '50%',
                                background: c, border: attrs.navColor === c ? '3px solid #111' : '2px solid #ccc',
                                cursor: 'pointer', padding: '0'
                            }
                        });
                    })
                ),
                el(TextControl, { label: 'HEX manual', value: attrs.navColor, onChange: function (v) { setAttr({ navColor: v }); } })
            ),

            // ---- Estilo de tarjetas ----
            el(PanelBody, { title: '🎨 Estilo de tarjetas', initialOpen: false },
                el('p', { style: { fontWeight: '600', marginBottom: '6px', fontSize: '12px', textTransform: 'uppercase' } }, 'Fondo de tarjeta'),
                el('div', { style: { display: 'flex', flexWrap: 'wrap', gap: '6px', marginBottom: '8px' } },
                    colorPresets.map(function (c) {
                        return el('button', {
                            key: c,
                            onClick: function () { setAttr({ cardBg: c }); },
                            style: {
                                width: '24px', height: '24px', borderRadius: '50%',
                                background: c, border: attrs.cardBg === c ? '3px solid #111' : '2px solid #ccc',
                                cursor: 'pointer', padding: '0'
                            }
                        });
                    })
                ),
                el(TextControl, { label: 'Fondo (HEX)', value: attrs.cardBg, onChange: function (v) { setAttr({ cardBg: v }); } }),
                el(RangeControl, { label: 'Bordes redondeados (px)', value: attrs.cardRadius, min: 0, max: 40, onChange: function (v) { setAttr({ cardRadius: v }); } }),
                el(RangeControl, { label: 'Padding interior (px)', value: attrs.cardPadding, min: 0, max: 60, onChange: function (v) { setAttr({ cardPadding: v }); } })
            )
        );

        /* --- Preview --- */
        var preview = renderEditorPreview(attrs, previewItems, selectedCPT);

        return el('div', blockProps, inspector, preview);
    }

    /* =========================================================
       Hook: cargar items del CPT
       ========================================================= */
    function useCPTPreview(attrs) {
        var data = wp.element.useState({ items: [], loading: false, error: null });
        var state = data[0];
        var setState = data[1];

        wp.element.useEffect(function () {
            if (!attrs.cptSlug) {
                setState({ items: [], loading: false, error: null });
                return;
            }
            setState({ items: [], loading: true, error: null });

            fetch(cptData.restUrl + '/cpt-items/' + attrs.cptSlug + '?per_page=' + attrs.postsPerPage, {
                headers: { 'X-WP-Nonce': cptData.nonce }
            })
                .then(function (r) { return r.json(); })
                .then(function (d) { setState({ items: d.items || [], loading: false, error: null }); })
                .catch(function () { setState({ items: [], loading: false, error: 'No se pudo cargar el preview.' }); });
        }, [attrs.cptSlug, attrs.postsPerPage]);

        return state;
    }

    /* =========================================================
       Render preview en el editor
       ========================================================= */
    function getImgStyle(attrs) {
        var style = { width: '100%', height: '100%', objectFit: attrs.imgFit, display: 'block' };
        return style;
    }

    function getImgWrapStyle(attrs) {
        var imgRadius = attrs.imgBorderRadius >= 0
            ? attrs.imgBorderRadius + 'px'
            : Math.max(0, attrs.cardRadius - 4) + 'px';

        var style = {
            marginBottom: '12px',
            width: '100%',
            overflow: 'hidden',
            borderRadius: imgRadius,
        };

        if (attrs.imgAspect && attrs.imgAspect !== 'custom') {
            style.aspectRatio = attrs.imgAspect;
        } else {
            style.height = (attrs.imgHeight || 220) + 'px';
        }

        if (attrs.imgBorderW > 0) {
            style.border = attrs.imgBorderW + 'px solid ' + attrs.imgBorderColor;
        }

        return style;
    }

    function renderEditorPreview(attrs, previewState, selectedCPT) {
        var cardStyle = {
            background: attrs.cardBg,
            borderRadius: attrs.cardRadius + 'px',
            padding: attrs.cardPadding + 'px',
            boxSizing: 'border-box',
            flexShrink: '0',
            flex: '1',
            minWidth: '0',
            overflow: 'hidden',
            cursor: attrs.clickableItem ? 'pointer' : 'default',
            position: 'relative',
        };

        if (!attrs.cptSlug) {
            return el('div', {
                style: {
                    padding: '48px 24px', textAlign: 'center', background: '#f9fafb',
                    borderRadius: '12px', border: '2px dashed #e5e7eb', color: '#9ca3af'
                }
            },
                el('div', { style: { fontSize: '40px', marginBottom: '12px' } }, '🗂️'),
                el('p', { style: { fontSize: '15px', fontWeight: '600', color: '#374151', margin: '0 0 6px' } }, 'CPT Carousel — TulBrand'),
                el('p', { style: { fontSize: '13px', margin: 0 } }, 'Selecciona un Custom Post Type en el panel lateral →')
            );
        }

        if (previewState.loading) {
            return el('div', { style: { padding: '32px', textAlign: 'center', color: '#6b7280' } },
                el(Spinner),
                el('p', null, 'Cargando items del CPT…')
            );
        }

        if (previewState.error) {
            return el('div', { style: { padding: '24px', color: '#b91c1c', background: '#fee2e2', borderRadius: '8px' } }, previewState.error);
        }

        if (previewState.items.length === 0) {
            return el('div', { style: { padding: '32px', textAlign: 'center', color: '#9ca3af', background: '#f3f4f6', borderRadius: '12px' } },
                el('p', null, 'No hay items publicados en este CPT todavía.')
            );
        }

        var previewCount = Math.min(previewState.items.length, attrs.slidesVisible || 3);
        var items = previewState.items.slice(0, previewCount);
        var gap = attrs.gap || 24;
        var imgWrapStyle = getImgWrapStyle(attrs);
        var imgStyle = getImgStyle(attrs);
        var titleTag = attrs.titleTag || 'h3';
        // Solo aplicar color si el usuario lo eligió explícitamente (no vacío)
        var titleStyle = attrs.titleColor ? { color: attrs.titleColor } : {};
        var textStyle = attrs.textColor ? { color: attrs.textColor } : {};

        return el('div', {
            style: {
                border: '2px solid #e5e7eb', borderRadius: '14px',
                overflow: 'hidden', padding: '16px', background: '#fafafa'
            }
        },
            el('div', { style: { marginBottom: '12px', display: 'flex', alignItems: 'center', gap: '8px' } },
                el('span', {
                    style: {
                        background: '#1d1d1d', color: '#fff', fontSize: '11px', fontWeight: '700',
                        padding: '3px 10px', borderRadius: '20px', letterSpacing: '0.5px', textTransform: 'uppercase'
                    }
                }, 'CPT Carousel · ' + (selectedCPT ? selectedCPT.label : attrs.cptSlug)),
                el('span', { style: { fontSize: '12px', color: '#9ca3af' } }, previewState.items.length + ' items'),
                attrs.clickableItem && el('span', { style: { fontSize: '11px', color: '#3b82f6', fontWeight: '600' } }, '🔗 Item clickeable')
            ),

            el('div', { style: { display: 'flex', gap: gap + 'px', overflow: 'hidden' } },
                items.map(function (item) {
                    return el('div', { key: item.id, style: cardStyle },
                        attrs.clickableItem && el('div', {
                            style: {
                                position: 'absolute', top: 0, left: 0, right: 0, bottom: 0,
                                zIndex: 1, cursor: 'pointer'
                            }
                        }),

                        attrs.showImage && item.thumbnail && el('div', { style: imgWrapStyle },
                            el('img', { src: item.thumbnail, alt: item.title, style: imgStyle })
                        ),
                        attrs.showImage && !item.thumbnail && el('div', {
                            style: Object.assign({}, imgWrapStyle, {
                                background: '#e5e7eb', display: 'flex', alignItems: 'center',
                                justifyContent: 'center', color: '#d1d5db', fontSize: '32px'
                            })
                        }, '🖼'),

                        attrs.showTitle && el(titleTag, { style: titleStyle }, item.title),

                        attrs.showExcerpt && item.excerpt && el('p', {
                            style: textStyle
                        }, item.excerpt.replace(/<[^>]+>/g, '').substring(0, 120) + '…'),

                        attrs.fields.length > 0 && el('div', { style: { display: 'flex', flexDirection: 'column', gap: '6px', marginTop: '6px' } },
                            attrs.fields.map(function (fieldKey) {
                                var val = item[fieldKey];
                                if (!val) return null;
                                var isImg = /\.(jpg|jpeg|png|gif|svg|webp)(\?.*)?$/i.test(val);
                                if (isImg) {
                                    return el('img', { key: fieldKey, src: val, alt: fieldKey, style: { width: '100%', borderRadius: '6px' } });
                                }
                                return el('p', { key: fieldKey, style: { fontSize: '12px', color: attrs.textColor, margin: 0 } }, val);
                            })
                        ),

                        attrs.showButton && el('a', {
                            href: '#', onClick: function (e) { e.preventDefault(); },
                            style: {
                                display: 'inline-block', marginTop: '12px', padding: '8px 18px',
                                background: attrs.accentColor, color: '#fff',
                                borderRadius: Math.min(8, attrs.cardRadius - 2) + 'px',
                                textDecoration: 'none', fontSize: '13px', fontWeight: '600',
                                position: 'relative', zIndex: 2
                            }
                        }, attrs.buttonText)
                    );
                })
            ),

            el('div', {
                style: { textAlign: 'center', marginTop: '14px', fontSize: '12px', color: '#9ca3af' }
            }, '← Preview estático · El carousel completo se verá en el frontend →')
        );
    }

})(window.wp);
