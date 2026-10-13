/**
 * TulBrand CMS — Fancy Animations: Editor JS
 * Añade panel de animaciones a todos los bloques de Gutenberg
 * vía wp.hooks.addFilter (sin JSX, puro ES5+globals WP).
 */
(function () {
    'use strict';

    var addFilter = wp.hooks.addFilter;
    var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var InspectorControls = wp.blockEditor.InspectorControls;
    var PanelBody = wp.components.PanelBody;
    var SelectControl = wp.components.SelectControl;
    var RangeControl = wp.components.RangeControl;
    var ToggleControl = wp.components.ToggleControl;
    var Notice = wp.components.Notice;

    /* ── Opciones ───────────────────────────────────────── */
    var ANIMATIONS = [
        { label: '💓 Pulse — escala pulsante', value: 'pulse' },
        { label: '🔄 Rotate — giro continuo', value: 'rotate' },
        { label: '🌀 Rotate 3D Y — perspectiva lateral', value: 'rotate3dy' },
        { label: '↕️ Flip 3D X — volteo vertical', value: 'flip3dx' },
        { label: '⬆️ Bounce — rebote', value: 'bounce' },
        { label: '💥 Shake — temblor horizontal', value: 'shake' },
        { label: '🌊 Float — levitar/flotar', value: 'float' },
        { label: '🔍 Zoom — acercar y alejar', value: 'zoom' },
        { label: '✨ Glow — resplandor pulsante', value: 'glow' },
        { label: '🫥 Fade — fundido a transparente', value: 'fade' },
        { label: '⬆️ Slide Up — aparecer desde abajo', value: 'slideup' },
        { label: '🎭 Swing — balanceo rotacional', value: 'swing' },
        { label: '📐 Skew — sesgar', value: 'skew' },
        { label: '🌈 Color Glow — resplandor de color', value: 'colorglow' },
        { label: '💫 Wobble — tambalearse', value: 'wobble' },
    ];

    var TRIGGERS = [
        { label: '🖱️ Hover — al pasar el ratón', value: 'hover' },
        { label: '👆 Active — al mantener clic', value: 'active' },
        { label: '🔁 Loop — siempre activa (repite)', value: 'loop' },
        { label: '📜 Scroll — al entrar en pantalla', value: 'scroll' },
    ];

    var EASINGS = [
        { label: 'ease', value: 'ease' },
        { label: 'ease-in', value: 'ease-in' },
        { label: 'ease-out', value: 'ease-out' },
        { label: 'ease-in-out', value: 'ease-in-out' },
        { label: 'linear', value: 'linear' },
        { label: 'spring elástico', value: 'cubic-bezier(0.34,1.56,0.64,1)' },
        { label: 'rebote exagerado', value: 'cubic-bezier(0.87,-0.41,0.19,1.44)' },
        { label: 'suave extra', value: 'cubic-bezier(0.22,1,0.36,1)' },
    ];

    var TRIGGER_DESC = {
        hover: 'Se activa cuando el usuario pasa el cursor sobre el elemento.',
        active: 'Se activa mientras se mantiene presionado el clic.',
        loop: 'La animación se repite de forma continua sin interacción, con iteraciones infinitas.',
        scroll: 'Se activa cuando el elemento entra en el área visible de la pantalla al hacer scroll.',
    };

    /* ── 1. Registrar atributos en TODOS los bloques ────── */
    addFilter(
        'blocks.registerBlockType',
        'tulbrand/fancy-attributes',
        function (settings) {
            if (!settings.attributes) settings.attributes = {};
            Object.assign(settings.attributes, {
                fancyEnabled: { type: 'boolean', default: false },
                fancyAnimation: { type: 'string', default: 'pulse' },
                fancyTrigger: { type: 'string', default: 'hover' },
                fancyDuration: { type: 'number', default: 600 },
                fancyDelay: { type: 'number', default: 0 },
                fancyIterations: { type: 'number', default: 1 },
                fancyIntensity: { type: 'number', default: 5 },
                fancyEasing: { type: 'string', default: 'ease' },
            });
            return settings;
        }
    );

    /* ── 2. Panel InspectorControls en cada bloque ──────── */
    var withFancyPanel = createHigherOrderComponent(function (BlockEdit) {
        return function (props) {
            var attrs = props.attributes;
            var setAttr = props.setAttributes;
            var fa = !!attrs.fancyEnabled;

            return el(Fragment, null,
                el(BlockEdit, props),

                el(InspectorControls, null,
                    el(PanelBody, {
                        title: '✨ Fancy Animations',
                        initialOpen: false,
                        className: 'tbl-fancy-panel',
                    },

                        // Toggle ON/OFF
                        el(ToggleControl, {
                            label: fa ? '✅ Animación activa' : 'Activar animación Fancy',
                            checked: fa,
                            onChange: function (v) { setAttr({ fancyEnabled: v }); },
                        }),

                        // Controles visibles solo cuando está activo
                        fa && el(SelectControl, {
                            label: 'Tipo de animación',
                            value: attrs.fancyAnimation,
                            options: ANIMATIONS,
                            onChange: function (v) { setAttr({ fancyAnimation: v }); },
                        }),

                        fa && el(SelectControl, {
                            label: 'Activador',
                            value: attrs.fancyTrigger,
                            options: TRIGGERS,
                            onChange: function (v) { setAttr({ fancyTrigger: v }); },
                        }),

                        fa && el('p', {
                            style: {
                                fontSize: '11px', color: '#999', margin: '-4px 0 10px',
                                lineHeight: '1.5', fontStyle: 'italic'
                            }
                        }, TRIGGER_DESC[attrs.fancyTrigger] || ''),

                        fa && el(RangeControl, {
                            label: 'Duración: ' + attrs.fancyDuration + 'ms',
                            value: attrs.fancyDuration,
                            min: 100, max: 4000, step: 100,
                            onChange: function (v) { setAttr({ fancyDuration: v }); },
                        }),

                        fa && el(RangeControl, {
                            label: 'Delay (retraso): ' + attrs.fancyDelay + 'ms',
                            value: attrs.fancyDelay,
                            min: 0, max: 3000, step: 100,
                            onChange: function (v) { setAttr({ fancyDelay: v }); },
                        }),

                        fa && attrs.fancyTrigger !== 'loop' && el(RangeControl, {
                            label: 'Repeticiones: ' + (attrs.fancyIterations === 0 ? '∞' : attrs.fancyIterations),
                            value: attrs.fancyIterations,
                            min: 0, max: 10, step: 1,
                            help: '0 = infinito.',
                            onChange: function (v) { setAttr({ fancyIterations: v }); },
                        }),

                        fa && el(RangeControl, {
                            label: 'Intensidad: ' + attrs.fancyIntensity + '%',
                            value: attrs.fancyIntensity,
                            min: 1, max: 30, step: 1,
                            onChange: function (v) { setAttr({ fancyIntensity: v }); },
                        }),

                        fa && el(SelectControl, {
                            label: 'Curva (easing)',
                            value: attrs.fancyEasing,
                            options: EASINGS,
                            onChange: function (v) { setAttr({ fancyEasing: v }); },
                        }),

                        fa && el('div', {
                            style: {
                                marginTop: '10px',
                                background: '#f0fdf4',
                                border: '1px solid #bbf7d0',
                                borderRadius: '6px',
                                padding: '8px 10px',
                                fontSize: '11px',
                                color: '#15803d'
                            }
                        }, '✨ La animación se verá en el frontend. Guarda la página para aplicarla.')
                    )
                )
            );
        };
    }, 'withFancyPanel');

    addFilter(
        'editor.BlockEdit',
        'tulbrand/fancy-edit',
        withFancyPanel
    );

    /* ── 3. Preview visual en el editor (wrapperProps) ───── */
    addFilter(
        'editor.BlockListBlock',
        'tulbrand/fancy-list-block',
        createHigherOrderComponent(function (BlockListBlock) {
            return function (props) {
                var attrs = props.attributes;

                if (!attrs.fancyEnabled || !attrs.fancyAnimation) {
                    return el(BlockListBlock, props);
                }

                var iters = (attrs.fancyTrigger === 'loop' || attrs.fancyIterations === 0)
                    ? 'infinite' : Math.max(1, attrs.fancyIterations);

                var wrapperProps = Object.assign({}, props.wrapperProps || {}, {
                    style: Object.assign({}, (props.wrapperProps || {}).style || {}, {
                        '--fa-dur': (attrs.fancyDuration || 600) + 'ms',
                        '--fa-delay': (attrs.fancyDelay || 0) + 'ms',
                        '--fa-ease': attrs.fancyEasing || 'ease',
                        '--fa-iter': iters,
                        '--fa-intensity': ((attrs.fancyIntensity || 5) / 100),
                    }),
                });

                // Añadir clases al bloque en el editor
                var addedClass = [
                    'fa-block',
                    'fa-anim-' + attrs.fancyAnimation,
                    'fa-trigger-' + attrs.fancyTrigger,
                    // Para loop, añadir clase activa directamente en el editor
                    attrs.fancyTrigger === 'loop' ? 'fa-editor-loop' : '',
                ].filter(Boolean).join(' ');

                return el(BlockListBlock, Object.assign({}, props, {
                    className: ((props.className || '') + ' ' + addedClass).trim(),
                    wrapperProps: wrapperProps,
                }));
            };
        }, 'withFancyListBlock')
    );

})();
