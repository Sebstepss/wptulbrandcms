(function () {
    'use strict';

    var wp                = window.wp;
    var el                = wp.element.createElement;
    var Fragment          = wp.element.Fragment;
    var registerBlockType = wp.blocks.registerBlockType;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var PanelBody         = wp.components.PanelBody;
    var SelectControl     = wp.components.SelectControl;
    var ToggleControl     = wp.components.ToggleControl;
    var RangeControl      = wp.components.RangeControl;
    var TextControl       = wp.components.TextControl;
    var Button            = wp.components.Button;
    var postTypes = (window.tblDaData && window.tblDaData.postTypes) || [
        { label: 'Entradas (post)', value: 'post' },
        { label: 'Páginas (page)',  value: 'page' },
    ];

    var presetOptions = [
        { label: 'Ticker — texto corriente (noticias)', value: 'ticker'   },
        { label: 'Circular — ítems en órbita',          value: 'circular' },
        { label: 'Tarjetas — cards cíclicas',           value: 'cards'    },
    ];

    var sourceOptions = [
        { label: 'Texto personalizado', value: 'custom'   },
        { label: 'Post / CPT',          value: 'posttype' },
    ];

    var fieldOptions = [
        { label: 'Título',             value: 'title'   },
        { label: 'Extracto',           value: 'excerpt' },
        { label: 'Fecha',              value: 'date'    },
        { label: 'Meta personalizado', value: 'meta'    },
    ];

    var directionOptions = [
        { label: 'Izquierda ←', value: 'left'  },
        { label: 'Derecha →',   value: 'right' },
    ];

    var linkTargetOptions = [
        { label: 'Misma pestaña',  value: '_self'  },
        { label: 'Nueva pestaña',  value: '_blank' },
    ];

    registerBlockType('tulbrand/dynamic-animations', {
        title:       'Dynamic Animations',
        description: 'Ítems animados: ticker corriente, órbita circular o tarjetas cíclicas.',
        icon:        'media-interactive',
        category:    'widgets',
        keywords:    ['ticker', 'marquee', 'animation', 'circular', 'cards', 'tulbrand'],

        // ── Supports: Gutenberg genera los controles nativos en la pestaña Styles ──
        supports: {
            html:  false,
            color: {
                text:       true,
                background: true,
                link:       true,
                gradients:  false,
            },
            typography: {
                fontSize:                     true,
                lineHeight:                   true,
                fontFamily:                   true,
                fontWeight:                   true,
                fontStyle:                    true,
                letterSpacing:                true,
                textTransform:                true,
                textDecoration:               true,
                // aliases experimentales para WP < 6.2
                __experimentalFontFamily:     true,
                __experimentalFontWeight:     true,
                __experimentalFontStyle:      true,
                __experimentalLetterSpacing:  true,
                __experimentalTextTransform:  true,
                __experimentalTextDecoration: true,
            },
            spacing: {
                margin:  true,
                padding: true,
            },
            border: {
                radius: true,
                width:  true,
                color:  true,
                style:  true,
            },
            __experimentalBorder: {
                radius: true,
                width:  true,
                color:  true,
                style:  true,
            },
        },

        // ── Atributos propios (los de supports los maneja WP automáticamente) ──
        attributes: {
            // Animación
            preset:           { type: 'string',  default: 'ticker' },
            loop:             { type: 'boolean', default: true     },
            speed:            { type: 'number',  default: 30       },
            direction:        { type: 'string',  default: 'left'   },
            separator:        { type: 'string',  default: ' • '    },
            pauseOnHover:     { type: 'boolean', default: true     },
            // Contenido
            source:           { type: 'string',  default: 'custom' },
            postType:         { type: 'string',  default: 'post'   },
            postCount:        { type: 'number',  default: 10       },
            postField:        { type: 'string',  default: 'title'  },
            metaKey:          { type: 'string',  default: ''       },
            linkTarget:       { type: 'string',  default: '_self'  },
            items:            { type: 'array',   default: [],       items: { type: 'object' } },
        },

        edit: function (props) {
            var attrs = props.attributes;
            var set   = props.setAttributes;

            function addItem() {
                set({ items: attrs.items.concat([{ text: '', url: '' }]) });
            }

            function updateItemText(i, text) {
                var next = attrs.items.slice();
                next[i] = Object.assign({}, next[i], { text: text });
                set({ items: next });
            }

            function updateItemUrl(i, url) {
                var next = attrs.items.slice();
                next[i] = Object.assign({}, next[i], { url: url });
                set({ items: next });
            }

            function removeItem(i) {
                var next = attrs.items.slice();
                next.splice(i, 1);
                set({ items: next });
            }

            // ── Panel Animación (pestaña Settings) ───────────────────────
            var panelAnimation = el(
                PanelBody,
                { title: 'Animación', initialOpen: true },

                el(SelectControl, {
                    label:    'Tipo de animación',
                    value:    attrs.preset,
                    options:  presetOptions,
                    onChange: function (v) { set({ preset: v }); },
                }),

                attrs.preset === 'ticker' && el(SelectControl, {
                    label:    'Dirección',
                    value:    attrs.direction,
                    options:  directionOptions,
                    onChange: function (v) { set({ direction: v }); },
                }),

                el(ToggleControl, {
                    label:    'Loop / Bucle infinito',
                    checked:  attrs.loop,
                    onChange: function (v) { set({ loop: v }); },
                }),

                el(RangeControl, {
                    label:    'Velocidad (segundos por ciclo)',
                    value:    attrs.speed,
                    min:      3,
                    max:      120,
                    step:     1,
                    onChange: function (v) { set({ speed: v }); },
                }),

                attrs.preset === 'ticker' && el(Fragment, null,
                    el(ToggleControl, {
                        label:    'Pausar al pasar el cursor',
                        checked:  attrs.pauseOnHover,
                        onChange: function (v) { set({ pauseOnHover: v }); },
                    }),
                    el(TextControl, {
                        label:    'Separador entre ítems',
                        value:    attrs.separator,
                        onChange: function (v) { set({ separator: v }); },
                    })
                )
            );

            // ── Panel Contenido (pestaña Settings) ───────────────────────
            var panelContent = el(
                PanelBody,
                { title: 'Contenido', initialOpen: true },

                el(SelectControl, {
                    label:    'Fuente de datos',
                    value:    attrs.source,
                    options:  sourceOptions,
                    onChange: function (v) { set({ source: v }); },
                }),

                el(SelectControl, {
                    label:    'Abrir enlace en',
                    value:    attrs.linkTarget,
                    options:  linkTargetOptions,
                    onChange: function (v) { set({ linkTarget: v }); },
                }),

                attrs.source === 'posttype' && el(Fragment, null,
                    el(SelectControl, {
                        label:    'Tipo de contenido',
                        value:    attrs.postType,
                        options:  postTypes,
                        onChange: function (v) { set({ postType: v }); },
                    }),
                    el(RangeControl, {
                        label:    'Cantidad de posts',
                        value:    attrs.postCount,
                        min:      1,
                        max:      50,
                        step:     1,
                        onChange: function (v) { set({ postCount: v }); },
                    }),
                    el(SelectControl, {
                        label:    'Campo a mostrar',
                        value:    attrs.postField,
                        options:  fieldOptions,
                        onChange: function (v) { set({ postField: v }); },
                    }),
                    attrs.postField === 'meta' && el(TextControl, {
                        label:       'Clave del meta',
                        value:       attrs.metaKey,
                        onChange:    function (v) { set({ metaKey: v }); },
                        placeholder: '_nombre_del_meta',
                    })
                ),

                attrs.source === 'custom' && el(
                    'div',
                    { className: 'tbl-da-custom-items' },
                    attrs.items.map(function (item, i) {
                        return el(
                            'div',
                            { key: i, className: 'tbl-da-item-row' },
                            el('div', { className: 'tbl-da-item-fields' },
                                el(TextControl, {
                                    label:       'Ítem ' + (i + 1),
                                    value:       item.text || '',
                                    onChange:    function (v) { updateItemText(i, v); },
                                    placeholder: 'Texto…',
                                }),
                                el(TextControl, {
                                    label:       'URL (opcional)',
                                    value:       item.url || '',
                                    onChange:    function (v) { updateItemUrl(i, v); },
                                    placeholder: 'https://',
                                    type:        'url',
                                    className:   'tbl-da-url-field',
                                })
                            ),
                            el(Button, {
                                isDestructive: true,
                                isSmall:       true,
                                onClick:       function () { removeItem(i); },
                                className:     'tbl-da-remove-btn',
                            }, '✕')
                        );
                    }),
                    el(Button, {
                        variant:   'primary',
                        isSmall:   true,
                        onClick:   addItem,
                        className: 'tbl-da-add-btn',
                    }, '+ Añadir ítem')
                )
            );

            // ── Editor preview ───────────────────────────────────────────
            var previewItems = attrs.source === 'custom'
                ? attrs.items
                : [{ text: '(post 1)', url: '' }, { text: '(post 2)', url: '' }, { text: '(post 3)', url: '' }];

            var previewLabel = presetOptions.find(function (o) { return o.value === attrs.preset; });

            var preview = el(
                'div',
                { className: 'tbl-da-editor-preview tbl-da-preset-' + attrs.preset },
                el('div', { className: 'tbl-da-editor-badge' },
                    (previewLabel ? previewLabel.label : attrs.preset) +
                    ' · ' + (attrs.source === 'custom' ? 'personalizado' : attrs.postType)
                ),
                el(
                    'div',
                    { className: 'tbl-da-editor-items' },
                    previewItems.length > 0
                        ? previewItems.slice(0, 5).map(function (item, i) {
                            return el('div', { key: i, className: 'tbl-da-item' },
                                el('span', null, item.text || '…'),
                                (item.url) ? el('span', { className: 'tbl-da-editor-link-icon' }, ' ↗') : null
                            );
                          })
                        : el('span', { className: 'tbl-da-editor-empty' }, 'Añade ítems o selecciona un origen →')
                )
            );

            return el(
                Fragment,
                null,
                el(InspectorControls, null, panelAnimation, panelContent),
                preview
            );
        },

        save: function () {
            return null; // server-side render via PHP
        },
    });
})();
