(function ($) {
    'use strict';

    /* =========================================================
       Estado global
       ========================================================= */
    var cpts = window.tulbrandCPT ? window.tulbrandCPT.cpts : [];
    var restUrl = window.tulbrandCPT ? window.tulbrandCPT.restUrl : '';
    var nonce = window.tulbrandCPT ? window.tulbrandCPT.nonce : '';
    var icons = window.tulbrandCPT ? window.tulbrandCPT.icons : [];
    var editingSlug = null; // slug del CPT en edición

    var fieldTypes = [
        { value: 'text', label: 'Texto' },
        { value: 'textarea', label: 'Textarea' },
        { value: 'image', label: 'Imagen (URL)' },
        { value: 'number', label: 'Número' },
        { value: 'url', label: 'Enlace (URL)' },
        { value: 'color', label: 'Color' },
        { value: 'select', label: 'Selector' },
    ];

    /* =========================================================
       Init
       ========================================================= */
    $(document).ready(function () {
        renderCPTList();

        // Abrir modal "Nuevo CPT"
        $(document).on('click', '#tbl-new-cpt-btn', function (e) {
            e.preventDefault();
            openModal(null);
        });

        // Cerrar modal
        $(document).on('click', '.tbl-modal-close, .tbl-modal-cancel', function (e) {
            e.preventDefault();
            closeModal();
        });
        $(document).on('click', '.tbl-modal-overlay', function (e) {
            if ($(e.target).hasClass('tbl-modal-overlay')) closeModal();
        });

        // Guardar CPT
        $(document).on('click', '#tbl-save-cpt', function (e) {
            e.preventDefault();
            saveCPT();
        });

        // Añadir campo
        $(document).on('click', '.tbl-add-field', function (e) {
            e.preventDefault();
            addFieldRow();
        });

        // Eliminar campo
        $(document).on('click', '.tbl-field-remove', function (e) {
            e.preventDefault();
            $(this).closest('.tbl-field-row').remove();
        });

        // Editar CPT
        $(document).on('click', '.tbl-edit-cpt', function (e) {
            e.preventDefault();
            var slug = $(this).data('slug');
            var cpt = getCPTBySlug(slug);
            if (cpt) openModal(cpt);
        });

        // Borrar CPT
        $(document).on('click', '.tbl-delete-cpt', function (e) {
            e.preventDefault();
            var slug = $(this).data('slug');
            var label = $(this).data('label');
            if (!confirm('¿Seguro que deseas eliminar el CPT "' + label + '"?\nEsta acción no se puede deshacer.')) return;
            deleteCPT(slug);
        });

        // Seleccionar icono
        $(document).on('click', '.tbl-icon-option', function (e) {
            e.preventDefault();
            $('.tbl-icon-option').removeClass('selected');
            $(this).addClass('selected');
            $('#tbl-cpt-icon').val($(this).data('icon'));
        });

        // Ko de teclas
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') closeModal();
        });

        // Auto-slug desde label
        $(document).on('input', '#tbl-cpt-label', function () {
            if (!editingSlug) { // Solo en creación
                var slug = $(this).val()
                    .toLowerCase()
                    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9\s-]/g, '')
                    .trim()
                    .replace(/\s+/g, '_')
                    .replace(/-+/g, '_')
                    .substring(0, 20);
                $('#tbl-cpt-slug').val(slug);
            }
        });

        // Mostrar/ocultar options de select
        $(document).on('change', '.tbl-field-type', function () {
            var $row = $(this).closest('.tbl-field-row');
            if ($(this).val() === 'select') {
                $row.find('.tbl-field-options-wrap').show();
            } else {
                $row.find('.tbl-field-options-wrap').hide();
            }
        });
    });

    /* =========================================================
       Render lista de CPTs
       ========================================================= */
    function renderCPTList() {
        var $container = $('#tbl-cpt-list');
        if ($container.length === 0) return;

        if (!cpts || cpts.length === 0) {
            $container.html(
                '<div class="tbl-cpt-empty">' +
                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">' +
                '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>' +
                '</svg>' +
                '<h3>No hay Custom Post Types</h3>' +
                '<p>Crea tu primer CPT para empezar a gestionar contenido personalizado.</p>' +
                '<button type="button" class="tbl-btn tbl-btn-primary" id="tbl-new-cpt-btn">+ Crear primer CPT</button>' +
                '</div>'
            );
            return;
        }

        var html = '<div class="tbl-cpt-grid">';
        cpts.forEach(function (cpt) {
            var fieldsHtml = '';
            if (cpt.fields && cpt.fields.length > 0) {
                cpt.fields.forEach(function (f) {
                    fieldsHtml += '<span>' + escHtml(f.label || f.key) + ' <span class="field-type-badge">[' + escHtml(f.type || 'text') + ']</span></span>';
                });
            } else {
                fieldsHtml = '<em>Sin campos personalizados</em>';
            }

            var iconClass = cpt.icon || 'dashicons-admin-post';

            html += '<div class="tbl-cpt-card">' +
                '<span class="tbl-cpt-badge">Activo</span>' +
                '<div class="tbl-cpt-card-top">' +
                '<div class="tbl-cpt-icon"><span class="dashicons ' + escHtml(iconClass) + '"></span></div>' +
                '<div class="tbl-cpt-info">' +
                '<h3>' + escHtml(cpt.label) + '</h3>' +
                '<code class="tbl-cpt-slug">' + escHtml(cpt.slug) + '</code>' +
                '</div>' +
                '</div>' +
                '<div class="tbl-cpt-fields-summary">' + fieldsHtml + '</div>' +
                '<div class="tbl-cpt-actions">' +
                '<button class="tbl-btn tbl-btn-secondary tbl-btn-sm tbl-edit-cpt" data-slug="' + escHtml(cpt.slug) + '">✏️ Editar</button>' +
                '<a href="' + escHtml(generateEditUrl(cpt.slug)) + '" class="tbl-btn tbl-btn-secondary tbl-btn-sm" target="_blank">📋 Ver items</a>' +
                '<button class="tbl-btn tbl-btn-danger tbl-btn-sm tbl-delete-cpt" data-slug="' + escHtml(cpt.slug) + '" data-label="' + escHtml(cpt.label) + '">🗑</button>' +
                '</div>' +
                '</div>';
        });
        html += '</div>';
        $container.html(html);
    }

    function generateEditUrl(slug) {
        // Detectar la URL de admin desde window.location
        var adminBase = '/wp-admin/';
        if (typeof ajaxurl !== 'undefined') {
            adminBase = ajaxurl.replace('admin-ajax.php', '');
        }
        return adminBase + 'edit.php?post_type=' + slug;
    }

    /* =========================================================
       Modal
       ========================================================= */
    function openModal(cpt) {
        editingSlug = cpt ? cpt.slug : null;
        var isEdit = !!cpt;
        var title = isEdit ? 'Editar CPT: ' + cpt.label : 'Nuevo Custom Post Type';

        var modalHtml = '<div class="tbl-modal-overlay">' +
            '<div class="tbl-modal" role="dialog" aria-modal="true" aria-label="' + escHtml(title) + '">' +
            '<div class="tbl-modal-header">' +
            '<h3>' + escHtml(title) + '</h3>' +
            '<button class="tbl-modal-close" aria-label="Cerrar"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>' +
            '</div>' +
            '<div class="tbl-modal-body">' +
            renderModalForm(cpt) +
            '</div>' +
            '<div class="tbl-modal-footer">' +
            '<button type="button" class="tbl-btn tbl-btn-secondary tbl-modal-cancel">Cancelar</button>' +
            '<button type="button" class="tbl-btn tbl-btn-primary" id="tbl-save-cpt">' + (isEdit ? '💾 Guardar cambios' : '✚ Crear CPT') + '</button>' +
            '</div>' +
            '</div>' +
            '</div>';

        $('body').append(modalHtml);
        setTimeout(function () { $('#tbl-cpt-label').focus(); }, 50);
    }

    function renderModalForm(cpt) {
        var label = cpt ? cpt.label : '';
        var slug = cpt ? cpt.slug : '';
        var icon = cpt ? (cpt.icon || 'dashicons-admin-post') : 'dashicons-admin-post';
        var hasArchive = cpt ? !!cpt.has_archive : false;
        var showInRest = cpt ? (cpt.show_in_rest !== false) : true;

        var slugAttrs = cpt ? 'readonly style="opacity:.6;cursor:not-allowed;"' : '';

        var html = '<div class="tbl-form-grid">' +
            '<div class="tbl-form-field">' +
            '<label for="tbl-cpt-label">Nombre (etiqueta)</label>' +
            '<input type="text" id="tbl-cpt-label" value="' + escHtml(label) + '" placeholder="Ej: Proyectos" />' +
            '</div>' +
            '<div class="tbl-form-field">' +
            '<label for="tbl-cpt-slug">Slug (identificador)</label>' +
            '<input type="text" id="tbl-cpt-slug" value="' + escHtml(slug) + '" placeholder="proyectos" ' + slugAttrs + ' />' +
            '<span class="tbl-hint">Solo letras, números y guion bajo. Máx 20 chars.</span>' +
            '</div>' +
            '<div class="tbl-form-field tbl-field-full">' +
            '<label>Icono del menú</label>' +
            '<input type="hidden" id="tbl-cpt-icon" value="' + escHtml(icon) + '" />' +
            '<div class="tbl-icon-selector">' + renderIconOptions(icon) + '</div>' +
            '</div>' +
            '<div class="tbl-form-field">' +
            '<label style="display:flex;align-items:center;gap:8px;cursor:pointer;">' +
            '<input type="checkbox" id="tbl-cpt-has-archive" ' + (hasArchive ? 'checked' : '') + ' style="width:auto;margin:0;cursor:pointer;" />' +
            'Tiene página de archivo</label>' +
            '</div>' +
            '<div class="tbl-form-field">' +
            '<label style="display:flex;align-items:center;gap:8px;cursor:pointer;">' +
            '<input type="checkbox" id="tbl-cpt-show-rest" ' + (showInRest ? 'checked' : '') + ' style="width:auto;margin:0;cursor:pointer;" />' +
            'Exponer en REST API</label>' +
            '</div>' +
            '</div>';

        // Sección de meta fields
        html += '<div class="tbl-fields-section">' +
            '<h4>📐 Meta Fields personalizados</h4>' +
            '<div class="tbl-fields-list" id="tbl-fields-list">' +
            renderFieldRows(cpt ? cpt.fields : []) +
            '</div>' +
            '<button type="button" class="tbl-add-field">+ Añadir campo</button>' +
            '</div>';

        return html;
    }

    function renderIconOptions(selected) {
        return icons.map(function (ic) {
            var sel = ic === selected ? ' selected' : '';
            return '<div class="tbl-icon-option' + sel + '" data-icon="' + ic + '" title="' + ic + '">' +
                '<span class="dashicons ' + ic + '"></span>' +
                '</div>';
        }).join('');
    }

    function renderFieldRows(fields) {
        if (!fields || fields.length === 0) return '';
        return fields.map(function (f) { return renderFieldRow(f); }).join('');
    }

    function renderFieldRow(f) {
        var key = f ? (f.key || '') : '';
        var label = f ? (f.label || '') : '';
        var type = f ? (f.type || 'text') : 'text';
        var description = f ? (f.description || '') : '';
        var options = f ? (f.options || '') : '';

        var typeOptions = fieldTypes.map(function (t) {
            return '<option value="' + t.value + '" ' + (t.value === type ? 'selected' : '') + '>' + t.label + '</option>';
        }).join('');

        var optionsDisplay = type === 'select' ? '' : 'display:none;';

        return '<div class="tbl-field-row">' +
            '<div>' +
            '<input type="text" class="tbl-field-label" placeholder="Etiqueta" value="' + escHtml(label) + '" />' +
            '<input type="text" class="tbl-field-key" placeholder="clave_field" value="' + escHtml(key) + '" style="margin-top:6px;" />' +
            '<input type="text" class="tbl-field-desc" placeholder="Descripción (opcional)" value="' + escHtml(description) + '" style="margin-top:6px;" />' +
            '<div class="tbl-field-options-wrap" style="' + optionsDisplay + 'margin-top:6px;">' +
            '<input type="text" class="tbl-field-options" placeholder="op1,op2,op3" value="' + escHtml(options) + '" />' +
            '</div>' +
            '</div>' +
            '<select class="tbl-field-type">' + typeOptions + '</select>' +
            '<button type="button" class="tbl-field-remove" title="Eliminar campo">✕</button>' +
            '</div>';
    }

    function addFieldRow() {
        var rowHtml = renderFieldRow(null);
        $('#tbl-fields-list').append(rowHtml);
    }

    function closeModal() {
        $('.tbl-modal-overlay').remove();
        editingSlug = null;
    }

    /* =========================================================
       Leer datos del formulario
       ========================================================= */
    function readFormData() {
        var fields = [];
        $('#tbl-fields-list .tbl-field-row').each(function () {
            var $row = $(this);
            var label = $row.find('.tbl-field-label').val().trim();
            var key = $row.find('.tbl-field-key').val().trim()
                .toLowerCase()
                .replace(/[^a-z0-9_]/g, '_')
                .replace(/__+/g, '_');
            var type = $row.find('.tbl-field-type').val();
            var desc = $row.find('.tbl-field-desc').val().trim();
            var opts = $row.find('.tbl-field-options').val().trim();

            if (!key) return;
            var f = { key: key, label: label || key, type: type, description: desc };
            if (type === 'select') f.options = opts;
            fields.push(f);
        });

        return {
            label: $('#tbl-cpt-label').val().trim(),
            slug: $('#tbl-cpt-slug').val().trim().toLowerCase().replace(/[^a-z0-9_]/g, '_'),
            icon: $('#tbl-cpt-icon').val() || 'dashicons-admin-post',
            has_archive: $('#tbl-cpt-has-archive').is(':checked'),
            show_in_rest: $('#tbl-cpt-show-rest').is(':checked'),
            fields: fields,
        };
    }

    /* =========================================================
       CRUD vía REST API
       ========================================================= */
    function saveCPT() {
        var data = readFormData();

        if (!data.label) { showToast('El nombre es obligatorio', 'error'); return; }
        if (!data.slug) { showToast('El slug es obligatorio', 'error'); return; }

        var $btn = $('#tbl-save-cpt').prop('disabled', true).text('Guardando…');

        if (editingSlug) {
            // Actualizar
            $.ajax({
                url: restUrl + '/' + editingSlug,
                method: 'PUT',
                headers: { 'X-WP-Nonce': nonce },
                contentType: 'application/json',
                data: JSON.stringify(data),
                success: function (res) {
                    cpts = res.cpts;
                    closeModal();
                    renderCPTList();
                    showToast('CPT actualizado correctamente ✓', 'success');
                },
                error: function (xhr) {
                    var msg = xhr.responseJSON ? xhr.responseJSON.message : 'Error al guardar';
                    showToast(msg, 'error');
                    $btn.prop('disabled', false).text('💾 Guardar cambios');
                }
            });
        } else {
            // Crear
            $.ajax({
                url: restUrl,
                method: 'POST',
                headers: { 'X-WP-Nonce': nonce },
                contentType: 'application/json',
                data: JSON.stringify(data),
                success: function (res) {
                    cpts.push(res.cpt);
                    closeModal();
                    renderCPTList();
                    showToast('CPT "' + res.cpt.label + '" creado ✓', 'success');
                },
                error: function (xhr) {
                    var msg = xhr.responseJSON ? xhr.responseJSON.message : 'Error al crear';
                    showToast(msg, 'error');
                    $btn.prop('disabled', false).text('✚ Crear CPT');
                }
            });
        }
    }

    function deleteCPT(slug) {
        $.ajax({
            url: restUrl + '/' + slug,
            method: 'DELETE',
            headers: { 'X-WP-Nonce': nonce },
            success: function () {
                cpts = cpts.filter(function (c) { return c.slug !== slug; });
                renderCPTList();
                showToast('CPT eliminado ✓', 'success');
            },
            error: function (xhr) {
                var msg = xhr.responseJSON ? xhr.responseJSON.message : 'Error al eliminar';
                showToast(msg, 'error');
            }
        });
    }

    /* =========================================================
       Helpers
       ========================================================= */
    function getCPTBySlug(slug) {
        return cpts.find(function (c) { return c.slug === slug; }) || null;
    }

    function escHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    var toastTimer;
    function showToast(msg, type) {
        clearTimeout(toastTimer);
        $('.tbl-toast').remove();
        var $t = $('<div class="tbl-toast ' + (type || '') + '">' + escHtml(msg) + '</div>');
        $('body').append($t);
        setTimeout(function () { $t.addClass('show'); }, 10);
        toastTimer = setTimeout(function () {
            $t.removeClass('show');
            setTimeout(function () { $t.remove(); }, 300);
        }, 3500);
    }

})(jQuery);
