(function (wp) {
    var addFilter    = wp.hooks.addFilter;
    var createHOC    = wp.compose.createHigherOrderComponent;
    var el           = wp.element.createElement;
    var Fragment     = wp.element.Fragment;
    var InspectorControls = (wp.blockEditor || wp.editor).InspectorControls;
    var PanelBody    = wp.components.PanelBody;
    var SelectControl  = wp.components.SelectControl;
    var TextControl    = wp.components.TextControl;
    var ToggleControl  = wp.components.ToggleControl;
    var RangeControl   = wp.components.RangeControl;

    /* ---------------------------------------------------------------
     * FILTER 1: blocks.registerBlockType
     * Registers all custom attributes on every block type.
     * --------------------------------------------------------------- */
    function addVisibilityAttributes(settings) {
        if (!settings.attributes) return settings;
        settings.attributes = Object.assign({}, settings.attributes, {
            // Interaction mode
            tblVisibilityMode: { type: 'string',  default: 'default' },
            tblTriggerId:      { type: 'string',  default: '' },
            tblCloseClass:     { type: 'string',  default: '' },
            // Schedule
            tblScheduleEnabled:      { type: 'boolean', default: false },
            tblScheduleMode:         { type: 'string',  default: 'show' },
            tblScheduleRecurrence:   { type: 'string',  default: 'daily' },
            tblScheduleTimeStart:    { type: 'string',  default: '09:00' },
            tblScheduleTimeEnd:      { type: 'string',  default: '18:00' },
            tblScheduleDays:         { type: 'array',   default: [], items: { type: 'number' } },
            tblScheduleDayOfMonth:   { type: 'number',  default: 1 },
            tblScheduleMonth:        { type: 'number',  default: 1 },
            tblScheduleDateTimeStart:{ type: 'string',  default: '' },
            tblScheduleDateTimeEnd:  { type: 'string',  default: '' },
        });
        return settings;
    }

    addFilter('blocks.registerBlockType', 'tulbrand/add-visibility-attributes', addVisibilityAttributes);

    /* ---------------------------------------------------------------
     * FILTER 2: blocks.getSaveContent.extraProps
     * Injects interaction-mode class + data-* into saved HTML.
     * (Schedule attrs are injected server-side by render_block filter.)
     * --------------------------------------------------------------- */
    function addVisibilitySaveProps(extraProps, _blockType, attributes) {
        var mode       = attributes.tblVisibilityMode;
        var triggerId  = attributes.tblTriggerId;
        var closeClass = attributes.tblCloseClass;

        if (!mode || mode === 'default') return extraProps;

        extraProps.className = ((extraProps.className || '') + ' tbl-' + mode + '-mode').trim();
        extraProps['data-tbl-visibility'] = mode;
        if (triggerId) extraProps['data-tbl-trigger'] = triggerId;
        if (closeClass && mode === 'popup') extraProps['data-tbl-close'] = closeClass;

        return extraProps;
    }

    addFilter('blocks.getSaveContent.extraProps', 'tulbrand/add-visibility-save-props', addVisibilitySaveProps);

    /* ---------------------------------------------------------------
     * FILTER 3: editor.BlockEdit
     * Adds the "Visibilidad e Interacción" and "Programar Visibilidad"
     * panels to the block Inspector sidebar.
     * --------------------------------------------------------------- */
    var withVisibilityControls = createHOC(function (BlockEdit) {
        return function (props) {
            var attrs   = props.attributes;
            var setAttr = props.setAttributes;

            // ── Interaction mode ──────────────────────────────────
            var mode       = attrs.tblVisibilityMode || 'default';
            var triggerId  = attrs.tblTriggerId || '';
            var closeClass = attrs.tblCloseClass || '';

            var helpText = '';
            if (mode === 'hidden') helpText = 'El bloque permanecerá oculto hasta que un disparador externo lo active.';
            if (mode === 'popup')  helpText = 'El bloque actuará como una ventana emergente sobre la página.';
            if (mode === 'toggle') helpText = 'Al hacer clic en este bloque se alternará la visibilidad del elemento objetivo.';

            var visControls = [
                el(SelectControl, {
                    label: 'Modo de Interacción',
                    value: mode,
                    options: [
                        { label: 'Predeterminado', value: 'default' },
                        { label: 'Oculto (Hidden)', value: 'hidden' },
                        { label: 'Modo Popup',      value: 'popup'  },
                        { label: 'Toggle – Botón activador', value: 'toggle' },
                    ],
                    onChange: function (v) { setAttr({ tblVisibilityMode: v }); },
                    help: helpText,
                })
            ];

            if (mode === 'popup' || mode === 'hidden') {
                visControls.push(el(TextControl, {
                    label: 'Trigger Selector',
                    value: triggerId,
                    placeholder: '#mi-boton  o  .abrir-popup',
                    help: 'ID o clase CSS del elemento que activará este bloque al hacer clic.',
                    onChange: function (v) { setAttr({ tblTriggerId: v }); },
                }));
            }
            if (mode === 'toggle') {
                visControls.push(el(TextControl, {
                    label: 'Target Selector',
                    value: triggerId,
                    placeholder: '#elemento-oculto  o  .mi-bloque',
                    help: 'ID o clase CSS del elemento cuya visibilidad se alternará.',
                    onChange: function (v) { setAttr({ tblTriggerId: v }); },
                }));
            }
            if (mode === 'popup') {
                visControls.push(el(TextControl, {
                    label: 'Clase del Botón de Cierre',
                    value: closeClass,
                    placeholder: 'cerrar-popup',
                    help: 'Cualquier elemento con esta clase dentro del popup lo cerrará.',
                    onChange: function (v) { setAttr({ tblCloseClass: v }); },
                }));
            }

            // ── Schedule ──────────────────────────────────────────
            var schedEnabled = attrs.tblScheduleEnabled      || false;
            var schedMode    = attrs.tblScheduleMode         || 'show';
            var schedRec     = attrs.tblScheduleRecurrence   || 'daily';
            var schedTStart  = attrs.tblScheduleTimeStart    || '09:00';
            var schedTEnd    = attrs.tblScheduleTimeEnd      || '18:00';
            var schedDays    = attrs.tblScheduleDays         || [];
            var schedDayOM   = attrs.tblScheduleDayOfMonth   || 1;
            var schedMonth   = attrs.tblScheduleMonth        || 1;
            var schedDTStart = attrs.tblScheduleDateTimeStart || '';
            var schedDTEnd   = attrs.tblScheduleDateTimeEnd   || '';

            var dayNames    = ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa'];
            var monthOptions = [
                { label: 'Enero',      value: 1  }, { label: 'Febrero',   value: 2  },
                { label: 'Marzo',      value: 3  }, { label: 'Abril',     value: 4  },
                { label: 'Mayo',       value: 5  }, { label: 'Junio',     value: 6  },
                { label: 'Julio',      value: 7  }, { label: 'Agosto',    value: 8  },
                { label: 'Septiembre', value: 9  }, { label: 'Octubre',   value: 10 },
                { label: 'Noviembre',  value: 11 }, { label: 'Diciembre', value: 12 },
            ];

            var schedControls = [
                el(ToggleControl, {
                    label:   'Activar programación temporal',
                    checked: schedEnabled,
                    onChange: function (v) { setAttr({ tblScheduleEnabled: v }); },
                    help: schedEnabled
                        ? 'La visibilidad se controla según el horario configurado (zona horaria de WordPress).'
                        : 'Sin programación — el bloque siempre es visible.',
                })
            ];

            if (schedEnabled) {
                schedControls.push(
                    el(SelectControl, {
                        label: 'Comportamiento',
                        value: schedMode,
                        options: [
                            { label: 'Visible durante el período', value: 'show' },
                            { label: 'Oculto durante el período',  value: 'hide' },
                        ],
                        onChange: function (v) { setAttr({ tblScheduleMode: v }); },
                        help: schedMode === 'show'
                            ? 'El bloque solo aparece mientras el período está activo.'
                            : 'El bloque desaparece mientras el período está activo.',
                    }),
                    el(SelectControl, {
                        label: 'Recurrencia',
                        value: schedRec,
                        options: [
                            { label: 'Diaria',   value: 'daily'   },
                            { label: 'Semanal',  value: 'weekly'  },
                            { label: 'Mensual',  value: 'monthly' },
                            { label: 'Anual',    value: 'yearly'  },
                            { label: 'Una vez',  value: 'once'    },
                        ],
                        onChange: function (v) { setAttr({ tblScheduleRecurrence: v }); },
                    })
                );

                // Time range (not for once)
                if (schedRec !== 'once') {
                    schedControls.push(
                        el('div', { style: { display: 'flex', gap: '8px', marginBottom: '4px' } },
                            el('div', { style: { flex: 1 } },
                                el(TextControl, {
                                    label: 'Hora inicio',
                                    type: 'time',
                                    value: schedTStart,
                                    onChange: function (v) { setAttr({ tblScheduleTimeStart: v }); },
                                })
                            ),
                            el('div', { style: { flex: 1 } },
                                el(TextControl, {
                                    label: 'Hora fin',
                                    type: 'time',
                                    value: schedTEnd,
                                    onChange: function (v) { setAttr({ tblScheduleTimeEnd: v }); },
                                    help: schedTEnd < schedTStart ? 'Cruza medianoche' : null,
                                })
                            )
                        )
                    );
                }

                // Weekly: day-of-week picker
                if (schedRec === 'weekly') {
                    schedControls.push(
                        el('div', { style: { marginBottom: '16px' } },
                            el('p', {
                                style: {
                                    fontSize: '11px', fontWeight: '500', letterSpacing: '0.5px',
                                    textTransform: 'uppercase', color: '#757575',
                                    margin: '0 0 8px',
                                }
                            }, 'Días de la semana'),
                            el('div', { style: { display: 'flex', gap: '5px' } },
                                dayNames.map(function (name, i) {
                                    var active = schedDays.indexOf(i) !== -1;
                                    return el('button', {
                                        key: i,
                                        type: 'button',
                                        onClick: function () {
                                            var next = active
                                                ? schedDays.filter(function (d) { return d !== i; })
                                                : schedDays.concat([i]).sort(function(a,b){return a-b;});
                                            setAttr({ tblScheduleDays: next });
                                        },
                                        style: {
                                            width: '33px', height: '33px',
                                            borderRadius: '50%',
                                            border: '2px solid ' + (active ? '#1e1e1e' : '#ddd'),
                                            background:  active ? '#1e1e1e' : '#fff',
                                            color:       active ? '#fff'    : '#555',
                                            cursor: 'pointer',
                                            fontSize: '11px',
                                            fontWeight: active ? '700' : '400',
                                            padding: 0,
                                            lineHeight: '1',
                                        }
                                    }, name);
                                })
                            )
                        )
                    );
                }

                // Monthly: day of month
                if (schedRec === 'monthly') {
                    schedControls.push(
                        el(RangeControl, {
                            label: 'Día del mes',
                            value: schedDayOM,
                            min: 1, max: 31,
                            onChange: function (v) { setAttr({ tblScheduleDayOfMonth: v }); },
                        })
                    );
                }

                // Yearly: month + day
                if (schedRec === 'yearly') {
                    schedControls.push(
                        el(SelectControl, {
                            label: 'Mes',
                            value: schedMonth,
                            options: monthOptions,
                            onChange: function (v) { setAttr({ tblScheduleMonth: parseInt(v) }); },
                        }),
                        el(RangeControl, {
                            label: 'Día',
                            value: schedDayOM,
                            min: 1, max: 31,
                            onChange: function (v) { setAttr({ tblScheduleDayOfMonth: v }); },
                        })
                    );
                }

                // Once: datetime range
                if (schedRec === 'once') {
                    schedControls.push(
                        el(TextControl, {
                            label: 'Fecha y hora de inicio',
                            type: 'datetime-local',
                            value: schedDTStart,
                            onChange: function (v) { setAttr({ tblScheduleDateTimeStart: v }); },
                            help: 'Zona horaria de WordPress',
                        }),
                        el(TextControl, {
                            label: 'Fecha y hora de fin',
                            type: 'datetime-local',
                            value: schedDTEnd,
                            onChange: function (v) { setAttr({ tblScheduleDateTimeEnd: v }); },
                        })
                    );
                }
            }

            var sidebarPanel = el(InspectorControls, {},
                el(PanelBody, { title: 'Visibilidad e Interacción', initialOpen: mode !== 'default' },
                    visControls
                ),
                el(PanelBody, { title: 'Programar Visibilidad', initialOpen: schedEnabled },
                    schedControls
                )
            );

            return el(Fragment, {},
                el(BlockEdit, props),
                props.isSelected ? sidebarPanel : null
            );
        };
    }, 'withVisibilityControls');

    addFilter('editor.BlockEdit', 'tulbrand/with-visibility-controls', withVisibilityControls);

})(window.wp);
