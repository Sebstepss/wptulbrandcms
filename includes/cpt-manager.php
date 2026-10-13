<?php
/**
 * TulBrand CMS — CPT Manager
 * Gestiona Custom Post Types dinámicos, meta fields y el bloque Carousel.
 */

if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_CPT_Manager {

    private static $instance = null;
    private $option_key = 'tulbrand_cpt_list';

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Registrar CPTs guardados en cuanto carguen los posts
        add_action('init', array($this, 'register_all_cpts'), 5);

        // REST API para gestionar CPTs desde el admin
        add_action('rest_api_init', array($this, 'register_rest_routes'));

        // Bloque Gutenberg Carousel
        add_action('init', array($this, 'register_carousel_block'));

        // Encolar assets en el admin (solo la página del plugin)
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Encolar assets del bloque en el editor
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_assets'));

        // Meta boxes para los CPTs
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_fields'), 10, 2);

        // REST API: exponer meta fields de los CPTs
        add_action('rest_api_init', array($this, 'expose_meta_in_rest'));
    }

    // =========================================================
    // REGISTRO DE CPTs
    // =========================================================

    public function register_all_cpts() {
        $cpts = $this->get_cpts();
        foreach ($cpts as $cpt) {
            $this->register_single_cpt($cpt);
        }
    }

    private function register_single_cpt($cpt) {
        if (empty($cpt['slug'])) return;

        $slug  = sanitize_key($cpt['slug']);
        $label = !empty($cpt['label']) ? sanitize_text_field($cpt['label']) : ucfirst($slug);
        $icon  = !empty($cpt['icon'])  ? sanitize_text_field($cpt['icon'])  : 'dashicons-admin-post';

        $labels = array(
            'name'               => $label,
            'singular_name'      => $label,
            'add_new'            => 'Añadir nuevo',
            'add_new_item'       => 'Añadir nuevo ' . $label,
            'edit_item'          => 'Editar ' . $label,
            'new_item'           => 'Nuevo ' . $label,
            'view_item'          => 'Ver ' . $label,
            'search_items'       => 'Buscar ' . $label,
            'not_found'          => 'No se encontraron ' . $label,
            'not_found_in_trash' => 'No hay ' . $label . ' en la papelera',
            'menu_name'          => $label,
        );

        $show_in_rest = !empty($cpt['show_in_rest']) ? (bool)$cpt['show_in_rest'] : true;

        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => $slug),
            'capability_type'    => 'post',
            'has_archive'        => !empty($cpt['has_archive']) ? (bool)$cpt['has_archive'] : false,
            'hierarchical'       => false,
            'menu_position'      => null,
            'menu_icon'          => $icon,
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'       => $show_in_rest,
        );

        register_post_type($slug, $args);
    }

    // =========================================================
    // META BOXES
    // =========================================================

    public function add_meta_boxes() {
        $cpts = $this->get_cpts();
        foreach ($cpts as $cpt) {
            if (empty($cpt['slug']) || empty($cpt['fields'])) continue;

            add_meta_box(
                'tulbrand_cpt_meta_' . $cpt['slug'],
                'Campos Personalizados — ' . esc_html($cpt['label']),
                array($this, 'render_meta_box'),
                $cpt['slug'],
                'normal',
                'high',
                array('cpt' => $cpt)
            );
        }
    }

    public function render_meta_box($post, $metabox) {
        $cpt    = $metabox['args']['cpt'];
        $fields = $cpt['fields'];

        wp_nonce_field('tulbrand_save_meta_' . $cpt['slug'], 'tulbrand_meta_nonce');

        echo '<div class="tulbrand-meta-box">';
        foreach ($fields as $field) {
            if (empty($field['key'])) continue;
            $key   = sanitize_key($field['key']);
            $label = !empty($field['label']) ? esc_html($field['label']) : $key;
            $type  = !empty($field['type'])  ? $field['type'] : 'text';
            $value = get_post_meta($post->ID, '_tulbrand_' . $key, true);

            echo '<div class="tulbrand-meta-field">';
            echo '<label for="tulbrand_field_' . esc_attr($key) . '"><strong>' . $label . '</strong></label>';

            switch ($type) {
                case 'image':
                    $img_url = !empty($value) ? esc_url($value) : '';
                    echo '<div class="tulbrand-image-field">';
                    echo '<input type="hidden" id="tulbrand_field_' . esc_attr($key) . '" name="tulbrand_meta[' . esc_attr($key) . ']" value="' . $img_url . '" />';
                    echo '<div class="tulbrand-img-preview">';
                    if ($img_url) {
                        echo '<img src="' . $img_url . '" style="max-width:200px;max-height:150px;display:block;margin-bottom:8px;" />';
                    }
                    echo '</div>';
                    echo '<button type="button" class="button tulbrand-meta-image-upload" data-target="tulbrand_field_' . esc_attr($key) . '">📷 Seleccionar imagen</button>';
                    if ($img_url) {
                        echo ' <button type="button" class="button tulbrand-meta-image-remove" data-target="tulbrand_field_' . esc_attr($key) . '">✕ Quitar</button>';
                    }
                    echo '</div>';
                    break;

                case 'textarea':
                    echo '<textarea id="tulbrand_field_' . esc_attr($key) . '" name="tulbrand_meta[' . esc_attr($key) . ']" rows="4" class="large-text">' . esc_textarea($value) . '</textarea>';
                    break;

                case 'number':
                    echo '<input type="number" id="tulbrand_field_' . esc_attr($key) . '" name="tulbrand_meta[' . esc_attr($key) . ']" value="' . esc_attr($value) . '" class="regular-text" />';
                    break;

                case 'url':
                    echo '<input type="url" id="tulbrand_field_' . esc_attr($key) . '" name="tulbrand_meta[' . esc_attr($key) . ']" value="' . esc_url($value) . '" class="large-text" />';
                    break;

                case 'color':
                    echo '<input type="color" id="tulbrand_field_' . esc_attr($key) . '" name="tulbrand_meta[' . esc_attr($key) . ']" value="' . esc_attr($value) . '" />';
                    break;

                case 'select':
                    $options = !empty($field['options']) ? array_map('trim', explode(',', $field['options'])) : array();
                    echo '<select id="tulbrand_field_' . esc_attr($key) . '" name="tulbrand_meta[' . esc_attr($key) . ']" class="regular-text">';
                    foreach ($options as $opt) {
                        $selected = selected($value, $opt, false);
                        echo '<option value="' . esc_attr($opt) . '" ' . $selected . '>' . esc_html($opt) . '</option>';
                    }
                    echo '</select>';
                    break;

                case 'text':
                default:
                    echo '<input type="text" id="tulbrand_field_' . esc_attr($key) . '" name="tulbrand_meta[' . esc_attr($key) . ']" value="' . esc_attr($value) . '" class="large-text" />';
                    break;
            }

            if (!empty($field['description'])) {
                echo '<p class="description">' . esc_html($field['description']) . '</p>';
            }

            echo '</div>'; // .tulbrand-meta-field
        }
        echo '</div>'; // .tulbrand-meta-box

        // Script inline para el uploader de imágenes en meta boxes
        ?>
        <script>
        (function($){
            $(document).ready(function(){
                var mediaUploaders = {};

                $(document).on('click', '.tulbrand-meta-image-upload', function(e){
                    e.preventDefault();
                    var targetId = $(this).data('target');
                    var $button  = $(this);

                    if (mediaUploaders[targetId]) {
                        mediaUploaders[targetId].open();
                        return;
                    }

                    mediaUploaders[targetId] = wp.media({
                        title   : 'Seleccionar imagen',
                        button  : { text: 'Usar esta imagen' },
                        multiple: false
                    });

                    mediaUploaders[targetId].on('select', function(){
                        var attachment = mediaUploaders[targetId].state().get('selection').first().toJSON();
                        $('#' + targetId).val(attachment.url);
                        var $preview = $button.closest('.tulbrand-image-field').find('.tulbrand-img-preview');
                        $preview.html('<img src="' + attachment.url + '" style="max-width:200px;max-height:150px;display:block;margin-bottom:8px;" />');
                        // Mostrar botón quitar
                        if (!$button.siblings('.tulbrand-meta-image-remove').length) {
                            $button.after(' <button type="button" class="button tulbrand-meta-image-remove" data-target="' + targetId + '">✕ Quitar</button>');
                        }
                    });

                    mediaUploaders[targetId].open();
                });

                $(document).on('click', '.tulbrand-meta-image-remove', function(e){
                    e.preventDefault();
                    var targetId = $(this).data('target');
                    $('#' + targetId).val('');
                    $(this).closest('.tulbrand-image-field').find('.tulbrand-img-preview').html('');
                    $(this).remove();
                });
            });
        })(jQuery);
        </script>
        <?php
    }

    public function save_meta_fields($post_id, $post) {
        // Verificar nonce
        if (!isset($_POST['tulbrand_meta_nonce'])) return;
        
        $cpt_slug = $post->post_type;
        if (!wp_verify_nonce($_POST['tulbrand_meta_nonce'], 'tulbrand_save_meta_' . $cpt_slug)) return;

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        if (!isset($_POST['tulbrand_meta']) || !is_array($_POST['tulbrand_meta'])) return;

        $cpt = $this->get_cpt_by_slug($cpt_slug);
        if (!$cpt || empty($cpt['fields'])) return;

        foreach ($cpt['fields'] as $field) {
            if (empty($field['key'])) continue;
            $key  = sanitize_key($field['key']);
            $type = !empty($field['type']) ? $field['type'] : 'text';

            if (!array_key_exists($key, $_POST['tulbrand_meta'])) continue;

            $raw = $_POST['tulbrand_meta'][$key];
            switch ($type) {
                case 'url':
                case 'image':
                    $val = esc_url_raw($raw);
                    break;
                case 'number':
                    $val = floatval($raw);
                    break;
                case 'textarea':
                    $val = sanitize_textarea_field($raw);
                    break;
                default:
                    $val = sanitize_text_field($raw);
            }

            update_post_meta($post_id, '_tulbrand_' . $key, $val);
        }
    }

    // =========================================================
    // REST API — GESTIÓN DE CPTs
    // =========================================================

    public function register_rest_routes() {
        register_rest_route('tulbrand/v1', '/cpts', array(
            array(
                'methods'             => 'GET',
                'callback'            => array($this, 'rest_get_cpts'),
                'permission_callback' => array($this, 'rest_admin_permission'),
            ),
            array(
                'methods'             => 'POST',
                'callback'            => array($this, 'rest_save_cpt'),
                'permission_callback' => array($this, 'rest_admin_permission'),
            ),
        ));

        register_rest_route('tulbrand/v1', '/cpts/(?P<slug>[a-z0-9_-]+)', array(
            array(
                'methods'             => 'DELETE',
                'callback'            => array($this, 'rest_delete_cpt'),
                'permission_callback' => array($this, 'rest_admin_permission'),
            ),
            array(
                'methods'             => 'PUT',
                'callback'            => array($this, 'rest_update_cpt'),
                'permission_callback' => array($this, 'rest_admin_permission'),
            ),
        ));

        // Endpoint para obtener items de un CPT con sus meta fields
        register_rest_route('tulbrand/v1', '/cpt-items/(?P<slug>[a-z0-9_-]+)', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'rest_get_cpt_items'),
            'permission_callback' => '__return_true',
        ));
    }

    public function rest_admin_permission() {
        return current_user_can('manage_options');
    }

    public function rest_get_cpts($request) {
        return rest_ensure_response($this->get_cpts());
    }

    public function rest_save_cpt($request) {
        $body = $request->get_json_params();
        if (empty($body['slug'])) {
            return new WP_Error('no_slug', 'El slug es obligatorio', array('status' => 400));
        }

        $slug = sanitize_key($body['slug']);
        $cpts = $this->get_cpts();

        // No duplicar
        foreach ($cpts as $existing) {
            if ($existing['slug'] === $slug) {
                return new WP_Error('duplicate', 'Ya existe un CPT con ese slug', array('status' => 409));
            }
        }

        $new_cpt = $this->sanitize_cpt_data($body);
        $cpts[]  = $new_cpt;
        update_option($this->option_key, $cpts);

        // Flush rewrite rules
        $this->register_single_cpt($new_cpt);
        flush_rewrite_rules();

        return rest_ensure_response(array('success' => true, 'cpt' => $new_cpt));
    }

    public function rest_update_cpt($request) {
        $slug = $request->get_param('slug');
        $body = $request->get_json_params();
        $cpts = $this->get_cpts();

        $found = false;
        foreach ($cpts as &$cpt) {
            if ($cpt['slug'] === $slug) {
                $cpt  = $this->sanitize_cpt_data(array_merge($cpt, $body));
                $found = true;
                break;
            }
        }
        unset($cpt);

        if (!$found) {
            return new WP_Error('not_found', 'CPT no encontrado', array('status' => 404));
        }

        update_option($this->option_key, $cpts);
        flush_rewrite_rules();

        return rest_ensure_response(array('success' => true, 'cpts' => $cpts));
    }

    public function rest_delete_cpt($request) {
        $slug = $request->get_param('slug');
        $cpts = $this->get_cpts();
        $cpts = array_values(array_filter($cpts, function($c) use ($slug) {
            return $c['slug'] !== $slug;
        }));

        update_option($this->option_key, $cpts);
        flush_rewrite_rules();

        return rest_ensure_response(array('success' => true));
    }

    public function rest_get_cpt_items($request) {
        $slug = $request->get_param('slug');
        $cpts = $this->get_cpts();
        $cpt  = null;
        foreach ($cpts as $c) {
            if ($c['slug'] === $slug) { $cpt = $c; break; }
        }

        if (!$cpt) {
            return new WP_Error('not_found', 'CPT no encontrado', array('status' => 404));
        }

        $query = new WP_Query(array(
            'post_type'      => $slug,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        ));

        $items = array();
        if ($query->have_posts()) {
            foreach ($query->posts as $post) {
                $item = array(
                    'id'        => $post->ID,
                    'title'     => $post->post_title,
                    'excerpt'   => get_the_excerpt($post),
                    'permalink' => get_permalink($post),
                    'thumbnail' => get_the_post_thumbnail_url($post, 'full'),
                );

                // Añadir meta fields
                if (!empty($cpt['fields'])) {
                    foreach ($cpt['fields'] as $field) {
                        if (empty($field['key'])) continue;
                        $key = sanitize_key($field['key']);
                        $item[$key] = get_post_meta($post->ID, '_tulbrand_' . $key, true);
                    }
                }

                $items[] = $item;
            }
        }

        return rest_ensure_response(array(
            'cpt'   => $cpt,
            'items' => $items,
        ));
    }

    // Exponer meta fields en la REST API de WordPress para los CPTs
    public function expose_meta_in_rest() {
        $cpts = $this->get_cpts();
        foreach ($cpts as $cpt) {
            if (empty($cpt['slug']) || empty($cpt['fields'])) continue;
            foreach ($cpt['fields'] as $field) {
                if (empty($field['key'])) continue;
                register_post_meta($cpt['slug'], '_tulbrand_' . $field['key'], array(
                    'show_in_rest'  => true,
                    'single'        => true,
                    'type'          => 'string',
                    'auth_callback' => function() { return current_user_can('edit_posts'); },
                ));
            }
        }
    }

    // =========================================================
    // BLOQUE GUTENBERG CAROUSEL
    // =========================================================

    public function register_carousel_block() {
        if (!function_exists('register_block_type')) return;

        register_block_type('tulbrand/cpt-carousel', array(
            'editor_script'   => 'tulbrand-cpt-carousel-editor',
            'render_callback' => array($this, 'render_carousel_block'),
            'attributes'      => array(
                'cptSlug'        => array('type' => 'string',  'default' => ''),
                'fields'         => array('type' => 'array',   'default' => array(), 'items' => array('type' => 'string')),
                'postsPerPage'   => array('type' => 'number',  'default' => 5),
                'autoPlay'       => array('type' => 'boolean', 'default' => true),
                'autoPlaySpeed'  => array('type' => 'number',  'default' => 4000),
                'showTitle'      => array('type' => 'boolean', 'default' => true),
                'showExcerpt'    => array('type' => 'boolean', 'default' => false),
                'showImage'      => array('type' => 'boolean', 'default' => true),
                'showButton'     => array('type' => 'boolean', 'default' => false),
                'clickableItem'  => array('type' => 'boolean', 'default' => false),
                'buttonText'     => array('type' => 'string',  'default' => 'Ver más'),
                'cardBg'         => array('type' => 'string',  'default' => '#ffffff'),
                'cardRadius'     => array('type' => 'number',  'default' => 12),
                'cardPadding'    => array('type' => 'number',  'default' => 24),
                // Título
                'titleTag'       => array('type' => 'string',  'default' => 'h3'),
                'titleColor'     => array('type' => 'string',  'default' => ''),
                // Texto
                'textColor'      => array('type' => 'string',  'default' => ''),
                'accentColor'    => array('type' => 'string',  'default' => '#000000'),
                // Layout
                'slidesVisible'  => array('type' => 'number',  'default' => 3),
                'gap'            => array('type' => 'number',  'default' => 24),
                // Imagen
                'imgAspect'      => array('type' => 'string',  'default' => 'custom'),
                'imgHeight'      => array('type' => 'number',  'default' => 220),
                'imgFit'         => array('type' => 'string',  'default' => 'cover'),
                'imgBorderW'     => array('type' => 'number',  'default' => 0),
                'imgBorderColor' => array('type' => 'string',  'default' => '#cccccc'),
                'imgBorderRadius'=> array('type' => 'number',  'default' => -1),
                // Navegación
                'navStyle'       => array('type' => 'string',  'default' => 'dots'),
                'navColor'       => array('type' => 'string',  'default' => '#000000'),
            ),
        ));
    }

    public function render_carousel_block($attrs) {
        $slug           = !empty($attrs['cptSlug']) ? sanitize_key($attrs['cptSlug']) : '';
        $fields         = !empty($attrs['fields']) && is_array($attrs['fields']) ? $attrs['fields'] : array();
        $posts_per_page = isset($attrs['postsPerPage']) ? intval($attrs['postsPerPage']) : 5;
        $auto_play      = !empty($attrs['autoPlay']) ? 'true' : 'false';
        $auto_speed     = isset($attrs['autoPlaySpeed']) ? intval($attrs['autoPlaySpeed']) : 4000;
        $show_title     = !isset($attrs['showTitle']) || !empty($attrs['showTitle']);
        $show_excerpt   = !empty($attrs['showExcerpt']);
        $show_image     = !isset($attrs['showImage']) || !empty($attrs['showImage']);
        $show_button    = !empty($attrs['showButton']);
        $clickable_item = !empty($attrs['clickableItem']);
        $button_text    = !empty($attrs['buttonText']) ? esc_html($attrs['buttonText']) : 'Ver más';
        $card_bg        = !empty($attrs['cardBg']) ? esc_attr($attrs['cardBg']) : '#ffffff';
        $card_radius    = isset($attrs['cardRadius']) ? intval($attrs['cardRadius']) : 12;
        $card_padding   = isset($attrs['cardPadding']) ? intval($attrs['cardPadding']) : 24;
        // Título — solo tag. El color va como CSS var al wrapper; el tema controla tamaño y peso.
        $title_tag    = !empty($attrs['titleTag']) ? esc_attr($attrs['titleTag']) : 'h3';
        $allowed_tags = array('h1','h2','h3','h4','h5','h6');
        if (!in_array($title_tag, $allowed_tags)) $title_tag = 'h3';
        // Si el usuario no ha cambiado el color (valor vacío o por defecto), no se inyecta la var
        // y el tema controla el color. Solo se inyecta si el usuario eligió un color explícito.
        $title_color  = isset($attrs['titleColor']) && $attrs['titleColor'] !== '' ? esc_attr($attrs['titleColor']) : '';
        // Texto — mismo criterio
        $text_color   = isset($attrs['textColor']) && $attrs['textColor'] !== '' ? esc_attr($attrs['textColor']) : '';
        $accent_color   = !empty($attrs['accentColor']) ? esc_attr($attrs['accentColor']) : '#000000';
        // Layout
        $slides_visible = isset($attrs['slidesVisible']) ? intval($attrs['slidesVisible']) : 3;
        $gap            = isset($attrs['gap']) ? intval($attrs['gap']) : 24;
        // Imagen
        $img_aspect     = !empty($attrs['imgAspect']) ? $attrs['imgAspect'] : 'custom';
        $img_height     = isset($attrs['imgHeight']) ? intval($attrs['imgHeight']) : 220;
        $img_fit        = !empty($attrs['imgFit']) ? esc_attr($attrs['imgFit']) : 'cover';
        $img_border_w   = isset($attrs['imgBorderW']) ? intval($attrs['imgBorderW']) : 0;
        $img_border_clr = !empty($attrs['imgBorderColor']) ? esc_attr($attrs['imgBorderColor']) : '#cccccc';
        $img_border_rad = isset($attrs['imgBorderRadius']) ? intval($attrs['imgBorderRadius']) : -1;
        $img_radius     = $img_border_rad >= 0 ? $img_border_rad . 'px' : max(0, $card_radius - 4) . 'px';
        // Navegación
        $nav_style      = !empty($attrs['navStyle']) ? esc_attr($attrs['navStyle']) : 'dots';
        $nav_color      = !empty($attrs['navColor']) ? esc_attr($attrs['navColor']) : '#000000';

        // Construir estilo del contenedor de imagen
        $img_wrap_style = 'overflow:hidden;margin-bottom:16px;width:100%;border-radius:' . $img_radius . ';';
        if ($img_aspect !== 'custom') {
            $img_wrap_style .= 'aspect-ratio:' . esc_attr($img_aspect) . ';';
        } else {
            $img_wrap_style .= 'height:' . $img_height . 'px;';
        }
        if ($img_border_w > 0) {
            $img_wrap_style .= 'border:' . $img_border_w . 'px solid ' . $img_border_clr . ';';
        }

        if (!$slug) return '<p>' . esc_html__('Selecciona un CPT en el editor.', 'tulbrandcms') . '</p>';

        $query = new WP_Query(array(
            'post_type'      => $slug,
            'posts_per_page' => $posts_per_page,
            'post_status'    => 'publish',
        ));

        if (!$query->have_posts()) {
            return '<p>' . esc_html__('No hay items publicados en este CPT.', 'tulbrandcms') . '</p>';
        }

        // Cargar CSS del frontend
        wp_enqueue_style('tulbrand-cpt-carousel', TULBRAND_PLUGIN_URL . 'assets/cpt-carousel-frontend.css', array(), TULBRAND_VERSION);
        wp_enqueue_script('tulbrand-cpt-carousel', TULBRAND_PLUGIN_URL . 'assets/cpt-carousel-frontend.js', array(), TULBRAND_VERSION, true);

        $uid = 'tbl-carousel-' . uniqid();

        $slides_md = min(2, $slides_visible);
        $slides_sm = 1;

        ob_start();
        ?>
        <div class="tbl-cpt-carousel-wrap" id="<?php echo esc_attr($uid); ?>"
             data-autoplay="<?php echo $auto_play; ?>"
             data-speed="<?php echo $auto_speed; ?>"
             data-visible="<?php echo $slides_visible; ?>"
             data-visible-md="<?php echo $slides_md; ?>"
             data-visible-sm="<?php echo $slides_sm; ?>"
             data-navstyle="<?php echo $nav_style; ?>"
             style="--tbl-gap:<?php echo $gap; ?>px; --tbl-nav-color:<?php echo $nav_color; ?>;<?php
                if ($title_color) echo '--tbl-title-color:' . $title_color . ';';
                if ($text_color)  echo '--tbl-text-color:'  . $text_color  . ';';
             ?>">

            <div class="tbl-carousel-track-wrap">
                <div class="tbl-carousel-track">
                    <?php while ($query->have_posts()) : $query->the_post();
                        $post_id   = get_the_ID();
                        $permalink = get_permalink();
                        $thumb_url = get_the_post_thumbnail_url($post_id, 'full');
                        $card_style = 'background:' . $card_bg . ';border-radius:' . $card_radius . 'px;padding:' . $card_padding . 'px;position:relative;';
                        if ($clickable_item) $card_style .= 'cursor:pointer;';
                    ?>
                    <div class="tbl-carousel-slide<?php echo $clickable_item ? ' tbl-slide-clickable' : ''; ?>"
                         style="<?php echo $card_style; ?>"
                         <?php if ($clickable_item) echo 'data-permalink="' . esc_url($permalink) . '"'; ?>>

                        <?php if ($clickable_item) : ?>
                        <a class="tbl-slide-full-link" href="<?php echo esc_url($permalink); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>"></a>
                        <?php endif; ?>

                        <?php if ($show_image && $thumb_url) : ?>
                        <div class="tbl-slide-image" style="<?php echo $img_wrap_style; ?>">
                            <img src="<?php echo esc_url($thumb_url); ?>"
                                 alt="<?php echo esc_attr(get_the_title()); ?>"
                                 style="width:100%;height:100%;object-fit:<?php echo $img_fit; ?>;display:block;" />
                        </div>
                        <?php endif; ?>

                        <div class="tbl-slide-body">
                            <?php if ($show_title) : ?>
                            <<?php echo $title_tag; ?> class="tbl-slide-title">
                                <?php the_title(); ?>
                            </<?php echo $title_tag; ?>>
                            <?php endif; ?>

                            <?php if ($show_excerpt) : ?>
                            <p class="tbl-slide-excerpt">
                                <?php echo wp_trim_words(get_the_excerpt(), 20); ?>
                            </p>
                            <?php endif; ?>

                            <?php
                            if (!empty($fields)) :
                                foreach ($fields as $field_key) :
                                    $field_key = sanitize_key($field_key);
                                    $meta_val  = get_post_meta($post_id, '_tulbrand_' . $field_key, true);
                                    if (!$meta_val) continue;
                                    if (preg_match('/\.(jpg|jpeg|png|gif|svg|webp)(\?.*)?$/i', $meta_val)) :
                            ?>
                                    <div class="tbl-slide-meta tbl-meta-image">
                                        <img src="<?php echo esc_url($meta_val); ?>"
                                             alt="<?php echo esc_attr($field_key); ?>"
                                             style="max-width:100%;border-radius:<?php echo max(0, $card_radius - 6); ?>px;" />
                                    </div>
                            <?php
                                    elseif (filter_var($meta_val, FILTER_VALIDATE_URL)) :
                            ?>
                                    <div class="tbl-slide-meta tbl-meta-link">
                                        <a href="<?php echo esc_url($meta_val); ?>" style="color:<?php echo $accent_color; ?>;" <?php echo $clickable_item ? 'style="position:relative;z-index:2;"' : ''; ?>>
                                            <?php echo esc_html($field_key); ?>
                                        </a>
                                    </div>
                            <?php
                                    else :
                            ?>
                                    <div class="tbl-slide-meta tbl-meta-text" style="color:<?php echo $text_color; ?>;font-size:<?php echo $text_size; ?>px;">
                                        <?php echo esc_html($meta_val); ?>
                                    </div>
                            <?php
                                    endif;
                                endforeach;
                            endif;
                            ?>

                            <?php if ($show_button) : ?>
                            <a href="<?php echo esc_url($permalink); ?>"
                               class="tbl-slide-button"
                               style="background:<?php echo $accent_color; ?>;border-radius:<?php echo min(8, $card_radius - 2); ?>px;position:relative;z-index:2;">
                                <?php echo $button_text; ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; wp_reset_postdata(); ?>
                </div>
            </div>

            <?php if (in_array($nav_style, array('arrows', 'both'))) : ?>
            <button class="tbl-carousel-arrow tbl-prev" aria-label="Anterior"
                    style="color:<?php echo $nav_color; ?>;border-color:<?php echo $nav_color; ?>;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <button class="tbl-carousel-arrow tbl-next" aria-label="Siguiente"
                    style="color:<?php echo $nav_color; ?>;border-color:<?php echo $nav_color; ?>;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
            <?php endif; ?>

            <?php if (in_array($nav_style, array('dots', 'both'))) : ?>
            <div class="tbl-carousel-dots" style="--tbl-nav-color:<?php echo $nav_color; ?>;"></div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    // =========================================================
    // ASSETS
    // =========================================================

    public function enqueue_admin_assets($hook) {
        if ($hook !== 'toplevel_page_tulbrandcms' && $hook !== 'settings_page_tulbrandcms') return;

        wp_enqueue_media();

        wp_enqueue_style(
            'tulbrand-cpt-manager',
            TULBRAND_PLUGIN_URL . 'assets/cpt-manager.css',
            array(),
            TULBRAND_VERSION
        );

        wp_enqueue_script(
            'tulbrand-cpt-manager',
            TULBRAND_PLUGIN_URL . 'assets/cpt-manager.js',
            array('jquery', 'wp-util'),
            TULBRAND_VERSION,
            true
        );

        wp_localize_script('tulbrand-cpt-manager', 'tulbrandCPT', array(
            'restUrl' => esc_url_raw(rest_url('tulbrand/v1/cpts')),
            'nonce'   => wp_create_nonce('wp_rest'),
            'cpts'    => $this->get_cpts(),
            'icons'   => $this->get_dashicon_list(),
        ));
    }

    public function enqueue_block_editor_assets() {
        $cpts = $this->get_cpts();

        wp_register_script(
            'tulbrand-cpt-carousel-editor',
            TULBRAND_PLUGIN_URL . 'assets/cpt-carousel-block.js',
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n'),
            TULBRAND_VERSION,
            true
        );

        // Pasar CPTs al bloque
        wp_localize_script('tulbrand-cpt-carousel-editor', 'tulbrandCPTData', array(
            'cpts'    => $cpts,
            'restUrl' => esc_url_raw(rest_url('tulbrand/v1')),
            'nonce'   => wp_create_nonce('wp_rest'),
        ));
    }

    // =========================================================
    // HELPERS
    // =========================================================

    public function get_cpts() {
        $cpts = get_option($this->option_key, array());
        if (!is_array($cpts)) return array();
        return $cpts;
    }

    private function get_cpt_by_slug($slug) {
        foreach ($this->get_cpts() as $cpt) {
            if ($cpt['slug'] === $slug) return $cpt;
        }
        return null;
    }

    private function sanitize_cpt_data($data) {
        $fields = array();
        if (!empty($data['fields']) && is_array($data['fields'])) {
            foreach ($data['fields'] as $field) {
                if (empty($field['key'])) continue;
                $f = array(
                    'key'         => sanitize_key($field['key']),
                    'label'       => sanitize_text_field($field['label'] ?? $field['key']),
                    'type'        => in_array($field['type'] ?? 'text', array('text', 'textarea', 'image', 'number', 'url', 'color', 'select')) ? $field['type'] : 'text',
                    'description' => sanitize_text_field($field['description'] ?? ''),
                );
                if ($f['type'] === 'select' && !empty($field['options'])) {
                    $f['options'] = sanitize_text_field($field['options']);
                }
                $fields[] = $f;
            }
        }

        return array(
            'slug'        => sanitize_key($data['slug'] ?? ''),
            'label'       => sanitize_text_field($data['label'] ?? ''),
            'icon'        => sanitize_text_field($data['icon'] ?? 'dashicons-admin-post'),
            'has_archive' => !empty($data['has_archive']),
            'show_in_rest'=> !isset($data['show_in_rest']) || !empty($data['show_in_rest']),
            'fields'      => $fields,
        );
    }

    private function get_dashicon_list() {
        return array(
            'dashicons-admin-post', 'dashicons-admin-media', 'dashicons-admin-page',
            'dashicons-admin-comments', 'dashicons-admin-appearance', 'dashicons-admin-plugins',
            'dashicons-admin-users', 'dashicons-admin-tools', 'dashicons-admin-settings',
            'dashicons-admin-network', 'dashicons-admin-home', 'dashicons-admin-generic',
            'dashicons-admin-collapse', 'dashicons-filter', 'dashicons-admin-customizer',
            'dashicons-albums', 'dashicons-store', 'dashicons-portfolio', 'dashicons-book',
            'dashicons-book-alt', 'dashicons-camera', 'dashicons-images-alt', 'dashicons-images-alt2',
            'dashicons-video-alt', 'dashicons-video-alt2', 'dashicons-video-alt3', 'dashicons-media-text',
            'dashicons-media-image', 'dashicons-media-document', 'dashicons-media-spreadsheet',
            'dashicons-media-code', 'dashicons-media-archive', 'dashicons-media-audio',
            'dashicons-media-video', 'dashicons-media-interactive', 'dashicons-slides',
            'dashicons-chart-pie', 'dashicons-chart-bar', 'dashicons-chart-line',
            'dashicons-chart-area', 'dashicons-groups', 'dashicons-businessman', 'dashicons-id',
            'dashicons-id-alt', 'dashicons-products', 'dashicons-awards', 'dashicons-forms',
            'dashicons-testimonial', 'dashicons-star-filled', 'dashicons-star-half',
            'dashicons-star-empty', 'dashicons-tag', 'dashicons-category', 'dashicons-archive',
            'dashicons-tagcloud', 'dashicons-text', 'dashicons-format-standard',
            'dashicons-format-image', 'dashicons-format-gallery', 'dashicons-format-video',
            'dashicons-format-audio', 'dashicons-format-quote', 'dashicons-format-chat',
            'dashicons-format-links', 'dashicons-editor-bold', 'dashicons-editor-italic',
            'dashicons-location', 'dashicons-location-alt', 'dashicons-calendar',
            'dashicons-calendar-alt', 'dashicons-clock', 'dashicons-email', 'dashicons-email-alt',
            'dashicons-phone', 'dashicons-megaphone', 'dashicons-hammer', 'dashicons-art',
            'dashicons-migrate', 'dashicons-performance', 'dashicons-universal-access',
            'dashicons-tickets-alt', 'dashicons-tickets', 'dashicons-heart', 'dashicons-lightbulb',
            'dashicons-microphone', 'dashicons-desktop', 'dashicons-tablet', 'dashicons-smartphone',
            'dashicons-excerpt-view', 'dashicons-grid-view', 'dashicons-list-view',
            'dashicons-layout', 'dashicons-table-col-before', 'dashicons-table-col-after',
            'dashicons-table-col-delete', 'dashicons-table-row-before', 'dashicons-table-row-after',
            'dashicons-table-row-delete', 'dashicons-building', 'dashicons-welcome-write-blog',
            'dashicons-welcome-add-page', 'dashicons-welcome-view-site', 'dashicons-welcome-widgets-menus',
            'dashicons-welcome-comments', 'dashicons-welcome-learn-more',
        );
    }
}

// Auto-init
TulBrand_CPT_Manager::get_instance();
