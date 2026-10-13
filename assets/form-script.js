/**
 * TulBrand CMS - Script de Formularios
 * Maneja el envío de formularios via AJAX
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        // Manejar envío de formularios
        $('.tulbrand-form').on('submit', function (e) {
            e.preventDefault();

            var $form = $(this);
            var $button = $form.find('.tulbrand-form-button');
            var $buttonText = $button.find('.button-text');
            var $buttonLoader = $button.find('.button-loader');
            var $successMessage = $form.find('.tulbrand-form-success');
            var $errorMessage = $form.find('.tulbrand-form-error');

            // Validar formulario
            if (!$form[0].checkValidity()) {
                $form[0].reportValidity();
                return;
            }

            // Deshabilitar botón
            $button.prop('disabled', true);
            $buttonText.hide();
            $buttonLoader.show();

            // Ocultar mensajes anteriores
            $successMessage.hide();
            $errorMessage.hide();

            // Recopilar datos del formulario
            var formData = [];
            $form.find('input, textarea, select').each(function () {
                var $field = $(this);
                var name = $field.attr('name');
                var type = $field.attr('type');
                var value = $field.val();
                var label = $form.find('label[for="' + $field.attr('id') + '"]').text().replace('*', '').trim();

                // Skip si es el nonce
                if (name === 'tulbrand_form_nonce' || name === '_wp_http_referer') {
                    return;
                }

                // Manejar checkboxes
                if (type === 'checkbox') {
                    if ($field.is(':checked')) {
                        formData.push({
                            name: name,
                            label: label,
                            value: value
                        });
                    }
                }
                // Manejar radios
                else if (type === 'radio') {
                    if ($field.is(':checked')) {
                        formData.push({
                            name: name,
                            label: label,
                            value: value
                        });
                    }
                }
                // Otros campos
                else if (value) {
                    formData.push({
                        name: name,
                        label: label,
                        value: value
                    });
                }
            });

            // Enviar via AJAX
            $.ajax({
                url: tulbrandForm.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'tulbrand_submit_form',
                    nonce: tulbrandForm.nonce,
                    form_data: formData,
                    email_to: $form.data('email-to')
                },
                success: function (response) {
                    if (response.success) {
                        // Mostrar mensaje de éxito
                        $successMessage.text(response.data.message).fadeIn();

                        // Resetear formulario
                        $form[0].reset();

                        // Scroll al mensaje
                        $('html, body').animate({
                            scrollTop: $successMessage.offset().top - 100
                        }, 500);

                        // Ocultar mensaje después de 5 segundos
                        setTimeout(function () {
                            $successMessage.fadeOut();
                        }, 5000);
                    } else {
                        // Mostrar mensaje de error
                        $errorMessage.text(response.data.message).fadeIn();

                        // Scroll al mensaje
                        $('html, body').animate({
                            scrollTop: $errorMessage.offset().top - 100
                        }, 500);
                    }
                },
                error: function () {
                    // Mostrar mensaje de error genérico
                    $errorMessage.text('Hubo un error al enviar el formulario. Por favor, intenta de nuevo.').fadeIn();

                    // Scroll al mensaje
                    $('html, body').animate({
                        scrollTop: $errorMessage.offset().top - 100
                    }, 500);
                },
                complete: function () {
                    // Rehabilitar botón
                    $button.prop('disabled', false);
                    $buttonText.show();
                    $buttonLoader.hide();
                }
            });
        });

        // Validación en tiempo real
        $('.tulbrand-form input, .tulbrand-form textarea, .tulbrand-form select').on('blur', function () {
            var $field = $(this);
            if ($field[0].validity.valid) {
                $field.removeClass('invalid').addClass('valid');
            } else {
                $field.removeClass('valid').addClass('invalid');
            }
        });

        // Limpiar clases de validación al escribir
        $('.tulbrand-form input, .tulbrand-form textarea, .tulbrand-form select').on('input', function () {
            var $field = $(this);
            if ($field.hasClass('invalid') || $field.hasClass('valid')) {
                $field.removeClass('invalid valid');
            }
        });
    });

})(jQuery);
