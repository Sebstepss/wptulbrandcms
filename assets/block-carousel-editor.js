(function () {
    'use strict';

    var wp = window.wp;
    var el = wp.element.createElement;
    var addFilter = wp.hooks.addFilter;
    var createHigherOrderComponent = wp.compose.createHigherOrderComponent;

    var InspectorControls = wp.blockEditor.InspectorControls;
    var PanelBody = wp.components.PanelBody;
    var ToggleControl = wp.components.ToggleControl;
    var SelectControl = wp.components.SelectControl;
    var RangeControl = wp.components.RangeControl;
    var TextareaControl = wp.components.TextareaControl;
    var Notice = wp.components.Notice;
    var __ = wp.i18n.__;

    // ─── 1. Añadir atributos personalizados al bloque core/group ──────────────────
    addFilter(
        'blocks.registerBlockType',
        'tulbrand/carousel-attributes',
        function (settings, name) {
            if (name !== 'core/group') {
                return settings;
            }
            settings.attributes = Object.assign({}, settings.attributes, {
                tblCarouselEnabled: { type: 'boolean', default: false },
                tblCarouselAnimation: { type: 'string', default: 'slide' },
                tblCarouselAutoplay: { type: 'boolean', default: false },
                tblCarouselAutoplayDelay: { type: 'number', default: 3000 },
                tblCarouselInfinite: { type: 'boolean', default: true },
                tblCarouselShowArrows: { type: 'boolean', default: true },
                tblCarouselShowDots: { type: 'boolean', default: true },
                tblCarouselPrevSvg: { type: 'string', default: '' },
                tblCarouselNextSvg: { type: 'string', default: '' },
                tblCarouselSlidesVisible: { type: 'number', default: 1 },
                tblCarouselGap: { type: 'number', default: 16 },
            });
            return settings;
        }
    );

    // ─── 2. Panel de Inspector para core/group ────────────────────────────────────
    var withCarouselControls = createHigherOrderComponent(function (BlockEdit) {
        return function (props) {
            if (props.name !== 'core/group') {
                return el(BlockEdit, props);
            }

            var attrs = props.attributes;
            var setAttrs = props.setAttributes;
            var isCarousel = attrs.tblCarouselEnabled;

            var animationOptions = [
                { label: '🎞️ Slide (deslizar)', value: 'slide' },
                { label: '✨ Fade (desvanecer)', value: 'fade' },
                { label: '🎡 Flip (girar)', value: 'flip' },
                { label: '📦 Cube (cubo 3D)', value: 'cube' },
                { label: '🌊 Coverflow (abanico)', value: 'coverflow' },
                { label: '🚀 Zoom (escalar)', value: 'zoom' },
            ];

            var panel = el(
                InspectorControls,
                { key: 'tbl-carousel-panel' },
                el(
                    PanelBody,
                    {
                        title: '🎠 Block Carousel',
                        initialOpen: isCarousel,
                        className: 'tbl-carousel-panel',
                    },
                    // ── Toggle principal ─────────────────────────────────────────
                    el(ToggleControl, {
                        label: 'Activar Carrusel',
                        help: isCarousel
                            ? 'Los bloques hijos se convertirán en slides.'
                            : 'Activa para convertir este grupo en un carrusel.',
                        checked: isCarousel,
                        onChange: function (val) { setAttrs({ tblCarouselEnabled: val }); },
                    }),

                    // ── Controles solo si está activo ────────────────────────────
                    isCarousel && el(
                        'div',
                        { className: 'tbl-carousel-controls' },

                        el('hr', { style: { margin: '12px 0' } }),

                        // Tipo de animación
                        el(SelectControl, {
                            label: 'Animación',
                            value: attrs.tblCarouselAnimation,
                            options: animationOptions,
                            onChange: function (val) { setAttrs({ tblCarouselAnimation: val }); },
                        }),

                        // Slides visibles
                        el(RangeControl, {
                            label: 'Slides visibles',
                            value: attrs.tblCarouselSlidesVisible,
                            min: 1,
                            max: 6,
                            step: 1,
                            onChange: function (val) { setAttrs({ tblCarouselSlidesVisible: val }); },
                        }),

                        // Gap entre slides
                        el(RangeControl, {
                            label: 'Separación entre slides (px)',
                            value: attrs.tblCarouselGap,
                            min: 0,
                            max: 80,
                            step: 4,
                            onChange: function (val) { setAttrs({ tblCarouselGap: val }); },
                        }),

                        el('hr', { style: { margin: '12px 0' } }),

                        // Infinite loop
                        el(ToggleControl, {
                            label: 'Loop infinito',
                            checked: attrs.tblCarouselInfinite,
                            onChange: function (val) { setAttrs({ tblCarouselInfinite: val }); },
                        }),

                        // Autoplay
                        el(ToggleControl, {
                            label: 'Autoplay',
                            checked: attrs.tblCarouselAutoplay,
                            onChange: function (val) { setAttrs({ tblCarouselAutoplay: val }); },
                        }),

                        attrs.tblCarouselAutoplay && el(RangeControl, {
                            label: 'Velocidad autoplay (ms)',
                            value: attrs.tblCarouselAutoplayDelay,
                            min: 500,
                            max: 10000,
                            step: 250,
                            onChange: function (val) { setAttrs({ tblCarouselAutoplayDelay: val }); },
                        }),

                        el('hr', { style: { margin: '12px 0' } }),

                        // Flechas de navegación
                        el(ToggleControl, {
                            label: 'Mostrar flechas',
                            checked: attrs.tblCarouselShowArrows,
                            onChange: function (val) { setAttrs({ tblCarouselShowArrows: val }); },
                        }),

                        // Dots / indicadores
                        el(ToggleControl, {
                            label: 'Mostrar indicadores (dots)',
                            checked: attrs.tblCarouselShowDots,
                            onChange: function (val) { setAttrs({ tblCarouselShowDots: val }); },
                        }),

                        // SVG personalizado – flecha anterior
                        attrs.tblCarouselShowArrows && el(
                            'div',
                            { style: { marginTop: '12px' } },
                            el(TextareaControl, {
                                label: '← SVG flecha anterior (código SVG)',
                                help: 'Pega el código SVG completo. Si está vacío se usa el SVG por defecto.',
                                rows: 3,
                                value: attrs.tblCarouselPrevSvg,
                                onChange: function (val) { setAttrs({ tblCarouselPrevSvg: val }); },
                            }),
                            el(TextareaControl, {
                                label: '→ SVG flecha siguiente (código SVG)',
                                help: 'Pega el código SVG completo. Si está vacío se usa el SVG por defecto.',
                                rows: 3,
                                value: attrs.tblCarouselNextSvg,
                                onChange: function (val) { setAttrs({ tblCarouselNextSvg: val }); },
                            })
                        ),

                        el(
                            Notice,
                            {
                                status: 'info',
                                isDismissible: false,
                                style: { marginTop: '12px', fontSize: '12px' },
                            },
                            '💡 Cada bloque hijo directo del grupo será un slide del carrusel.'
                        )
                    )
                )
            );

            return el(
                wp.element.Fragment,
                null,
                panel,
                el(BlockEdit, props)
            );
        };
    }, 'withCarouselControls');

    addFilter(
        'editor.BlockEdit',
        'tulbrand/carousel-controls',
        withCarouselControls
    );

    // ─── 3. Clases en el editor para previsualizar el estado ──────────────────────
    addFilter(
        'blocks.getSaveContent.extraProps',
        'tulbrand/carousel-save-class',
        function (extraProps, blockType, attributes) {
            if (blockType.name !== 'core/group') {
                return extraProps;
            }
            if (attributes.tblCarouselEnabled) {
                extraProps.className = (extraProps.className || '') + ' tbl-carousel-enabled';
            }
            return extraProps;
        }
    );

})();
