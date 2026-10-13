(function (blocks, element, blockEditor, components, i18n) {
    var el = element.createElement;
    var registerBlockType = blocks.registerBlockType;
    var InspectorControls = blockEditor.InspectorControls;
    var PanelBody = components.PanelBody;
    var TextControl = components.TextControl;
    var TextareaControl = components.TextareaControl;
    var ToggleControl = components.ToggleControl;
    var SelectControl = components.SelectControl;
    var ColorPalette = components.ColorPalette;
    var RangeControl = components.RangeControl;
    var Button = components.Button;
    var __ = i18n.__;

    registerBlockType('tulbrand/form', {
        title: __('Formulario TulBrand', 'tulbrand'),
        icon: 'feedback',
        category: 'widgets',
        attributes: {
            formId: { type: 'string', default: '' },
            formTitle: { type: 'string', default: 'Formulario de Contacto' },
            fields: {
                type: 'array',
                default: [
                    { type: 'text', label: 'Nombre', name: 'nombre', required: true, placeholder: 'Tu nombre completo' },
                    { type: 'email', label: 'Email', name: 'email', required: true, placeholder: 'tu@email.com' },
                    { type: 'tel', label: 'Teléfono', name: 'telefono', required: false, placeholder: '+57 123 456 7890' },
                    { type: 'textarea', label: 'Mensaje', name: 'mensaje', required: true, placeholder: 'Escribe tu mensaje aquí...' }
                ]
            },
            submitText: { type: 'string', default: 'Enviar' },
            successMessage: { type: 'string', default: '¡Gracias! Tu mensaje ha sido enviado.' },
            emailTo: { type: 'string', default: '' },

            // ── Estilos ──────────────────────────────
            // Inputs
            inputBg: { type: 'string', default: '' },
            inputColor: { type: 'string', default: '' },
            inputBorder: { type: 'string', default: '' },
            inputBorderW: { type: 'number', default: 1 },
            inputRadius: { type: 'number', default: 4 },
            inputFontSize: { type: 'number', default: 16 },
            inputPaddingV: { type: 'number', default: 12 },
            inputPaddingH: { type: 'number', default: 12 },
            // Labels
            labelColor: { type: 'string', default: '' },
            labelFontSize: { type: 'number', default: 14 },
            labelFontWeight: { type: 'string', default: '600' },
            // Title
            titleColor: { type: 'string', default: '' },
            titleFontSize: { type: 'number', default: 24 },
            titleFontWeight: { type: 'string', default: '700' },
            titleAlign: { type: 'string', default: 'left' },
            // Button
            btnBg: { type: 'string', default: '#007bff' },
            btnColor: { type: 'string', default: '#ffffff' },
            btnBorderRadius: { type: 'number', default: 4 },
            btnFontSize: { type: 'number', default: 16 },
            btnPaddingV: { type: 'number', default: 12 },
            btnPaddingH: { type: 'number', default: 24 },
            btnFullWidth: { type: 'boolean', default: false },
            // Form wrapper
            formBg: { type: 'string', default: '' },
            formPadding: { type: 'number', default: 0 },
            formBorderColor: { type: 'string', default: '' },
            formBorderW: { type: 'number', default: 0 },
            formBorderRadius: { type: 'number', default: 0 },
            fieldGap: { type: 'number', default: 20 },
        },

        edit: function (props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;
            var sa = function (obj) { setAttributes(obj); };

            function updateField(index, key, value) {
                var newFields = attributes.fields.slice();
                var f = Object.assign({}, newFields[index]);
                f[key] = value;
                newFields[index] = f;
                sa({ fields: newFields });
            }

            function addField() {
                var newFields = attributes.fields.slice();
                newFields.push({ type: 'text', label: 'Nuevo Campo', name: 'campo_' + Date.now(), required: false, placeholder: '' });
                sa({ fields: newFields });
            }

            function removeField(index) {
                var newFields = attributes.fields.slice();
                newFields.splice(index, 1);
                sa({ fields: newFields });
            }

            // ── Live preview style ──────────────────
            var previewStyle = {
                background: attributes.formBg || 'transparent',
                padding: (attributes.formPadding || 0) + 'px',
                border: attributes.formBorderW + 'px solid ' + (attributes.formBorderColor || 'transparent'),
                borderRadius: (attributes.formBorderRadius || 0) + 'px',
            };

            var inputStyle = {
                background: attributes.inputBg || '',
                color: attributes.inputColor || '',
                border: (attributes.inputBorderW || 1) + 'px solid ' + (attributes.inputBorder || '#ced4da'),
                borderRadius: (attributes.inputRadius || 4) + 'px',
                fontSize: (attributes.inputFontSize || 16) + 'px',
                padding: (attributes.inputPaddingV || 12) + 'px ' + (attributes.inputPaddingH || 12) + 'px',
                width: '100%',
                boxSizing: 'border-box',
            };

            var labelStyle = {
                color: attributes.labelColor || '',
                fontSize: (attributes.labelFontSize || 14) + 'px',
                fontWeight: attributes.labelFontWeight || '600',
                display: 'block',
                marginBottom: '4px',
            };

            var titleStyle = {
                color: attributes.titleColor || '',
                fontSize: (attributes.titleFontSize || 24) + 'px',
                fontWeight: attributes.titleFontWeight || '700',
                textAlign: attributes.titleAlign || 'left',
                margin: '0 0 1rem 0',
            };

            var btnStyle = {
                background: attributes.btnBg || '#007bff',
                color: attributes.btnColor || '#ffffff',
                borderRadius: (attributes.btnBorderRadius || 4) + 'px',
                fontSize: (attributes.btnFontSize || 16) + 'px',
                padding: (attributes.btnPaddingV || 12) + 'px ' + (attributes.btnPaddingH || 24) + 'px',
                width: attributes.btnFullWidth ? '100%' : 'auto',
                border: 'none',
                cursor: 'pointer',
                fontWeight: '600',
            };

            var fieldsStyle = {
                display: 'flex',
                flexDirection: 'column',
                gap: (attributes.fieldGap || 20) + 'px',
                marginBottom: '1.25rem',
            };

            // ── Sidebar ──────────────────────────────
            var sidebar = el(InspectorControls, {},

                // Panel 1: Configuración general
                el(PanelBody, { title: __('Configuración del Formulario', 'tulbrand'), initialOpen: true }, [
                    el(TextControl, {
                        label: __('Título del Formulario', 'tulbrand'),
                        value: attributes.formTitle,
                        onChange: function (v) { sa({ formTitle: v }); }
                    }),
                    el(TextControl, {
                        label: __('Texto del Botón', 'tulbrand'),
                        value: attributes.submitText,
                        onChange: function (v) { sa({ submitText: v }); }
                    }),
                    el(TextControl, {
                        label: __('Email Destinatario', 'tulbrand'),
                        help: __('Deja en blanco para usar el email del admin', 'tulbrand'),
                        value: attributes.emailTo,
                        onChange: function (v) { sa({ emailTo: v }); }
                    }),
                    el(TextareaControl, {
                        label: __('Mensaje de Éxito', 'tulbrand'),
                        value: attributes.successMessage,
                        onChange: function (v) { sa({ successMessage: v }); }
                    }),
                ]),

                // Panel 2: Campos
                el(PanelBody, { title: __('Campos del Formulario', 'tulbrand'), initialOpen: false },
                    attributes.fields.map(function (field, index) {
                        return el('div', { className: 'tulbrand-field-editor', key: index }, [
                            el('h4', {}, __('Campo ', 'tulbrand') + (index + 1)),
                            el(SelectControl, {
                                label: __('Tipo', 'tulbrand'),
                                value: field.type,
                                options: [
                                    { label: 'Texto', value: 'text' },
                                    { label: 'Email', value: 'email' },
                                    { label: 'Teléfono', value: 'tel' },
                                    { label: 'URL', value: 'url' },
                                    { label: 'Número', value: 'number' },
                                    { label: 'Fecha', value: 'date' },
                                    { label: 'Área de Texto', value: 'textarea' },
                                    { label: 'Selector', value: 'select' },
                                    { label: 'Checkbox', value: 'checkbox' },
                                    { label: 'Radio', value: 'radio' },
                                ],
                                onChange: function (v) { updateField(index, 'type', v); }
                            }),
                            el(TextControl, {
                                label: __('Etiqueta', 'tulbrand'),
                                value: field.label,
                                onChange: function (v) { updateField(index, 'label', v); }
                            }),
                            el(TextControl, {
                                label: __('Nombre (identificador)', 'tulbrand'),
                                value: field.name,
                                onChange: function (v) { updateField(index, 'name', v); }
                            }),
                            el(TextControl, {
                                label: __('Placeholder', 'tulbrand'),
                                value: field.placeholder,
                                onChange: function (v) { updateField(index, 'placeholder', v); }
                            }),
                            el(ToggleControl, {
                                label: __('Campo Requerido', 'tulbrand'),
                                checked: field.required,
                                onChange: function (v) { updateField(index, 'required', v); }
                            }),
                            el(Button, {
                                isDestructive: true,
                                variant: 'link',
                                onClick: function () { removeField(index); }
                            }, __('Eliminar Campo', 'tulbrand')),
                            el('hr', {})
                        ]);
                    }).concat([
                        el(Button, {
                            variant: 'primary',
                            onClick: addField
                        }, __('+ Agregar Campo', 'tulbrand'))
                    ])
                ),

                // Panel 3: Estilo del contenedor
                el(PanelBody, { title: __('Estilo — Contenedor', 'tulbrand'), initialOpen: false }, [
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px' } }, 'Color de fondo del formulario'),
                    el(ColorPalette, {
                        value: attributes.formBg,
                        onChange: function (v) { sa({ formBg: v || '' }); },
                        clearable: true,
                    }),
                    el(RangeControl, {
                        label: 'Padding interior (px)',
                        value: attributes.formPadding || 0,
                        min: 0, max: 80, step: 4,
                        onChange: function (v) { sa({ formPadding: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Redondez del contenedor (px)',
                        value: attributes.formBorderRadius || 0,
                        min: 0, max: 40,
                        onChange: function (v) { sa({ formBorderRadius: v }); }
                    }),
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px', marginTop: '16px' } }, 'Color del borde del contenedor'),
                    el(ColorPalette, {
                        value: attributes.formBorderColor,
                        onChange: function (v) { sa({ formBorderColor: v || '' }); },
                        clearable: true,
                    }),
                    el(RangeControl, {
                        label: 'Grosor del borde (px)',
                        value: attributes.formBorderW || 0,
                        min: 0, max: 10,
                        onChange: function (v) { sa({ formBorderW: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Espacio entre campos (px)',
                        value: attributes.fieldGap || 20,
                        min: 0, max: 60, step: 4,
                        onChange: function (v) { sa({ fieldGap: v }); }
                    }),
                ]),

                // Panel 4: Estilo de etiquetas y título
                el(PanelBody, { title: __('Estilo — Título y Etiquetas', 'tulbrand'), initialOpen: false }, [

                    el('h4', { style: { margin: '0 0 8px', fontSize: '11px', textTransform: 'uppercase', color: '#555', letterSpacing: '0.5px' } }, 'Título del formulario'),
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px' } }, 'Color del título'),
                    el(ColorPalette, {
                        value: attributes.titleColor,
                        onChange: function (v) { sa({ titleColor: v || '' }); },
                        clearable: true,
                    }),
                    el(RangeControl, {
                        label: 'Tamaño de fuente del título (px)',
                        value: attributes.titleFontSize || 24,
                        min: 12, max: 72,
                        onChange: function (v) { sa({ titleFontSize: v }); }
                    }),
                    el(SelectControl, {
                        label: 'Peso tipográfico del título',
                        value: attributes.titleFontWeight || '700',
                        options: [
                            { label: 'Normal (400)', value: '400' },
                            { label: 'Medio (500)', value: '500' },
                            { label: 'Semi-bold (600)', value: '600' },
                            { label: 'Bold (700)', value: '700' },
                            { label: 'Extra-bold (800)', value: '800' },
                        ],
                        onChange: function (v) { sa({ titleFontWeight: v }); }
                    }),
                    el(SelectControl, {
                        label: 'Alineación del título',
                        value: attributes.titleAlign || 'left',
                        options: [
                            { label: 'Izquierda', value: 'left' },
                            { label: 'Centro', value: 'center' },
                            { label: 'Derecha', value: 'right' },
                        ],
                        onChange: function (v) { sa({ titleAlign: v }); }
                    }),

                    el('hr', { style: { margin: '16px 0' } }),
                    el('h4', { style: { margin: '0 0 8px', fontSize: '11px', textTransform: 'uppercase', color: '#555', letterSpacing: '0.5px' } }, 'Etiquetas de campo'),
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px' } }, 'Color de la etiqueta'),
                    el(ColorPalette, {
                        value: attributes.labelColor,
                        onChange: function (v) { sa({ labelColor: v || '' }); },
                        clearable: true,
                    }),
                    el(RangeControl, {
                        label: 'Tamaño de fuente (px)',
                        value: attributes.labelFontSize || 14,
                        min: 10, max: 28,
                        onChange: function (v) { sa({ labelFontSize: v }); }
                    }),
                    el(SelectControl, {
                        label: 'Peso tipográfico',
                        value: attributes.labelFontWeight || '600',
                        options: [
                            { label: 'Normal (400)', value: '400' },
                            { label: 'Medio (500)', value: '500' },
                            { label: 'Semi-bold (600)', value: '600' },
                            { label: 'Bold (700)', value: '700' },
                        ],
                        onChange: function (v) { sa({ labelFontWeight: v }); }
                    }),
                ]),

                // Panel 5: Estilo de inputs
                el(PanelBody, { title: __('Estilo — Campos (Input)', 'tulbrand'), initialOpen: false }, [
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px' } }, 'Color de fondo del input'),
                    el(ColorPalette, {
                        value: attributes.inputBg,
                        onChange: function (v) { sa({ inputBg: v || '' }); },
                        clearable: true,
                    }),
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px', marginTop: '16px' } }, 'Color del texto del input'),
                    el(ColorPalette, {
                        value: attributes.inputColor,
                        onChange: function (v) { sa({ inputColor: v || '' }); },
                        clearable: true,
                    }),
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px', marginTop: '16px' } }, 'Color del borde del input'),
                    el(ColorPalette, {
                        value: attributes.inputBorder,
                        onChange: function (v) { sa({ inputBorder: v || '' }); },
                        clearable: true,
                    }),
                    el(RangeControl, {
                        label: 'Grosor del borde (px)',
                        value: attributes.inputBorderW || 1,
                        min: 0, max: 8,
                        onChange: function (v) { sa({ inputBorderW: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Redondez del borde (px)',
                        value: attributes.inputRadius || 4,
                        min: 0, max: 40,
                        onChange: function (v) { sa({ inputRadius: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Tamaño de fuente (px)',
                        value: attributes.inputFontSize || 16,
                        min: 12, max: 28,
                        onChange: function (v) { sa({ inputFontSize: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Padding vertical (px)',
                        value: attributes.inputPaddingV || 12,
                        min: 0, max: 40,
                        onChange: function (v) { sa({ inputPaddingV: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Padding horizontal (px)',
                        value: attributes.inputPaddingH || 12,
                        min: 0, max: 40,
                        onChange: function (v) { sa({ inputPaddingH: v }); }
                    }),
                ]),

                // Panel 6: Estilo del botón
                el(PanelBody, { title: __('Estilo — Botón de Envío', 'tulbrand'), initialOpen: false }, [
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px' } }, 'Color de fondo del botón'),
                    el(ColorPalette, {
                        value: attributes.btnBg,
                        onChange: function (v) { sa({ btnBg: v || '#007bff' }); },
                        clearable: false,
                    }),
                    el('p', { style: { fontSize: '12px', color: '#999', marginBottom: '8px', marginTop: '16px' } }, 'Color del texto del botón'),
                    el(ColorPalette, {
                        value: attributes.btnColor,
                        onChange: function (v) { sa({ btnColor: v || '#ffffff' }); },
                        clearable: false,
                    }),
                    el(RangeControl, {
                        label: 'Redondez del borde (px)',
                        value: attributes.btnBorderRadius || 4,
                        min: 0, max: 50,
                        onChange: function (v) { sa({ btnBorderRadius: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Tamaño de fuente (px)',
                        value: attributes.btnFontSize || 16,
                        min: 12, max: 28,
                        onChange: function (v) { sa({ btnFontSize: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Padding vertical (px)',
                        value: attributes.btnPaddingV || 12,
                        min: 0, max: 40,
                        onChange: function (v) { sa({ btnPaddingV: v }); }
                    }),
                    el(RangeControl, {
                        label: 'Padding horizontal (px)',
                        value: attributes.btnPaddingH || 24,
                        min: 0, max: 80,
                        onChange: function (v) { sa({ btnPaddingH: v }); }
                    }),
                    el(ToggleControl, {
                        label: 'Ancho completo',
                        checked: attributes.btnFullWidth || false,
                        onChange: function (v) { sa({ btnFullWidth: v }); }
                    }),
                ])
            ); // end sidebar

            // ── Preview en el editor ──────────────────
            var preview = el('div', { className: 'tulbrand-form-block-editor', style: previewStyle },
                el('div', { className: 'tulbrand-form-preview' }, [
                    attributes.formTitle && el('h2', { className: 'tulbrand-form-title', style: titleStyle }, attributes.formTitle),
                    el('div', { className: 'tulbrand-form-fields', style: fieldsStyle },
                        attributes.fields.map(function (field, index) {
                            return el('div', { className: 'tulbrand-form-field', key: index }, [
                                el('label', { style: labelStyle }, [
                                    field.label,
                                    field.required ? el('span', { style: { color: '#dc3545', marginLeft: '2px' } }, ' *') : null
                                ]),
                                field.type === 'textarea'
                                    ? el('textarea', { style: Object.assign({}, inputStyle, { resize: 'vertical', minHeight: '100px' }), placeholder: field.placeholder, rows: 3 })
                                    : el('input', { style: inputStyle, type: field.type, placeholder: field.placeholder })
                            ]);
                        })
                    ),
                    el('div', { className: 'tulbrand-form-submit' },
                        el('button', { style: btnStyle, type: 'button' }, attributes.submitText)
                    )
                ])
            );

            return el(element.Fragment, {}, [sidebar, preview]);
        },

        save: function () {
            return null; // renderizado dinámico PHP
        }
    });
})(
    window.wp.blocks,
    window.wp.element,
    window.wp.blockEditor,
    window.wp.components,
    window.wp.i18n
);
