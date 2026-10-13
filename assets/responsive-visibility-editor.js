(function (wp) {
    'use strict';

    var addFilter  = wp.hooks.addFilter;
    var createHOC  = wp.compose.createHigherOrderComponent;
    var el         = wp.element.createElement;
    var Fragment   = wp.element.Fragment;
    var InspectorControls = (wp.blockEditor || wp.editor).InspectorControls;
    var PanelBody     = wp.components.PanelBody;
    var ToggleControl = wp.components.ToggleControl;

    // ── 1. Registrar atributo tbVisibility en todos los bloques ──────────────────
    addFilter(
        'blocks.registerBlockType',
        'tulbrand/responsive-visibility-attributes',
        function (settings) {
            if (!settings.attributes) return settings;
            settings.attributes = Object.assign({}, settings.attributes, {
                tbVisibility: { type: 'object', default: {} },
            });
            return settings;
        }
    );

    // ── 2. HOC: añade el panel al inspector de cada bloque ────────────────────────
    addFilter(
        'editor.BlockEdit',
        'tulbrand/responsive-visibility',
        createHOC(function (BlockEdit) {
            return function TbVisibilityHOC(props) {
                var attrs   = props.attributes;
                var setAttr = props.setAttributes;
                var vis     = attrs.tbVisibility || {};

                function update(key, val) {
                    setAttr({ tbVisibility: Object.assign({}, vis, { [key]: val }) });
                }

                var panel = el(InspectorControls, {},
                    el(PanelBody, {
                        title: '👁 Responsive Visibility',
                        initialOpen: false,
                    },
                        el(ToggleControl, {
                            label: 'Ocultar en Mobile',
                            help:  '< 768px',
                            checked: !!vis.hideOnMobile,
                            onChange: function (v) { update('hideOnMobile', v); },
                        }),
                        el(ToggleControl, {
                            label: 'Ocultar en Tablet',
                            help:  '768px – 1024px',
                            checked: !!vis.hideOnTablet,
                            onChange: function (v) { update('hideOnTablet', v); },
                        }),
                        el(ToggleControl, {
                            label: 'Ocultar en Desktop',
                            help:  '> 1024px',
                            checked: !!vis.hideOnDesktop,
                            onChange: function (v) { update('hideOnDesktop', v); },
                        })
                    )
                );

                return el(Fragment, {},
                    el(BlockEdit, props),
                    props.isSelected ? panel : null
                );
            };
        }, 'TbVisibilityHOC')
    );

})(window.wp);
