(function () {
    'use strict';

    var wp                = window.wp;
    var el                = wp.element.createElement;
    var Fragment          = wp.element.Fragment;
    var useState          = wp.element.useState;
    var useEffect         = wp.element.useEffect;
    var registerBlockType = wp.blocks.registerBlockType;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var MediaUpload       = wp.blockEditor.MediaUpload;
    var PanelBody         = wp.components.PanelBody;
    var SelectControl     = wp.components.SelectControl;
    var RangeControl      = wp.components.RangeControl;
    var TextControl       = wp.components.TextControl;
    var Button            = wp.components.Button;
    var Notice            = wp.components.Notice;

    var svgSupport = window.tblIconsTbData && window.tblIconsTbData.svgSupport;

    registerBlockType('tulbrand/icons-tb', {
        title:       'Icons TB',
        description: 'Icono de Font Awesome o SVG propio con color, tamaño, alineación e hipervínculo.',
        icon:        'star-filled',
        category:    'widgets',
        keywords:    ['icon', 'svg', 'fontawesome', 'fa', 'tulbrand'],

        supports: {
            html:  false,
            color: {
                text:       true,
                background: true,
                gradients:  false,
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

        attributes: {
            iconType:   { type: 'string', default: 'fontawesome' },
            faClass:    { type: 'string', default: 'fa-solid fa-star' },
            svgId:      { type: 'number', default: 0 },
            svgUrl:     { type: 'string', default: '' },
            iconSize:   { type: 'number', default: 48 },
            iconUrl:    { type: 'string', default: '' },
            linkTarget: { type: 'string', default: '_self' },
            align:      { type: 'string', default: 'center' },
        },

        edit: function (props) {
            var attrs = props.attributes;
            var set   = props.setAttributes;

            // ── SVG inline cache para el preview ─────────────────────────
            // Fetch del SVG como texto para renderizar inline (igual que PHP),
            // de modo que fill: currentColor aplica el color nativo de Gutenberg.
            var svgState    = useState({ id: 0, html: '' });
            var svgCache    = svgState[0];
            var setSvgCache = svgState[1];

            useEffect(function () {
                if (attrs.iconType !== 'svg' || !attrs.svgUrl) {
                    setSvgCache({ id: 0, html: '' });
                    return;
                }
                if (attrs.svgId === svgCache.id && svgCache.html) {
                    return; // ya cargado
                }
                window.fetch(attrs.svgUrl)
                    .then(function (r) { return r.text(); })
                    .then(function (text) {
                        var html = text
                            .replace(/<\?xml[^>]*\?>/gi, '')
                            .replace(/<!DOCTYPE[^>]*>/gi, '')
                            .replace(/<script[\s\S]*?<\/script>/gi, '');
                        setSvgCache({ id: attrs.svgId, html: html });
                    })
                    .catch(function () {});
            }, [attrs.svgId, attrs.svgUrl, attrs.iconType]);

            // ── Panel: Icono ─────────────────────────────────────────────
            var panelIcon = el(
                PanelBody,
                { title: 'Icono', initialOpen: true },

                el(SelectControl, {
                    label:    'Tipo',
                    value:    attrs.iconType,
                    options:  [
                        { label: 'Font Awesome', value: 'fontawesome' },
                        { label: 'SVG propio',   value: 'svg'         },
                    ],
                    onChange: function (v) { set({ iconType: v }); },
                }),

                // ── Font Awesome ─────────────────────────────────────────
                attrs.iconType === 'fontawesome' && el(Fragment, null,
                    el(TextControl, {
                        label:       'Clase Font Awesome',
                        value:       attrs.faClass,
                        onChange:    function (v) { set({ faClass: v }); },
                        placeholder: 'fa-solid fa-star',
                        help:        'Ej: fa-solid fa-home  ·  fa-brands fa-instagram  ·  fa-regular fa-heart',
                    }),
                    el('div', { className: 'tbl-icons-fa-preview' },
                        el('i', { className: attrs.faClass || 'fa-solid fa-star' })
                    )
                ),

                // ── SVG ──────────────────────────────────────────────────
                attrs.iconType === 'svg' && el(
                    'div',
                    { className: 'tbl-icons-media-wrap' },
                    !svgSupport && el(Notice, {
                        status:        'warning',
                        isDismissible: false,
                    }, 'Activa "Compatibilidad SVG" en TulBrand CMS → Generales para subir archivos .svg.'),

                    attrs.svgUrl && el('img', {
                        src:       attrs.svgUrl,
                        className: 'tbl-icons-svg-thumb',
                        alt:       '',
                    }),

                    svgSupport && el(MediaUpload, {
                        onSelect:     function (media) { set({ svgId: media.id, svgUrl: media.url }); },
                        allowedTypes: ['image/svg+xml'],
                        value:        attrs.svgId || null,
                        render:       function (obj) {
                            return el(Button, {
                                onClick:   obj.open,
                                variant:   'secondary',
                                isSmall:   true,
                                className: 'tbl-icons-upload-btn',
                            }, attrs.svgId ? 'Cambiar SVG' : '+ Subir / Elegir SVG');
                        },
                    }),

                    attrs.svgId ? el(Button, {
                        onClick:       function () { set({ svgId: 0, svgUrl: '' }); },
                        isDestructive: true,
                        isSmall:       true,
                        className:     'tbl-icons-remove-btn',
                    }, 'Quitar') : null
                ),

                el(RangeControl, {
                    label:    'Tamaño (px)',
                    value:    attrs.iconSize,
                    min:      12,
                    max:      300,
                    step:     1,
                    onChange: function (v) { set({ iconSize: v }); },
                }),

                el(SelectControl, {
                    label:    'Alineación',
                    value:    attrs.align,
                    options:  [
                        { label: 'Izquierda', value: 'left'   },
                        { label: 'Centro',    value: 'center' },
                        { label: 'Derecha',   value: 'right'  },
                    ],
                    onChange: function (v) { set({ align: v }); },
                })
            );

            // ── Panel: Enlace ────────────────────────────────────────────
            var panelLink = el(
                PanelBody,
                { title: 'Enlace', initialOpen: false },

                el(TextControl, {
                    label:       'URL',
                    value:       attrs.iconUrl,
                    onChange:    function (v) { set({ iconUrl: v }); },
                    placeholder: 'https://',
                    type:        'url',
                }),

                el(SelectControl, {
                    label:    'Abrir en',
                    value:    attrs.linkTarget,
                    options:  [
                        { label: 'Misma pestaña', value: '_self'  },
                        { label: 'Nueva pestaña', value: '_blank' },
                    ],
                    onChange: function (v) { set({ linkTarget: v }); },
                })
            );

            // ── Editor preview ───────────────────────────────────────────
            var iconNode;
            var alignMap = { left: 'flex-start', center: 'center', right: 'flex-end' };

            if (attrs.iconType === 'fontawesome') {
                // FA: renderiza <i> con la clase — Font Awesome CSS disponible vía
                // enqueue_block_assets que inyecta estilos en el canvas iframe.
                iconNode = el('i', {
                    className: attrs.faClass || 'fa-solid fa-star',
                    style:     { fontSize: attrs.iconSize + 'px', lineHeight: 1 },
                });
            } else {
                // SVG: inline vía dangerouslySetInnerHTML para que fill:currentColor
                // aplique el color nativo de Gutenberg, igual que en el render PHP.
                if (svgCache.html) {
                    iconNode = el('span', {
                        className:               'tbl-icon-svg-inline',
                        dangerouslySetInnerHTML: { __html: svgCache.html },
                        style: {
                            display: 'block',
                            width:   attrs.iconSize + 'px',
                            height:  attrs.iconSize + 'px',
                        },
                    });
                } else if (attrs.svgUrl) {
                    iconNode = el('img', {
                        src:   attrs.svgUrl,
                        style: { width: attrs.iconSize + 'px', height: attrs.iconSize + 'px', display: 'block' },
                        alt:   '',
                    });
                } else {
                    iconNode = el('span', { className: 'tbl-icons-empty' }, 'Elige un SVG →');
                }
            }

            var preview = el(
                'div',
                {
                    className: 'tbl-icons-wrapper',
                    style:     { justifyContent: alignMap[attrs.align] || 'center' },
                },
                el('span', { className: 'tbl-icon-inner' }, iconNode)
            );

            return el(
                Fragment,
                null,
                el(InspectorControls, null, panelIcon, panelLink),
                preview
            );
        },

        save: function () {
            return null;
        },
    });
})();
