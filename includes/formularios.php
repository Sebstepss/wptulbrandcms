<?php
/**
 * TulBrand CMS - Sistema de Formularios
 * Crea formularios funcionales en el frontend que heredan estilos del tema activo
 */

// Evitar acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_Formularios {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        // Registrar el bloque de Gutenberg
        add_action('init', array($this, 'register_block'));

        // Encolar assets del formulario
        add_action('wp_enqueue_scripts', array($this, 'enqueue_form_assets'));

        // Procesar envío del formulario
        add_action('wp_ajax_tulbrand_submit_form', array($this, 'process_form_submission'));
        add_action('wp_ajax_nopriv_tulbrand_submit_form', array($this, 'process_form_submission'));

        // Agregar menú de administración CRM
        add_action('admin_menu', array($this, 'add_crm_menu'), 5);

        // Encolar assets del admin CRM
        add_action('admin_enqueue_scripts', array($this, 'enqueue_crm_assets'));

        // AJAX para exportar a CSV
        add_action('wp_ajax_tulbrand_export_csv', array($this, 'export_to_csv'));

        // AJAX para eliminar envíos
        add_action('wp_ajax_tulbrand_delete_submission', array($this, 'delete_submission'));
    }

    /**
     * Registrar el bloque de Gutenberg
     */
    public function register_block() {
        // El script del editor solo carga si el addon Form Styles está activo
        $form_styles_active = get_option('tulbrand_addon_form_styles') === '1';

        // Registrar el script del bloque
        wp_register_script(
            'tulbrand-form-block-editor',
            TULBRAND_PLUGIN_URL . 'assets/form-block-editor.js',
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n'),
            TULBRAND_VERSION,
            true
        );

        // Registrar estilos del editor
        wp_register_style(
            'tulbrand-form-block-editor',
            TULBRAND_PLUGIN_URL . 'assets/form-block-editor.css',
            array('wp-edit-blocks'),
            TULBRAND_VERSION
        );

        // Registrar el bloque
        register_block_type('tulbrand/form', array_merge(
            $form_styles_active ? array(
                'editor_script' => 'tulbrand-form-block-editor',
                'editor_style'  => 'tulbrand-form-block-editor',
            ) : array(),
            array(
            'render_callback' => array($this, 'render_form_block'),
            'attributes' => array(
                'formId'          => array('type' => 'string',  'default' => ''),
                'formTitle'       => array('type' => 'string',  'default' => 'Formulario de Contacto'),
                'fields'          => array('type' => 'array',   'default' => array()),
                'submitText'      => array('type' => 'string',  'default' => 'Enviar'),
                'successMessage'  => array('type' => 'string',  'default' => "\u00a1Gracias! Tu mensaje ha sido enviado."),
                'emailTo'         => array('type' => 'string',  'default' => ''),
                // Style — inputs
                'inputBg'         => array('type' => 'string',  'default' => ''),
                'inputColor'      => array('type' => 'string',  'default' => ''),
                'inputBorder'     => array('type' => 'string',  'default' => ''),
                'inputBorderW'    => array('type' => 'integer', 'default' => 1),
                'inputRadius'     => array('type' => 'integer', 'default' => 4),
                'inputFontSize'   => array('type' => 'integer', 'default' => 16),
                'inputPaddingV'   => array('type' => 'integer', 'default' => 12),
                'inputPaddingH'   => array('type' => 'integer', 'default' => 12),
                // Style — labels
                'labelColor'      => array('type' => 'string',  'default' => ''),
                'labelFontSize'   => array('type' => 'integer', 'default' => 14),
                'labelFontWeight' => array('type' => 'string',  'default' => '600'),
                // Style — title
                'titleColor'      => array('type' => 'string',  'default' => ''),
                'titleFontSize'   => array('type' => 'integer', 'default' => 24),
                'titleFontWeight' => array('type' => 'string',  'default' => '700'),
                'titleAlign'      => array('type' => 'string',  'default' => 'left'),
                // Style — button
                'btnBg'           => array('type' => 'string',  'default' => '#007bff'),
                'btnColor'        => array('type' => 'string',  'default' => '#ffffff'),
                'btnBorderRadius' => array('type' => 'integer', 'default' => 4),
                'btnFontSize'     => array('type' => 'integer', 'default' => 16),
                'btnPaddingV'     => array('type' => 'integer', 'default' => 12),
                'btnPaddingH'     => array('type' => 'integer', 'default' => 24),
                'btnFullWidth'    => array('type' => 'boolean', 'default' => false),
                // Style — form wrapper
                'formBg'          => array('type' => 'string',  'default' => ''),
                'formPadding'     => array('type' => 'integer', 'default' => 0),
                'formBorderColor' => array('type' => 'string',  'default' => ''),
                'formBorderW'     => array('type' => 'integer', 'default' => 0),
                'formBorderRadius'=> array('type' => 'integer', 'default' => 0),
                'fieldGap'        => array('type' => 'integer', 'default' => 20),
            ) // end 'attributes'
            ) // end second array() of array_merge
        )); // end array_merge + register_block_type
    }

    /**
     * Renderizar el bloque en el frontend
     */
    public function render_form_block($attributes) {
        $form_id         = !empty($attributes['formId'])         ? $attributes['formId']         : 'form-' . uniqid();
        $form_title      = !empty($attributes['formTitle'])      ? $attributes['formTitle']       : 'Formulario de Contacto';
        $fields          = !empty($attributes['fields'])         ? $attributes['fields']          : $this->get_default_fields();
        $submit_text     = !empty($attributes['submitText'])     ? $attributes['submitText']      : 'Enviar';
        $success_message = !empty($attributes['successMessage']) ? $attributes['successMessage']  : '¡Gracias! Tu mensaje ha sido enviado.';
        $email_to        = !empty($attributes['emailTo'])        ? $attributes['emailTo']         : get_option('admin_email');

        // ── Build scoped CSS from style attributes ─────────────────────
        $a   = $attributes;
        $uid = esc_attr($form_id);

        $input_bg     = !empty($a['inputBg'])     ? esc_attr($a['inputBg'])         : 'transparent';
        $input_color  = !empty($a['inputColor'])  ? esc_attr($a['inputColor'])      : 'inherit';
        $input_border = !empty($a['inputBorder']) ? esc_attr($a['inputBorder'])     : '#ced4da';
        $ibw          = isset($a['inputBorderW']) ? intval($a['inputBorderW'])       : 1;
        $irad         = isset($a['inputRadius'])  ? intval($a['inputRadius'])        : 4;
        $ifs          = isset($a['inputFontSize'])? intval($a['inputFontSize'])      : 16;
        $ipv          = isset($a['inputPaddingV'])? intval($a['inputPaddingV'])      : 12;
        $iph          = isset($a['inputPaddingH'])? intval($a['inputPaddingH'])      : 12;

        $lc           = !empty($a['labelColor'])      ? esc_attr($a['labelColor'])      : 'inherit';
        $lfs          = isset($a['labelFontSize'])    ? intval($a['labelFontSize'])      : 14;
        $lfw          = !empty($a['labelFontWeight']) ? esc_attr($a['labelFontWeight']) : '600';

        $tc           = !empty($a['titleColor'])      ? esc_attr($a['titleColor'])      : 'inherit';
        $tfs          = isset($a['titleFontSize'])    ? intval($a['titleFontSize'])      : 24;
        $tfw          = !empty($a['titleFontWeight']) ? esc_attr($a['titleFontWeight']) : '700';
        $talign       = !empty($a['titleAlign'])      ? esc_attr($a['titleAlign'])      : 'left';

        $btn_bg       = !empty($a['btnBg'])           ? esc_attr($a['btnBg'])           : '#007bff';
        $btn_color    = !empty($a['btnColor'])        ? esc_attr($a['btnColor'])        : '#ffffff';
        $brad         = isset($a['btnBorderRadius'])  ? intval($a['btnBorderRadius'])   : 4;
        $bfs          = isset($a['btnFontSize'])      ? intval($a['btnFontSize'])        : 16;
        $bpv          = isset($a['btnPaddingV'])      ? intval($a['btnPaddingV'])        : 12;
        $bph          = isset($a['btnPaddingH'])      ? intval($a['btnPaddingH'])        : 24;
        $bfw          = !empty($a['btnFullWidth'])    ? 'width:100%;'                   : '';

        $form_bg      = !empty($a['formBg'])          ? esc_attr($a['formBg'])           : 'transparent';
        $fpad         = isset($a['formPadding'])      ? intval($a['formPadding'])         : 0;
        $fbc          = !empty($a['formBorderColor']) ? esc_attr($a['formBorderColor'])  : 'transparent';
        $fbw          = isset($a['formBorderW'])      ? intval($a['formBorderW'])         : 0;
        $fbr          = isset($a['formBorderRadius']) ? intval($a['formBorderRadius'])    : 0;
        $fgap         = isset($a['fieldGap'])         ? intval($a['fieldGap'])            : 20;

        $inline_css = "<style>
#$uid.tulbrand-form-wrapper{background:$form_bg;padding:{$fpad}px;border:{$fbw}px solid $fbc;border-radius:{$fbr}px;}
#$uid .tulbrand-form-title{color:$tc;font-size:{$tfs}px;font-weight:$tfw;text-align:$talign;margin:0 0 1rem 0;}
#$uid .tulbrand-form-fields{display:flex;flex-direction:column;gap:{$fgap}px;margin-bottom:1.25rem;}
#$uid .tulbrand-form-field{display:flex;flex-direction:column;gap:0.4rem;}
#$uid .tulbrand-form-field label{color:$lc;font-size:{$lfs}px;font-weight:$lfw;display:block;margin-bottom:4px;}
#$uid .tulbrand-form input[type=text],
#$uid .tulbrand-form input[type=email],
#$uid .tulbrand-form input[type=tel],
#$uid .tulbrand-form input[type=url],
#$uid .tulbrand-form input[type=number],
#$uid .tulbrand-form input[type=date],
#$uid .tulbrand-form textarea,
#$uid .tulbrand-form select{background:$input_bg;color:$input_color;border:{$ibw}px solid $input_border;border-radius:{$irad}px;font-size:{$ifs}px;padding:{$ipv}px {$iph}px;width:100%;box-sizing:border-box;font-family:inherit;}
#$uid .tulbrand-form textarea{resize:vertical;min-height:100px;}
#$uid .tulbrand-form-button{background:$btn_bg;color:$btn_color;border-radius:{$brad}px;font-size:{$bfs}px;padding:{$bpv}px {$bph}px;$bfw;display:inline-flex;align-items:center;justify-content:center;gap:0.5rem;font-weight:600;line-height:1.5;border:none;cursor:pointer;font-family:inherit;}
</style>";

        ob_start();
        echo $inline_css;
        ?>
        <div class="tulbrand-form-wrapper" id="<?php echo esc_attr($form_id); ?>">
            <form class="tulbrand-form" data-form-id="<?php echo esc_attr($form_id); ?>" data-email-to="<?php echo esc_attr($email_to); ?>">
                <?php if ($form_title): ?>
                    <h2 class="tulbrand-form-title"><?php echo esc_html($form_title); ?></h2>
                <?php endif; ?>

                <div class="tulbrand-form-fields">
                    <?php foreach ($fields as $field): ?>
                        <?php echo $this->render_field($field); ?>
                    <?php endforeach; ?>
                </div>

                <div class="tulbrand-form-messages">
                    <div class="tulbrand-form-success" style="display:none;" data-success-message="<?php echo esc_attr($success_message); ?>">
                        <?php echo esc_html($success_message); ?>
                    </div>
                    <div class="tulbrand-form-error" style="display:none;">
                        Hubo un error al enviar el formulario. Por favor, intenta de nuevo.
                    </div>
                </div>

                <div class="tulbrand-form-submit">
                    <button type="submit" class="tulbrand-form-button">
                        <span class="button-text"><?php echo esc_html($submit_text); ?></span>
                        <span class="button-loader" style="display:none;">⏳</span>
                    </button>
                </div>

                <?php wp_nonce_field('tulbrand_form_submit', 'tulbrand_form_nonce'); ?>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Renderizar un campo individual
     */
    private function render_field($field) {
        $type = !empty($field['type']) ? $field['type'] : 'text';
        $label = !empty($field['label']) ? $field['label'] : '';
        $name = !empty($field['name']) ? $field['name'] : '';
        $required = !empty($field['required']) ? true : false;
        $placeholder = !empty($field['placeholder']) ? $field['placeholder'] : '';
        $options = !empty($field['options']) ? $field['options'] : array();

        $required_attr = $required ? 'required' : '';
        $required_label = $required ? '<span class="required">*</span>' : '';

        ob_start();
        ?>
        <div class="tulbrand-form-field tulbrand-field-<?php echo esc_attr($type); ?>">
            <?php if ($label): ?>
                <label for="<?php echo esc_attr($name); ?>">
                    <?php echo esc_html($label); ?> <?php echo $required_label; ?>
                </label>
            <?php endif; ?>

            <?php
            switch ($type) {
                case 'textarea':
                    ?>
                    <textarea
                        id="<?php echo esc_attr($name); ?>"
                        name="<?php echo esc_attr($name); ?>"
                        placeholder="<?php echo esc_attr($placeholder); ?>"
                        <?php echo $required_attr; ?>
                        rows="5"
                    ></textarea>
                    <?php
                    break;

                case 'select':
                    ?>
                    <select
                        id="<?php echo esc_attr($name); ?>"
                        name="<?php echo esc_attr($name); ?>"
                        <?php echo $required_attr; ?>
                    >
                        <option value="">Selecciona una opción</option>
                        <?php foreach ($options as $option): ?>
                            <option value="<?php echo esc_attr($option['value']); ?>">
                                <?php echo esc_html($option['label']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php
                    break;

                case 'checkbox':
                    ?>
                    <div class="tulbrand-checkbox-group">
                        <?php foreach ($options as $option): ?>
                            <label class="tulbrand-checkbox-label">
                                <input
                                    type="checkbox"
                                    name="<?php echo esc_attr($name); ?>[]"
                                    value="<?php echo esc_attr($option['value']); ?>"
                                />
                                <?php echo esc_html($option['label']); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php
                    break;

                case 'radio':
                    ?>
                    <div class="tulbrand-radio-group">
                        <?php foreach ($options as $option): ?>
                            <label class="tulbrand-radio-label">
                                <input
                                    type="radio"
                                    name="<?php echo esc_attr($name); ?>"
                                    value="<?php echo esc_attr($option['value']); ?>"
                                    <?php echo $required_attr; ?>
                                />
                                <?php echo esc_html($option['label']); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php
                    break;

                default:
                    // text, email, tel, url, number, date
                    ?>
                    <input
                        type="<?php echo esc_attr($type); ?>"
                        id="<?php echo esc_attr($name); ?>"
                        name="<?php echo esc_attr($name); ?>"
                        placeholder="<?php echo esc_attr($placeholder); ?>"
                        <?php echo $required_attr; ?>
                    />
                    <?php
                    break;
            }
            ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Campos por defecto
     */
    private function get_default_fields() {
        return array(
            array(
                'type' => 'text',
                'label' => 'Nombre',
                'name' => 'nombre',
                'required' => true,
                'placeholder' => 'Tu nombre completo'
            ),
            array(
                'type' => 'email',
                'label' => 'Email',
                'name' => 'email',
                'required' => true,
                'placeholder' => 'tu@email.com'
            ),
            array(
                'type' => 'tel',
                'label' => 'Teléfono',
                'name' => 'telefono',
                'required' => false,
                'placeholder' => '+57 123 456 7890'
            ),
            array(
                'type' => 'textarea',
                'label' => 'Mensaje',
                'name' => 'mensaje',
                'required' => true,
                'placeholder' => 'Escribe tu mensaje aquí...'
            )
        );
    }

    /**
     * Encolar assets del formulario
     */
    public function enqueue_form_assets() {
        // CSS del formulario
        wp_enqueue_style(
            'tulbrand-form-style',
            TULBRAND_PLUGIN_URL . 'assets/form-style.css',
            array(),
            '1.0.0'
        );

        // JS del formulario
        wp_enqueue_script(
            'tulbrand-form-script',
            TULBRAND_PLUGIN_URL . 'assets/form-script.js',
            array('jquery'),
            '1.0.0',
            true
        );

        // Pasar datos a JavaScript
        wp_localize_script('tulbrand-form-script', 'tulbrandForm', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tulbrand_form_submit')
        ));
    }

    /**
     * Procesar envío del formulario
     */
    public function process_form_submission() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tulbrand_form_submit')) {
            wp_send_json_error(array('message' => 'Error de seguridad'));
            return;
        }

        // Obtener datos del formulario
        $form_data = isset($_POST['form_data']) ? $_POST['form_data'] : array();
        $email_to = isset($_POST['email_to']) ? sanitize_email($_POST['email_to']) : get_option('admin_email');

        if (empty($form_data)) {
            wp_send_json_error(array('message' => 'No se recibieron datos'));
            return;
        }

        // Preparar email
        $subject = 'Nuevo mensaje desde ' . get_bloginfo('name');
        $message = "Has recibido un nuevo mensaje desde el formulario de contacto:\n\n";

        foreach ($form_data as $field) {
            $label = sanitize_text_field($field['label']);
            $value = sanitize_text_field($field['value']);
            $message .= "$label: $value\n";
        }

        $message .= "\n---\n";
        $message .= "Enviado desde: " . home_url() . "\n";
        $message .= "Fecha: " . current_time('Y-m-d H:i:s') . "\n";

        $headers = array('Content-Type: text/plain; charset=UTF-8');

        // Guardar en base de datos primero
        $saved = $this->save_form_submission($form_data);

        // Intentar enviar email
        $sent = wp_mail($email_to, $subject, $message, $headers);

        // Responder con éxito si se guardó en BD, aunque falle el email
        if ($saved !== false) {
            wp_send_json_success(array(
                'message' => '¡Gracias! Tu mensaje ha sido enviado.'
            ));
        } else {
            wp_send_json_error(array(
                'message' => 'Error al enviar el mensaje. Intenta de nuevo.'
            ));
        }
    }

    /**
     * Guardar envío en base de datos
     */
    private function save_form_submission($form_data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tulbrand_form_submissions';

        // Crear tabla si no existe
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            form_data longtext NOT NULL,
            submitted_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Insertar datos
        $result = $wpdb->insert(
            $table_name,
            array(
                'form_data' => json_encode($form_data),
                'submitted_at' => current_time('mysql')
            )
        );

        return $result;
    }

    /**
     * Agregar menú de CRM
     */
    public function add_crm_menu() {
        add_menu_page(
            'CRM',                          // Título de la página
            'CRM',                          // Título del menú
            'manage_options',               // Capacidad requerida
            'tulbrand-crm',                 // Slug del menú
            array($this, 'render_crm_page'), // Función de callback
            'dashicons-clipboard',          // Dashicon nativo de WordPress
            3                               // Posición (arriba en el menú)
        );

        // Submenú: Formularios
        add_submenu_page(
            'tulbrand-crm',
            'Formularios',
            'Formularios',
            'manage_options',
            'tulbrand-crm',
            array($this, 'render_crm_page')
        );

        // Submenú: Envíos
        add_submenu_page(
            'tulbrand-crm',
            'Envíos',
            'Envíos',
            'manage_options',
            'tulbrand-crm-submissions',
            array($this, 'render_submissions_page')
        );
    }

    /**
     * Encolar assets del CRM admin
     */
    public function enqueue_crm_assets($hook) {
        // Solo cargar en páginas del CRM
        if (strpos($hook, 'tulbrand-crm') === false) {
            return;
        }

        wp_enqueue_style(
            'tulbrand-crm-style',
            TULBRAND_PLUGIN_URL . 'assets/crm-style.css',
            array(),
            '1.0.0'
        );

        wp_enqueue_script(
            'tulbrand-crm-script',
            TULBRAND_PLUGIN_URL . 'assets/crm-script.js',
            array('jquery'),
            '1.0.0',
            true
        );
        
        wp_localize_script('tulbrand-crm-script', 'tulbrandCRM', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tulbrand_crm')
        ));
    }

    /**
     * Renderizar página principal del CRM (Formularios)
     */
    public function render_crm_page() {
        global $wpdb;

        // Obtener todos los posts/páginas que tienen el bloque de formulario
        $forms = $this->get_all_forms();

        ?>
        <div class="wrap tulbrand-crm-wrap">
            <h1 class="wp-heading-inline">CRM - Formularios</h1>
            <hr class="wp-header-end">

            <div class="tulbrand-crm-content">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Título del Formulario</th>
                            <th>Ubicación</th>
                            <th>Campos</th>
                            <th>Envíos</th>
                            <th>Último Envío</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($forms)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px;">
                                    <p style="font-size: 16px; color: #666;">No hay formularios creados todavía.</p>
                                    <p>Crea una página o entrada y agrega el bloque <strong>"Formulario TulBrand"</strong>.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($forms as $form): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html($form['title']); ?></strong>
                                    </td>
                                    <td>
                                        <a href="<?php echo get_permalink($form['post_id']); ?>" target="_blank">
                                            <?php echo get_the_title($form['post_id']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo count($form['fields']); ?> campos</td>
                                    <td>
                                        <a href="<?php echo admin_url('admin.php?page=tulbrand-crm-submissions&form=' . urlencode($form['title'])); ?>">
                                            <?php echo $this->get_submissions_count_by_form($form['title']); ?> envíos
                                        </a>
                                    </td>
                                    <td><?php echo $this->get_last_submission_date($form['title']); ?></td>
                                    <td>
                                        <a href="<?php echo get_edit_post_link($form['post_id']); ?>" class="button button-small">Editar</a>
                                        <a href="<?php echo get_permalink($form['post_id']); ?>" target="_blank" class="button button-small">Ver</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }

    /**
     * Renderizar página de envíos
     */
    public function render_submissions_page() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tulbrand_form_submissions';

        // Filtro por formulario
        $form_filter = isset($_GET['form']) ? sanitize_text_field($_GET['form']) : '';

        // Paginación
        $per_page = 20;
        $page = isset($_GET['paged']) ? absint($_GET['paged']) : 1;
        $offset = ($page - 1) * $per_page;

        // Obtener envíos
        $submissions = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM $table_name ORDER BY submitted_at DESC LIMIT %d OFFSET %d",
                $per_page,
                $offset
            )
        );

        $total_submissions = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        $total_pages = ceil($total_submissions / $per_page);

        ?>
        <div class="wrap tulbrand-crm-wrap">
            <h1 class="wp-heading-inline">CRM - Envíos de Formularios</h1>

            <a href="<?php echo admin_url('admin.php?page=tulbrand-crm-submissions&action=export'); ?>" class="page-title-action">
                Exportar a CSV
            </a>

            <hr class="wp-header-end">

            <div class="tulbrand-crm-filters">
                <form method="get">
                    <input type="hidden" name="page" value="tulbrand-crm-submissions">
                    <input type="text" name="form" placeholder="Filtrar por formulario..." value="<?php echo esc_attr($form_filter); ?>">
                    <button type="submit" class="button">Filtrar</button>
                    <?php if ($form_filter): ?>
                        <a href="<?php echo admin_url('admin.php?page=tulbrand-crm-submissions'); ?>" class="button">Limpiar</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="tulbrand-crm-content">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th>Formulario</th>
                            <th>Datos</th>
                            <th style="width: 180px;">Fecha</th>
                            <th style="width: 100px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($submissions)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px;">
                                    <p style="font-size: 16px; color: #666;">No hay envíos todavía.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($submissions as $submission): ?>
                                <?php
                                $data = json_decode($submission->form_data, true);
                                $form_name = 'Formulario';

                                // Intentar obtener el nombre del formulario
                                foreach ($data as $field) {
                                    if (isset($field['name']) && $field['name'] === 'form_title') {
                                        $form_name = $field['value'];
                                        break;
                                    }
                                }
                                ?>
                                <tr>
                                    <td><?php echo $submission->id; ?></td>
                                    <td><strong><?php echo esc_html($form_name); ?></strong></td>
                                    <td>
                                        <details>
                                            <summary style="cursor: pointer; color: #2271b1;">Ver datos completos</summary>
                                            <div style="margin-top: 10px; padding: 10px; background: #f9f9f9; border-radius: 4px;">
                                                <?php foreach ($data as $field): ?>
                                                    <div style="margin-bottom: 8px;">
                                                        <strong><?php echo esc_html($field['label']); ?>:</strong>
                                                        <?php echo esc_html($field['value']); ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </details>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($submission->submitted_at)); ?></td>
                                    <td>
                                        <a href="#" class="button button-small delete-submission" data-id="<?php echo $submission->id; ?>">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if ($total_pages > 1): ?>
                    <div class="tablenav">
                        <div class="tablenav-pages">
                            <?php
                            echo paginate_links(array(
                                'base' => add_query_arg('paged', '%#%'),
                                'format' => '',
                                'prev_text' => '&laquo;',
                                'next_text' => '&raquo;',
                                'total' => $total_pages,
                                'current' => $page
                            ));
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Obtener todos los formularios
     */
    private function get_all_forms() {
        $args = array(
            'post_type' => array('post', 'page'),
            'posts_per_page' => -1,
            'post_status' => 'publish'
        );

        $posts = get_posts($args);
        $forms = array();

        foreach ($posts as $post) {
            if (has_block('tulbrand/form', $post)) {
                $blocks = parse_blocks($post->post_content);

                foreach ($blocks as $block) {
                    if ($block['blockName'] === 'tulbrand/form') {
                        $attrs = $block['attrs'];
                        $forms[] = array(
                            'post_id' => $post->ID,
                            'title' => !empty($attrs['formTitle']) ? $attrs['formTitle'] : 'Formulario',
                            'fields' => !empty($attrs['fields']) ? $attrs['fields'] : array(),
                            'email_to' => !empty($attrs['emailTo']) ? $attrs['emailTo'] : get_option('admin_email')
                        );
                    }
                }
            }
        }

        return $forms;
    }

    /**
     * Obtener total de envíos
     */
    private function get_total_submissions() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tulbrand_form_submissions';
        return $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
    }

    /**
     * Obtener envíos de hoy
     */
    private function get_submissions_today() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tulbrand_form_submissions';
        $today = current_time('Y-m-d');
        return $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE DATE(submitted_at) = %s",
                $today
            )
        );
    }

    /**
     * Obtener número de envíos por formulario
     */
    private function get_submissions_count_by_form($form_title) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tulbrand_form_submissions';

        // Buscar en form_data
        return $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE form_data LIKE %s",
                '%' . $wpdb->esc_like($form_title) . '%'
            )
        );
    }

    /**
     * Obtener fecha del último envío
     */
    private function get_last_submission_date($form_title) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tulbrand_form_submissions';

        $date = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT submitted_at FROM $table_name WHERE form_data LIKE %s ORDER BY submitted_at DESC LIMIT 1",
                '%' . $wpdb->esc_like($form_title) . '%'
            )
        );

        if ($date) {
            return human_time_diff(strtotime($date), current_time('timestamp')) . ' ago';
        }

        return 'Nunca';
    }

    /**
     * Exportar a CSV
     */
    public function export_to_csv() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tulbrand_form_submissions';

        $submissions = $wpdb->get_results("SELECT * FROM $table_name ORDER BY submitted_at DESC");

        if (empty($submissions)) {
            wp_die('No hay envíos para exportar.');
        }

        // Headers para descarga
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=formularios-export-' . date('Y-m-d') . '.csv');

        $output = fopen('php://output', 'w');

        // Cabecera del CSV
        fputcsv($output, array('ID', 'Formulario', 'Datos', 'Fecha'));

        // Datos
        foreach ($submissions as $submission) {
            $data = json_decode($submission->form_data, true);
            $form_name = 'Formulario';
            $data_string = '';

            foreach ($data as $field) {
                $data_string .= $field['label'] . ': ' . $field['value'] . ' | ';
            }

            fputcsv($output, array(
                $submission->id,
                $form_name,
                rtrim($data_string, ' | '),
                $submission->submitted_at
            ));
        }

        fclose($output);
        exit;
    }

    /**
     * Eliminar un envío
     */
    public function delete_submission() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'tulbrand_crm')) {
            wp_send_json_error(array('message' => 'Error de seguridad'));
            return;
        }

        // Verificar permisos
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'No tienes permisos'));
            return;
        }

        $submission_id = isset($_POST['submission_id']) ? absint($_POST['submission_id']) : 0;

        if (!$submission_id) {
            wp_send_json_error(array('message' => 'ID inválido'));
            return;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'tulbrand_form_submissions';

        $deleted = $wpdb->delete(
            $table_name,
            array('id' => $submission_id),
            array('%d')
        );

        if ($deleted) {
            wp_send_json_success(array('message' => 'Envío eliminado correctamente'));
        } else {
            wp_send_json_error(array('message' => 'Error al eliminar el envío'));
        }
    }
}

// Inicializar
TulBrand_Formularios::get_instance();
