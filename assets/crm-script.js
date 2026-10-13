/**
 * TulBrand CMS - Script del CRM
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        // Manejar exportación CSV
        $('.page-title-action[href*="action=export"]').on('click', function (e) {
            e.preventDefault();
            var url = $(this).attr('href');

            // Abrir en nueva ventana para descargar
            window.location.href = url.replace('admin.php', 'admin-ajax.php') + '&action=tulbrand_export_csv';
        });

        // Manejar eliminación de envíos
        $('.delete-submission').on('click', function (e) {
            e.preventDefault();

            var $button = $(this);
            var submissionId = $button.data('id');

            if (!confirm('¿Estás seguro de que quieres eliminar este envío?')) {
                return;
            }

            $button.prop('disabled', true).text('Eliminando...');

            $.ajax({
                url: tulbrandCRM.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'tulbrand_delete_submission',
                    nonce: tulbrandCRM.nonce,
                    submission_id: submissionId
                },
                success: function (response) {
                    if (response.success) {
                        $button.closest('tr').fadeOut(400, function () {
                            $(this).remove();

                            // Si no quedan más filas, recargar la página
                            if ($('.tulbrand-crm-content tbody tr').length === 0) {
                                location.reload();
                            }
                        });
                    } else {
                        alert('Error al eliminar el envío: ' + response.data.message);
                        $button.prop('disabled', false).text('Eliminar');
                    }
                },
                error: function () {
                    alert('Error al eliminar el envío. Intenta de nuevo.');
                    $button.prop('disabled', false).text('Eliminar');
                }
            });
        });

        // Expandir/contraer detalles con animación
        $('details').on('toggle', function () {
            if (this.open) {
                $(this).find('div').hide().slideDown(200);
            }
        });
    });

})(jQuery);
