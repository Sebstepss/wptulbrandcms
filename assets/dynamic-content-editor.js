(function(wp) {
    const { addFilter } = wp.hooks;
    const { createHigherOrderComponent } = wp.compose;
    const { Fragment, createElement } = wp.element;
    const { InspectorControls } = wp.blockEditor;
    const { PanelBody, ToggleControl, SelectControl, TextControl } = wp.components;
    const { useSelect } = wp.data;

    // 1. Add attributes to all blocks
    function addAttributes(settings) {
        if (!settings.attributes) {
            settings.attributes = {};
        }
        settings.attributes = {
            ...settings.attributes,
            dynamicEnabled: { type: 'boolean', default: false },
            dynamicSource: { type: 'string', default: '' },
            dynamicMetaKey: { type: 'string', default: '' },
            dynamicLink: { type: 'boolean', default: false }
        };
        return settings;
    }
    addFilter('blocks.registerBlockType', 'tulbrand/dynamic-content-attrs', addAttributes);

    // 2. Add InspectorControls panel
    const withDynamicControls = createHigherOrderComponent((BlockEdit) => {
        return (props) => {
            const { attributes, setAttributes, isSelected, name, context } = props;
            const { dynamicEnabled, dynamicSource, dynamicMetaKey, dynamicLink } = attributes;

            // Resolve context current post
            const currentPostId = context && context.postId ? context.postId : useSelect((select) => select('core/editor') ? select('core/editor').getCurrentPostId() : null);
            const currentPostType = context && context.postType ? context.postType : useSelect((select) => select('core/editor') ? select('core/editor').getCurrentPostType() : null);

            // Fetch dynamic preview value
            const previewData = useSelect((select) => {
                if (!dynamicEnabled || !currentPostId || !dynamicSource) return null;
                const core = select('core');
                if (!core) return null;
                
                const post = core.getEditedEntityRecord('postType', currentPostType, currentPostId);
                if (!post) return null;

                let vals = [];

                if (dynamicSource === 'post_title') {
                    vals.push(post.title ? (typeof post.title === 'string' ? post.title : post.title.rendered) : 'Sin Título');
                } else if (dynamicSource === 'post_date') {
                    vals.push(post.date ? new Date(post.date).toLocaleDateString() : 'Fecha');
                } else if (dynamicSource === 'post_excerpt') {
                    vals.push(post.excerpt ? (typeof post.excerpt === 'string' ? post.excerpt : post.excerpt.rendered) : 'Resumen...');
                } else if (dynamicSource === 'category_name') {
                    // Get categories if available
                    if (post.categories && post.categories.length > 0) {
                        const cats = core.getEntityRecords('taxonomy', 'category', { include: post.categories });
                        if (cats && cats.length > 0) {
                            cats.forEach(c => vals.push(c.name));
                        } else {
                            vals.push('Cargando Categoría...');
                        }
                    } else {
                        // Respaldo visual si la taxonomía es otra (ej: custom tax) o aún no guardó
                        vals.push('Categoría (Dinámica)');
                    }
                } else if (dynamicSource === 'post_meta') {
                    if (dynamicMetaKey && post.meta && post.meta[dynamicMetaKey] !== undefined) {
                        let metaVal = post.meta[dynamicMetaKey];
                        if (Array.isArray(metaVal)) {
                            vals = metaVal.map(v => String(v));
                        } else if (typeof metaVal === 'string' && metaVal.includes(',')) {
                            vals = metaVal.split(',').map(v => v.trim()).filter(v => v);
                        } else {
                            vals.push(String(metaVal));
                        }
                    } else {
                        vals.push('Meta: ' + (dynamicMetaKey || '...'));
                    }
                }

                return vals.length > 0 ? vals : null;
            }, [dynamicEnabled, dynamicSource, dynamicMetaKey, currentPostId, currentPostType]);

            // Override attributes for preview purposes without mutating the real block
            let previewProps = props;
            if (!isSelected && previewData && previewData.length > 0) {
                const firstVal = previewData[0];
                let injectedAttributes = { ...attributes };
                
                // Intenta reemplazar el texto visible temporalmente
                if (injectedAttributes.content !== undefined) injectedAttributes.content = firstVal;
                else if (injectedAttributes.text !== undefined) injectedAttributes.text = firstVal;
                else if (injectedAttributes.title !== undefined) injectedAttributes.title = firstVal;
                else if (injectedAttributes.placeholder !== undefined) injectedAttributes.placeholder = firstVal;

                previewProps = { ...props, attributes: injectedAttributes };
            }

            // Only supported on standard blocks that we want to inject dynamics into
            return createElement(
                Fragment,
                {},
                createElement(BlockEdit, previewProps),
                // Indicator for repetition
                !isSelected && previewData && previewData.length > 1 && createElement(
                    'div',
                    { style: { padding: '4px 8px', background: '#f5f5f5', border: '1px dashed #ccc', marginTop: '4px', fontSize: '11px', color: '#666', borderRadius: '4px' } },
                    '🔁 + ' + (previewData.length - 1) + ' elemento(s) (' + previewData.slice(1).join(', ') + ')'
                ),
                isSelected && createElement(
                    InspectorControls,
                    {},
                    createElement(
                        PanelBody,
                        { title: '⚡ Dynamic Content', initialOpen: false },
                        createElement(ToggleControl, {
                            label: 'Activar Contenido Dinámico',
                            checked: dynamicEnabled,
                            onChange: (val) => setAttributes({ dynamicEnabled: val }),
                            help: 'Reemplaza el texto de este bloque dinámicamente en el frontend.'
                        }),
                        dynamicEnabled && createElement(SelectControl, {
                            label: 'Fuente de Datos',
                            value: dynamicSource,
                            options: [
                                { label: 'Seleccionar...', value: '' },
                                { label: 'Título del Post / Página', value: 'post_title' },
                                { label: 'Fecha de Publicación', value: 'post_date' },
                                { label: 'Resumen (Excerpt)', value: 'post_excerpt' },
                                { label: 'Término / Categoría', value: 'category_name' },
                                { label: 'Campo Personalizado (Meta)', value: 'post_meta' }
                            ],
                            onChange: (val) => setAttributes({ dynamicSource: val })
                        }),
                        dynamicEnabled && dynamicSource === 'post_meta' && createElement(TextControl, {
                            label: 'Meta Key (Nombre del campo)',
                            value: dynamicMetaKey,
                            onChange: (val) => setAttributes({ dynamicMetaKey: val }),
                            help: 'Ingresa el "Name" o identificador del Custom Field (ej: precio_vehiculo).'
                        }),
                        dynamicEnabled && createElement(ToggleControl, {
                            label: 'Reemplazar enlace (href)',
                            checked: dynamicLink,
                            onChange: (val) => setAttributes({ dynamicLink: val }),
                            help: 'Si este bloque tiene un enlace <a> (ej. Botón), se reemplazará por la URL dinámica del contenido (ej. link a la categoría o post).'
                        })
                    )
                )
            );
        };
    }, 'withDynamicControls');

    addFilter('editor.BlockEdit', 'tulbrand/dynamic-content-controls', withDynamicControls);

})(window.wp);
