<?php
/**
 * Plugin Name: TulBrand CMS
 * Plugin URI: https://tulbrand.com
 * Description: Personaliza completamente el administrador de WordPress eliminando todas las referencias a WordPress y cambiando la apariencia del panel de administración.
 * Version: 1.0.0
 * Author: TulBrand
 * Author URI: https://tulbrand.com
 * License: GPL v2 or later
 * Text Domain: tulbrandcms
 */

// Evitar acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes del plugin
define('TULBRAND_VERSION', '1.0.0');
define('TULBRAND_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TULBRAND_PLUGIN_URL', plugin_dir_url(__FILE__));

// Cargar archivo de rutas personalizadas (desactivado)
// require_once TULBRAND_PLUGIN_DIR . 'includes/rutas.php';

// Cargar sistema de formularios
require_once TULBRAND_PLUGIN_DIR . 'includes/formularios.php';

// Cargar sistema de CPT Manager
require_once TULBRAND_PLUGIN_DIR . 'includes/cpt-manager.php';

// Addon: Fancy Animations (solo si está activo)
if (get_option('tulbrand_addon_fancy_animations') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/fancy-animations.php';
}

// Addon: Block Carousel (solo si está activo)
if (get_option('tulbrand_addon_block_carousel') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/block-carousel.php';
}

// Addon: Google Reviews (solo si está activo)
if (get_option('tulbrand_addon_google_reviews') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/google-reviews.php';
}

// Addon: Dynamic Content (solo si está activo)
if (get_option('tulbrand_addon_dynamic_content') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/dynamic-content.php';
}

// Addon: TB Audio Player (solo si está activo)
if (get_option('tulbrand_addon_tb_audio') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/tb-audio.php';
}

// Addon: Dynamic Animations (solo si está activo)
if (get_option('tulbrand_addon_dynamic_animations') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/dynamic-animations.php';
}

// Addon: Icons TB (solo si está activo)
if (get_option('tulbrand_addon_icons_tb') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/icons-tb.php';
}

// Addon: Responsive Visibility TB (solo si está activo)
if (get_option('tulbrand_addon_responsive_visibility') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/responsive-visibility.php';
}

// Addon: PostList TB (solo si está activo)
if (get_option('tulbrand_addon_postlist_tb') === '1') {
    require_once TULBRAND_PLUGIN_DIR . 'includes/postlist-tb.php';
}

class TulBrandCMS {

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
        // Cambiar el logo de login
        add_action('login_head', array($this, 'custom_login_logo'));
        add_filter('login_headerurl', array($this, 'custom_login_logo_url'));
        add_filter('login_headertext', array($this, 'custom_login_logo_title'));

        // Personalizar el admin
        add_action('admin_head', array($this, 'custom_admin_logo'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_styles'));
        add_action('login_enqueue_scripts', array($this, 'enqueue_login_styles'));

        // Eliminar referencias a WordPress
        add_filter('admin_footer_text', array($this, 'remove_footer_admin'));
        add_filter('update_footer', array($this, 'remove_footer_version'), 11);

        // Cambiar el título del admin bar
        add_action('admin_bar_menu', array($this, 'remove_wp_logo'), 999);

        // Cambiar textos del dashboard
        add_filter('gettext', array($this, 'change_wordpress_texts'), 20, 3);
        add_filter('ngettext', array($this, 'change_wordpress_texts_plural'), 20, 5);

        // Remover widgets del dashboard
        add_action('wp_dashboard_setup', array($this, 'remove_dashboard_widgets'), 999);

        // Cambiar el icono del sitio en el admin bar
        add_action('admin_head', array($this, 'custom_admin_bar_icon'));
        add_action('wp_head', array($this, 'custom_admin_bar_icon'));

        // Menú de configuración
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));

        // Modo construcción
        add_action('template_redirect', array($this, 'under_construction_mode'));

        // Soporte para subir SVG
        if (get_option('tulbrand_svg_support_active') === '1') {
            add_filter('upload_mimes', array($this, 'allow_svg_upload'));
            add_filter('wp_check_filetype_and_ext', array($this, 'fix_svg_filetype_check'), 10, 4);
        }

        // Redirigir dashboard a páginas
        add_action('load-index.php', array($this, 'redirect_dashboard_to_pages'));

        // Ocultar menús laterales configurados
        add_action('admin_menu', array($this, 'hide_sidebar_menus'), 999);

        // Cargar estilos en el frontend (admin bar)
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_styles'));

        // Soporte para editor de bloques y site editor
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_styles'));

        // Cambiar nombre del tema activo
        add_filter('theme_mod_name', array($this, 'change_theme_name'));
        add_filter('wp_get_theme', array($this, 'change_theme_object_name'));

        // Addon: Visibility Condition
        if (get_option('tulbrand_addon_visibility_condition') === '1') {
            add_filter('render_block', array($this, 'render_visibility_block'), 10, 2);
            add_action('wp_enqueue_scripts', array($this, 'enqueue_visibility_frontend_scripts'));
        }
    }

    // Logo personalizado en la página de login
    public function custom_login_logo() {
        $logo_url = get_option('tulbrand_login_logo', TULBRAND_PLUGIN_URL . 'assets/logo.svg');
        ?>
        <style type="text/css">
            #login h1 a, .login h1 a {
                background-image: url(<?php echo esc_url($logo_url); ?>);
                height: 80px;
                width: 320px;
                background-size: contain;
                background-repeat: no-repeat;
                padding-bottom: 30px;
            }
        </style>
        <?php
    }

    // Cambiar URL del logo de login
    public function custom_login_logo_url() {
        return home_url();
    }

    // Cambiar título del logo de login
    public function custom_login_logo_title() {
        return get_bloginfo('name');
    }

    // Logo personalizado en el admin
    public function custom_admin_logo() {
        $logo_url = TULBRAND_PLUGIN_URL . 'assets/isologo.svg';
        ?>
        <style type="text/css">
            #wpadminbar #wp-admin-bar-wp-logo > .ab-item .ab-icon:before {
                content: url(<?php echo esc_url($logo_url); ?>) !important;
                top: 2px;
                width: 20px;
                height: 20px;
            }
        </style>
        <?php
    }

    // Cargar estilos personalizados del admin
    public function enqueue_admin_styles() {
        wp_enqueue_style('tulbrand-admin', TULBRAND_PLUGIN_URL . 'assets/admin-style.css', array(), filemtime(TULBRAND_PLUGIN_DIR . 'assets/admin-style.css'));

        // Encolar los scripts y estilos de medios de WP para el uploader de imágenes
        if (isset($_GET['page']) && $_GET['page'] === 'tulbrandcms') {
            wp_enqueue_media();
            wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1');
        }

        // Encolar wp_media en las páginas de edición de CPTs registrados por TulBrand
        $tulbrand_cpts = get_option('tulbrand_cpt_list', array());
        if (is_array($tulbrand_cpts)) {
            foreach ($tulbrand_cpts as $_cpt) {
                if (!empty($_cpt['slug']) && isset($_GET['post_type']) && $_GET['post_type'] === $_cpt['slug']) {
                    wp_enqueue_media();
                    break;
                }
                if (!empty($_cpt['slug']) && isset($_GET['post']) && get_post_type(intval($_GET['post'])) === $_cpt['slug']) {
                    wp_enqueue_media();
                    break;
                }
            }
        }

        // Colores personalizados (por defecto negro y blanco)
        $primary_color = get_option('tulbrand_primary_color', '#000000');
        $secondary_color = get_option('tulbrand_secondary_color', '#ffffff');

        $custom_css = "
            :root {
                --tulbrand-primary: {$primary_color};
                --tulbrand-secondary: {$secondary_color};
            }
            #wpadminbar {
                background: var(--tulbrand-primary);
            }
            #wpadminbar .ab-item,
            #wpadminbar a.ab-item,
            #wpadminbar > #wp-toolbar span.ab-label,
            #wpadminbar > #wp-toolbar span.noticon {
                color: #fff;
            }
            .wp-core-ui .button-primary {
                background: var(--tulbrand-primary);
                border-color: var(--tulbrand-secondary);
            }
            .wp-core-ui .button-primary:hover {
                background: var(--tulbrand-secondary);
            }
        ";
        wp_add_inline_style('tulbrand-admin', $custom_css);
    }

    // Cargar estilos personalizados del login
    public function enqueue_login_styles() {
        wp_enqueue_style('tulbrand-login', TULBRAND_PLUGIN_URL . 'assets/login-style.css', array(), TULBRAND_VERSION);

        $primary_color = get_option('tulbrand_primary_color', '#000000');
        $custom_css = "
            body.login {
                background: #000000 !important;
            }
            .wp-core-ui .button-primary {
                background: {$primary_color};
                border-color: {$primary_color};
            }
        ";
        wp_add_inline_style('tulbrand-login', $custom_css);
    }

    // Cargar estilos en el frontend (para admin bar)
    public function enqueue_frontend_styles() {
        // Solo cargar si el usuario está logueado y el admin bar está visible
        if (!is_admin() && is_admin_bar_showing()) {

            // Aplicar estilos SOLO al admin bar (sin afectar la web pública)
            $custom_css = "
                /* Variables CSS solo para admin bar */
                #wpadminbar {
                    --tulbrand-black: #000000;
                    --tulbrand-white: #ffffff;
                    --tulbrand-gray-400: #a3a3a3;
                    --tulbrand-gray-800: #262626;
                    --tulbrand-gray-900: #171717;
                }

                /* Admin Bar en el frontend - SOLO afecta al admin bar */
                #wpadminbar {
                    background: var(--tulbrand-black) !important;
                    border-bottom: 1px solid var(--tulbrand-gray-800) !important;
                }

                /* Agregar 'TulBrand CMS' en la barra superior del frontend */
                #wpadminbar:before {
                    content: 'TulBrand CMS';
                    position: absolute;
                    left: 50%;
                    transform: translateX(-50%);
                    color: var(--tulbrand-white);
                    font-size: 13px;
                    font-weight: 600;
                    letter-spacing: 1px;
                    line-height: 32px;
                    z-index: 1;
                    pointer-events: none;
                }

                #wpadminbar * {
                    border: none !important;
                    box-shadow: none !important;
                }

                #wpadminbar .ab-item,
                #wpadminbar a.ab-item,
                #wpadminbar > #wp-toolbar span.ab-label,
                #wpadminbar > #wp-toolbar span.noticon {
                    color: var(--tulbrand-white) !important;
                    font-size: 13px;
                }

                #wpadminbar .ab-icon,
                #wpadminbar .ab-item:before {
                    color: var(--tulbrand-white) !important;
                }

                #wpadminbar .menupop .ab-sub-wrapper {
                    background: var(--tulbrand-black) !important;
                    border: 1px solid var(--tulbrand-gray-800) !important;
                }

                #wpadminbar .ab-submenu .ab-item {
                    color: var(--tulbrand-gray-400) !important;
                    padding: 8px 12px;
                }

                #wpadminbar .ab-submenu .ab-item:hover {
                    background: var(--tulbrand-gray-900) !important;
                    color: var(--tulbrand-white) !important;
                }

                #wpadminbar .ab-top-menu > li:hover > .ab-item,
                #wpadminbar .ab-top-menu > li.hover > .ab-item,
                #wpadminbar:not(.mobile) .ab-top-menu > li > .ab-item:focus {
                    background: var(--tulbrand-gray-900) !important;
                    color: var(--tulbrand-white) !important;
                }

                /* Ocultar logo de WordPress en admin bar */
                #wpadminbar #wp-admin-bar-wp-logo {
                    display: none !important;
                }

                /* Dashicons en admin bar */
                #wpadminbar .ab-icon:before {
                    display: inline-block !important;
                }

                /* Responsive */
                @media screen and (max-width: 782px) {
                    #wpadminbar:before {
                        font-size: 12px;
                    }
                }

                @media screen and (max-width: 600px) {
                    #wpadminbar:before {
                        font-size: 11px;
                    }
                }
            ";

            // Usar un ID único para los estilos del frontend
            wp_register_style('tulbrand-frontend-adminbar', false);
            wp_enqueue_style('tulbrand-frontend-adminbar');
            wp_add_inline_style('tulbrand-frontend-adminbar', $custom_css);
        }
    }

    // Cargar estilos en el editor de bloques y site editor
    public function enqueue_block_editor_styles() {
        // Cargar estilos del admin
        wp_enqueue_style('tulbrand-admin', TULBRAND_PLUGIN_URL . 'assets/admin-style.css', array(), filemtime(TULBRAND_PLUGIN_DIR . 'assets/admin-style.css'));

        // Addon: Visibility Condition Editor Script
        if (get_option('tulbrand_addon_visibility_condition') === '1') {
            wp_enqueue_script(
                'tulbrand-visibility-addon-editor',
                TULBRAND_PLUGIN_URL . 'assets/visibility-addon-editor.js',
                array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-hooks', 'lodash'),
                TULBRAND_VERSION,
                true
            );
        }

        // Colores personalizados
        $primary_color = get_option('tulbrand_primary_color', '#000000');
        $secondary_color = get_option('tulbrand_secondary_color', '#ffffff');

        $custom_css = "
            :root {
                --tulbrand-primary: {$primary_color};
                --tulbrand-secondary: {$secondary_color};
            }

            /* Estilos específicos para el editor de bloques */
            .edit-site-header,
            .edit-post-header {
                background: var(--tulbrand-primary) !important;
            }

            .edit-site-header *,
            .edit-post-header * {
                color: var(--tulbrand-secondary) !important;
            }

            /* Botones del editor */
            .editor-post-publish-button,
            .components-button.is-primary {
                background: var(--tulbrand-primary) !important;
                border-color: var(--tulbrand-primary) !important;
                color: var(--tulbrand-secondary) !important;
            }

            .editor-post-publish-button:hover,
            .components-button.is-primary:hover {
                background: var(--tulbrand-secondary) !important;
                border-color: var(--tulbrand-primary) !important;
                color: var(--tulbrand-primary) !important;
            }

            /* Panel lateral del editor */
            .interface-interface-skeleton__sidebar {
                border-left: 1px solid #e0e0e0;
            }

            /* Toolbar del editor */
            .edit-post-header-toolbar,
            .edit-site-header-toolbar {
                gap: 8px;
            }
        ";

        $block_editor_logo = TULBRAND_PLUGIN_URL . 'assets/isologo.svg';
        $custom_css .= "
            /* Reemplazo de icono superior izquierdo de Gutenberg/Editor del sitio */
            body.wp-admin #wpwrap .edit-site-site-icon__icon,
            body.wp-admin #wpwrap .edit-site-site-icon svg,
            body.wp-admin #wpwrap .edit-post-header__dropdown .components-button svg {
                opacity: 0 !important;
            }
            body.wp-admin #wpwrap .edit-site-site-icon {
                background-image: url('" . esc_url($block_editor_logo) . "') !important;
                background-size: 37px !important;
                background-repeat: no-repeat !important;
                background-position: center !important;
                min-width: 24px;
                min-height: 24px;
            }
            body.wp-admin #wpwrap .edit-post-header__dropdown .components-button {
                background-image: url('" . esc_url($block_editor_logo) . "') !important;
                background-size: 29px !important;
                background-repeat: no-repeat !important;
                background-position: center !important;
                min-width: 24px;
                min-height: 24px;
            }
        ";

        wp_add_inline_style('tulbrand-admin', $custom_css);
    }

    // Eliminar texto del footer
    public function remove_footer_admin() {
        $footer_text = get_option('tulbrand_footer_text', 'Desarrollado por <strong>TulBrand</strong>');
        return $footer_text;
    }

    // Eliminar versión del footer
    public function remove_footer_version() {
        return '';
    }

    // Eliminar logo de WordPress del admin bar
    public function remove_wp_logo($wp_admin_bar) {
        $wp_admin_bar->remove_node('wp-logo');

        // Obtener la configuración de redirección
        $redirect_to = get_option('tulbrand_dashboard_redirect', 'pages');
        $redirect_urls = array(
            'pages' => 'edit.php?post_type=page',
            'posts' => 'edit.php',
            'media' => 'upload.php',
            'users' => 'users.php',
            'plugins' => 'plugins.php',
            'settings' => 'options-general.php',
        );

        $logo_url = isset($redirect_urls[$redirect_to]) ? admin_url($redirect_urls[$redirect_to]) : admin_url();

        // Agregar logo personalizado
        $args = array(
            'id'    => 'tulbrand-logo',
            'title' => '<span class="ab-icon"></span><span class="screen-reader-text">' . get_bloginfo('name') . '</span>',
            'href'  => $logo_url,
            'meta'  => array(
                'class' => 'tulbrand-logo-icon',
            ),
        );
        $wp_admin_bar->add_node($args);
    }

    // Cambiar textos que mencionen WordPress
    public function change_wordpress_texts($translated_text, $text, $domain) {
        $replacements = array(
            'WordPress'                => 'TulBrand CMS',
            'wordpress'                => 'TulBrand CMS',
            'WordPress.org'            => 'TulBrand',
            'WordPress.com'            => 'TulBrand',
            'Thank you for creating with WordPress.' => 'Gracias por usar TulBrand CMS.',
            'Powered by WordPress'     => 'Powered by TulBrand CMS',
        );

        $translated_text = str_replace(array_keys($replacements), array_values($replacements), $translated_text);

        return $translated_text;
    }

    // Cambiar textos plurales que mencionen WordPress
    public function change_wordpress_texts_plural($translation, $single, $plural, $number, $domain) {
        $translation = str_replace('WordPress', 'TulBrand CMS', $translation);
        return $translation;
    }

    // Remover widgets del dashboard
    public function remove_dashboard_widgets() {
        // Remover widgets de WordPress
        remove_meta_box('dashboard_primary', 'dashboard', 'side');           // WordPress Events and News
        remove_meta_box('dashboard_quick_press', 'dashboard', 'side');       // Quick Draft
        remove_meta_box('health_check_status', 'dashboard', 'normal');       // Site Health Status
        remove_meta_box('dashboard_site_health', 'dashboard', 'normal');     // Site Health
        remove_meta_box('dashboard_right_now', 'dashboard', 'normal');       // At a Glance
        remove_meta_box('dashboard_activity', 'dashboard', 'normal');        // Activity
        remove_meta_box('dashboard_incoming_links', 'dashboard', 'normal');  // Incoming Links
        remove_meta_box('dashboard_plugins', 'dashboard', 'normal');         // Plugins
        remove_meta_box('dashboard_recent_drafts', 'dashboard', 'side');     // Recent Drafts
        remove_meta_box('dashboard_recent_comments', 'dashboard', 'normal'); // Recent Comments

        // Agregar widget personalizado
        wp_add_dashboard_widget(
            'tulbrand_welcome_widget',
            'Bienvenido a TulBrand CMS',
            array($this, 'custom_dashboard_widget')
        );
    }

    // Widget personalizado del dashboard
    public function custom_dashboard_widget() {
        ?>
        <div class="tulbrand-welcome">
            <h2>¡Bienvenido a tu panel de administración!</h2>
            <p>Gestiona tu sitio web de manera fácil y profesional.</p>
            <p><strong>Versión del sistema:</strong> <?php echo TULBRAND_VERSION; ?></p>
        </div>
        <?php
    }

    // Icono personalizado en el admin bar
    public function custom_admin_bar_icon() {
        ?>
        <style>
            #wpadminbar #wp-admin-bar-tulbrand-logo > .ab-item .ab-icon:before {
                content: "\f102";
                top: 2px;
            }
        </style>
        <?php
    }

    // Redirigir dashboard a páginas
    public function redirect_dashboard_to_pages() {
        $redirect_to = get_option('tulbrand_dashboard_redirect', 'pages');

        // Mapeo de opciones a URLs
        $redirect_urls = array(
            'pages' => 'edit.php?post_type=page',
            'posts' => 'edit.php',
            'media' => 'upload.php',
            'users' => 'users.php',
            'plugins' => 'plugins.php',
            'settings' => 'options-general.php',
        );

        // Verificar permisos según la opción seleccionada
        $can_redirect = false;
        switch ($redirect_to) {
            case 'pages':
                $can_redirect = current_user_can('edit_pages');
                break;
            case 'posts':
                $can_redirect = current_user_can('edit_posts');
                break;
            case 'media':
                $can_redirect = current_user_can('upload_files');
                break;
            case 'users':
                $can_redirect = current_user_can('list_users');
                break;
            case 'plugins':
                $can_redirect = current_user_can('activate_plugins');
                break;
            case 'settings':
                $can_redirect = current_user_can('manage_options');
                break;
        }

        // Realizar la redirección si tiene permisos
        if ($can_redirect && isset($redirect_urls[$redirect_to])) {
            wp_redirect(admin_url($redirect_urls[$redirect_to]));
            exit;
        }
    }

    // Cambiar nombre del tema (método simple)
    public function change_theme_name() {
        return 'Tema: TulBrand';
    }

    // Cambiar nombre del tema en el objeto WP_Theme
    public function change_theme_object_name($theme) {
        if (is_object($theme)) {
            // Usar reflexión para cambiar el nombre del tema
            $theme->name = 'Tema: TulBrand';

            // También cambiar en los headers si existe
            if (isset($theme->headers) && is_array($theme->headers)) {
                $theme->headers['Name'] = 'Tema: TulBrand';
            }
        }
        return $theme;
    }

    // Agregar página de configuración
    public function add_settings_page() {
        $hide_main_menu = get_option('tulbrand_hide_main_menu', '0');

        if ($hide_main_menu === '1') {
            // Oculto de la sidebar principal, visible bajo "Ajustes"
            add_options_page(
                'TulBrand CMS Settings',
                'TulBrand CMS',
                'manage_options',
                'tulbrandcms',
                array($this, 'settings_page')
            );
        } else {
            // Visible como elemento de menú principal
            add_menu_page(
                'TulBrand CMS Settings',
                'TulBrand CMS',
                'manage_options',
                'tulbrandcms',
                array($this, 'settings_page'),
                'dashicons-admin-generic',
                99
            );
        }
    }

    // Ocultar los menús seleccionados en la configuración
    public function hide_sidebar_menus() {
        $hidden_menus = get_option('tulbrand_hidden_menus', array());
        
        if (!is_array($hidden_menus)) {
            $hidden_menus = array();
        }

        foreach ($hidden_menus as $menu_slug) {
            remove_menu_page($menu_slug);
        }
    }

    // Registrar configuraciones
    public function register_settings() {
        register_setting('tulbrandcms_settings', 'tulbrand_primary_color');
        register_setting('tulbrandcms_settings', 'tulbrand_secondary_color');
        register_setting('tulbrandcms_settings', 'tulbrand_login_logo');
        register_setting('tulbrandcms_settings', 'tulbrand_footer_text');
        register_setting('tulbrandcms_settings', 'tulbrand_dashboard_redirect');
        register_setting('tulbrandcms_settings', 'tulbrand_under_construction_active');
        register_setting('tulbrandcms_settings', 'tulbrand_under_construction_page_id');
        register_setting('tulbrandcms_settings', 'tulbrand_svg_support_active');
        register_setting('tulbrandcms_settings', 'tulbrand_hide_main_menu');
        register_setting('tulbrandcms_settings', 'tulbrand_hidden_menus');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_visibility_condition');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_form_styles');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_fancy_animations');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_block_carousel');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_google_reviews');
        register_setting('tulbrandcms_settings', 'tulbrand_google_places_api_key');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_dynamic_content');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_tb_audio');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_dynamic_animations');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_icons_tb');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_responsive_visibility');
        register_setting('tulbrandcms_settings', 'tulbrand_addon_postlist_tb');
    }

    // Modo construcción redirección
    public function under_construction_mode() {
        if (get_option('tulbrand_under_construction_active') === '1') {
            $page_id = get_option('tulbrand_under_construction_page_id');
            if (!current_user_can('manage_options') && !is_user_logged_in()) {
                if ($page_id && !is_page($page_id)) {
                    wp_redirect(get_permalink($page_id));
                    exit;
                }
            }
        }
    }

    // Permitir subida de archivos SVG
    public function allow_svg_upload($mimes) {
        $mimes['svg'] = 'image/svg+xml';
        $mimes['svgz'] = 'image/svg+xml';
        return $mimes;
    }

    // Corregir la verificación de tipo de archivo para SVG en versiones recientes de WP
    public function fix_svg_filetype_check($data, $file, $filename, $mimes) {
        $filetype = wp_check_filetype($filename, $mimes);
        
        // Si el archivo es un SVG o SVGZ, establecer explícitamente el tipo y la extensión válidos.
        if (in_array($filetype['ext'], array('svg', 'svgz'))) {
            $data['ext'] = $filetype['ext'];
            $data['type'] = $filetype['type'];
        }

        return $data;
    }

    // Página de configuración
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1>Configuración de TulBrand CMS</h1>

            <h2 class="nav-tab-wrapper">
                <a href="#tab-general" class="nav-tab nav-tab-active" onclick="tulbrandSwitchTab(event, 'tab-general')">Generales</a>
                <a href="#tab-sidebar" class="nav-tab" onclick="tulbrandSwitchTab(event, 'tab-sidebar')">Sidebar</a>
                <a href="#tab-addons" class="nav-tab" onclick="tulbrandSwitchTab(event, 'tab-addons')">Addons</a>
                <?php if (get_option('tulbrand_addon_google_reviews') === '1') : ?>
                <a href="#tab-google-reviews" class="nav-tab" onclick="tulbrandSwitchTab(event, 'tab-google-reviews')">⭐ Google Reviews</a>
                <?php endif; ?>
                <a href="#tab-cpt" class="nav-tab" onclick="tulbrandSwitchTab(event, 'tab-cpt')">⬛ CPT</a>
            </h2>

            <form method="post" action="options.php">
                <?php settings_fields('tulbrandcms_settings'); ?>
                <?php do_settings_sections('tulbrandcms_settings'); ?>

                <div id="tab-general" class="tulbrand-tab-content">
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row">Color Primario</th>
                        <td>
                            <input type="color" name="tulbrand_primary_color" value="<?php echo esc_attr(get_option('tulbrand_primary_color', '#000000')); ?>" />
                            <p class="description">Color principal del admin (por defecto: negro)</p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Color Secundario</th>
                        <td>
                            <input type="color" name="tulbrand_secondary_color" value="<?php echo esc_attr(get_option('tulbrand_secondary_color', '#ffffff')); ?>" />
                            <p class="description">Color secundario del admin (por defecto: blanco)</p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Logo de Login (URL)</th>
                        <td>
                            <input type="text" name="tulbrand_login_logo" id="tulbrand_login_logo" value="<?php echo esc_attr(get_option('tulbrand_login_logo', TULBRAND_PLUGIN_URL . 'assets/logo.svg')); ?>" class="regular-text" />
                            <button type="button" class="button tulbrand-upload-button" data-target="#tulbrand_login_logo">Subir o elegir imagen</button>
                            <p class="description">Imagen principal mostrada en la página de iniciar sesión.<br><strong>Recomendado:</strong> Archivo SVG o PNG de 320x80 píxeles.</p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Texto del Footer</th>
                        <td>
                            <input type="text" name="tulbrand_footer_text" value="<?php echo esc_attr(get_option('tulbrand_footer_text', 'Desarrollado por <strong>TulBrand</strong>')); ?>" class="regular-text" />
                            <p class="description">Texto que aparecerá en el footer del panel de administración</p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Redirección del Dashboard</th>
                        <td>
                            <select name="tulbrand_dashboard_redirect">
                                <option value="pages" <?php selected(get_option('tulbrand_dashboard_redirect', 'pages'), 'pages'); ?>>Páginas</option>
                                <option value="posts" <?php selected(get_option('tulbrand_dashboard_redirect'), 'posts'); ?>>Entradas</option>
                                <option value="media" <?php selected(get_option('tulbrand_dashboard_redirect'), 'media'); ?>>Medios</option>
                                <option value="users" <?php selected(get_option('tulbrand_dashboard_redirect'), 'users'); ?>>Usuarios</option>
                                <option value="plugins" <?php selected(get_option('tulbrand_dashboard_redirect'), 'plugins'); ?>>Plugins</option>
                                <option value="settings" <?php selected(get_option('tulbrand_dashboard_redirect'), 'settings'); ?>>Ajustes</option>
                            </select>
                            <p class="description">Selecciona a qué página redirigir cuando accedas a wp-admin (en lugar del dashboard)</p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Modo Construcción</th>
                        <td>
                            <label>
                                <input type="checkbox" name="tulbrand_under_construction_active" value="1" <?php checked(get_option('tulbrand_under_construction_active'), 1); ?> />
                                Activar modo construcción
                            </label>
                            <p class="description">Si está activado, los usuarios no identificados serán redirigidos a la página seleccionada a continuación.</p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Página de Construcción</th>
                        <td>
                            <?php 
                            wp_dropdown_pages(array(
                                'name' => 'tulbrand_under_construction_page_id',
                                'selected' => get_option('tulbrand_under_construction_page_id'),
                                'show_option_none' => '— Seleccionar página —'
                            )); 
                            ?>
                            <p class="description">Selecciona la página que se mostrará cuando el modo construcción esté activo.</p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Compatibilidad SVG</th>
                        <td>
                            <label>
                                <input type="checkbox" name="tulbrand_svg_support_active" value="1" <?php checked(get_option('tulbrand_svg_support_active'), 1); ?> />
                                Permitir la subida de archivos SVG
                            </label>
                            <p class="description">Si activas esta opción, podrás subir archivos en formato SVG (.svg) a tu biblioteca de medios.</p>
                        </td>
                    </tr>
                </table>
                </div> <!-- /#tab-general -->

                <div id="tab-sidebar" class="tulbrand-tab-content" style="display:none;">
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row">Ocultar menú "TulBrand CMS"</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="tulbrand_hide_main_menu" value="1" <?php checked(get_option('tulbrand_hide_main_menu', '0'), '1'); ?> />
                                    Mover de la barra lateral principal a <strong>Ajustes > TulBrand CMS Settings</strong>
                                </label>
                                <p class="description">Esto despejará tu menú principal. Seguirás teniendo acceso desde el panel general de Ajustes.</p>
                            </td>
                        </tr>

                        <tr valign="top">
                            <th scope="row">Deshabilitar Menús del Sidebar</th>
                            <td>
                                <p class="description">Selecciona qué menús predeterminados deseas ocultar (aplicará para todos los usuarios):</p>
                                <fieldset style="margin-top: 10px; padding: 15px; border: 1px solid #ccc; background: #fafafa; display: inline-block;">
                                    <?php
                                    $hidden_menus = get_option('tulbrand_hidden_menus', array());
                                    if (!is_array($hidden_menus)) $hidden_menus = array();
                                    
                                    $available_menus = array(
                                        'index.php' => 'Escritorio',
                                        'edit.php' => 'Entradas',
                                        'upload.php' => 'Medios',
                                        'edit.php?post_type=page' => 'Páginas',
                                        'edit-comments.php' => 'Comentarios',
                                        'themes.php' => 'Apariencia',
                                        'plugins.php' => 'Plugins',
                                        'users.php' => 'Usuarios',
                                        'tools.php' => 'Herramientas'
                                    );

                                    foreach ($available_menus as $slug => $label) {
                                        $checked = in_array($slug, $hidden_menus) ? 'checked' : '';
                                        echo '<label style="display:flex; align-items:center; margin-bottom:8px;">';
                                        echo '<input type="checkbox" name="tulbrand_hidden_menus[]" value="' . esc_attr($slug) . '" ' . $checked . ' /> ';
                                        echo '<span style="margin-left: 5px;">' . esc_html($label) . '</span>';
                                        echo '</label>';
                                    }
                                    ?>
                                </fieldset>
                            </td>
                        </tr>
                    </table>
                </div> <!-- /#tab-sidebar -->

                <div id="tab-addons" class="tulbrand-tab-content" style="display:none;">
                    <div class="tbl-addons-grid">

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_visibility_condition') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-eye"></i></div>
                            <h3 class="tbl-addon-title">Visibility Condition</h3>
                            <p class="tbl-addon-desc">Añade controles especiales a los bloques: comportarse como Popups, esconder elementos y alternar visibilidad entre bloques.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_visibility_condition" value="1" <?php checked(get_option('tulbrand_addon_visibility_condition'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_form_styles') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-file-lines"></i></div>
                            <h3 class="tbl-addon-title">Form Styles</h3>
                            <p class="tbl-addon-desc">Habilita paneles de estilo en la sidebar del editor: tipografía, colores, bordes y tamaños del formulario TulBrand.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_form_styles" value="1" <?php checked(get_option('tulbrand_addon_form_styles'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_fancy_animations') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                            <h3 class="tbl-addon-title">Fancy Animations</h3>
                            <p class="tbl-addon-desc">Panel de animaciones avanzadas para cada bloque: 15 tipos (pulse, rotate, 3D, bounce, glow…) con 4 activadores y configuración de duración, delay e intensidad.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_fancy_animations" value="1" <?php checked(get_option('tulbrand_addon_fancy_animations'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_block_carousel') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-film"></i></div>
                            <h3 class="tbl-addon-title">Block Carousel</h3>
                            <p class="tbl-addon-desc">Convierte bloques Group en carruseles infinitos. Elige animación (Slide, Fade, 3D, Zoom), autoplay, loop, flechas personalizadas y dots.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_block_carousel" value="1" <?php checked(get_option('tulbrand_addon_block_carousel'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_google_reviews') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-star"></i></div>
                            <h3 class="tbl-addon-title">Google Reviews</h3>
                            <p class="tbl-addon-desc">Muestra reseñas de Google Maps en un carrusel estilo tarjeta nativa. Requiere la API de Google Places.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_google_reviews" value="1" <?php checked(get_option('tulbrand_addon_google_reviews'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_dynamic_content') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-bolt"></i></div>
                            <h3 class="tbl-addon-title">Dynamic Content</h3>
                            <p class="tbl-addon-desc">Sustituye texto y enlaces de bloques por datos dinámicos: Categorías, Meta, CPTs, Título del Post, Fecha y más.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_dynamic_content" value="1" <?php checked(get_option('tulbrand_addon_dynamic_content'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_tb_audio') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-music"></i></div>
                            <h3 class="tbl-addon-title">TB Audio Player</h3>
                            <p class="tbl-addon-desc">Bloque de audio con 3 presets: círculo (solo play), player con barra de progreso y playlist. Soporte de URL o archivo, autoplay, loop y personalización de colores.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_tb_audio" value="1" <?php checked(get_option('tulbrand_addon_tb_audio'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_dynamic_animations') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-rotate"></i></div>
                            <h3 class="tbl-addon-title">Dynamic Animations</h3>
                            <p class="tbl-addon-desc">Bloque animado con 3 presets: Ticker (texto corriente estilo noticias), Circular (ítems en órbita) y Tarjetas (cards cíclicas). Fuente: texto personalizado o cualquier Post / CPT con control de campo y cantidad.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_dynamic_animations" value="1" <?php checked(get_option('tulbrand_addon_dynamic_animations'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_icons_tb') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-icons"></i></div>
                            <h3 class="tbl-addon-title">Icons TB</h3>
                            <p class="tbl-addon-desc">Bloque de iconos: Font Awesome completo o SVG propio. Control nativo de color (texto/fondo), tamaño, alineación y enlace con target.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_icons_tb" value="1" <?php checked(get_option('tulbrand_addon_icons_tb'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_responsive_visibility') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-mobile-screen"></i></div>
                            <h3 class="tbl-addon-title">Responsive Visibility TB</h3>
                            <p class="tbl-addon-desc">Añade controles de visibilidad responsive a todos los bloques: ocultar en Mobile (&lt; 768px), Tablet (768–1024px) o Desktop (&gt; 1024px).</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_responsive_visibility" value="1" <?php checked(get_option('tulbrand_addon_responsive_visibility'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                        <div class="tbl-addon-card <?php echo get_option('tulbrand_addon_postlist_tb') === '1' ? 'tbl-addon-active' : ''; ?>">
                            <div class="tbl-addon-icon"><i class="fa-solid fa-newspaper"></i></div>
                            <h3 class="tbl-addon-title">PostList TB</h3>
                            <p class="tbl-addon-desc">Bloque de listado de posts con 3 layouts: Editorial Grid (1+2+3 columnas), Banner full-width y Carrusel. Estilos Overlay y Card básica. Control total de metadatos, filtros y campos personalizados.</p>
                            <div class="tbl-addon-footer">
                                <span class="tbl-addon-dev">dev.Tulbrand</span>
                                <label class="tbl-toggle">
                                    <input type="checkbox" name="tulbrand_addon_postlist_tb" value="1" <?php checked(get_option('tulbrand_addon_postlist_tb'), '1'); ?>>
                                    <span class="tbl-toggle-slider"></span>
                                </label>
                            </div>
                        </div>

                    </div>
                </div> <!-- /#tab-addons -->

                <?php
                if (get_option('tulbrand_addon_google_reviews') === '1' && class_exists('TulBrand_Google_Reviews')) {
                    TulBrand_Google_Reviews::render_settings_tab();
                }
                ?>

                <div id="tab-cpt" class="tulbrand-tab-content" style="display:none;">
                    <div class="tbl-cpt-header">
                        <h2>Custom Post Types</h2>
                        <button type="button" class="tbl-btn tbl-btn-primary" id="tbl-new-cpt-btn">+ Nuevo CPT</button>
                    </div>
                    <div id="tbl-cpt-list"><p>Cargando…</p></div>
                </div> <!-- /#tab-cpt -->

                <?php submit_button(); ?>
            </form>
        </div>

        <script>
        function tulbrandSwitchTab(e, tabId) {
            if (e) e.preventDefault();
            var tabs = document.querySelectorAll('.tulbrand-tab-content');
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].style.display = 'none';
            }
            var navTabs = document.querySelectorAll('.nav-tab');
            for (var i = 0; i < navTabs.length; i++) {
                navTabs[i].classList.remove('nav-tab-active');
            }
            document.getElementById(tabId).style.display = 'block';
            if (e) {
                e.currentTarget.classList.add('nav-tab-active');
                localStorage.setItem('tulbrand_active_tab', tabId);
            }
        }
        document.addEventListener('DOMContentLoaded', function() {
            var storedTab = localStorage.getItem('tulbrand_active_tab');
            if (storedTab && document.getElementById(storedTab)) {
                var tabLink = document.querySelector('.nav-tab[href="#'+storedTab+'"]');
                if (tabLink) {
                    tulbrandSwitchTab({
                        preventDefault: function() {},
                        currentTarget: tabLink
                    }, storedTab);
                }
            }
        });

        jQuery(document).ready(function($){
            var mediaUploader;
            $('.tulbrand-upload-button').click(function(e) {
                e.preventDefault();
                var targetInput = $($(this).data('target'));
                
                if (mediaUploader) {
                    mediaUploader.open();
                    mediaUploader.off('select');
                } else {
                    mediaUploader = wp.media.frames.file_frame = wp.media({
                        title: 'Elegir imagen SVG / PNG',
                        button: {
                            text: 'Usar esta imagen'
                        },
                        multiple: false
                    });
                }
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    targetInput.val(attachment.url);
                });
                
                mediaUploader.open();
            });
        });
        </script>
        <?php
    }

    // Render hook for Visibility Condition Addon
    public function render_visibility_block($block_content, $block) {
        // ── Interaction mode (hidden / popup / toggle) ─────────────────
        if (!empty($block['attrs']['tblVisibilityMode']) && $block['attrs']['tblVisibilityMode'] !== 'default') {
            $mode        = esc_attr($block['attrs']['tblVisibilityMode']);
            $trigger     = !empty($block['attrs']['tblTriggerId'])  ? esc_attr($block['attrs']['tblTriggerId'])  : '';
            $close_class = !empty($block['attrs']['tblCloseClass']) ? esc_attr($block['attrs']['tblCloseClass']) : '';

            $extra_attrs = sprintf(' data-tbl-visibility="%s"', $mode);
            if ($trigger)     $extra_attrs .= sprintf(' data-tbl-trigger="%s"', $trigger);
            if ($close_class) $extra_attrs .= sprintf(' data-tbl-close="%s"', $close_class);

            $pattern_with_class = '/^(\s*<[a-zA-Z0-9\-]+)([^>]*?)class="([^"]*)"([^>]*?>)/i';
            if (preg_match($pattern_with_class, $block_content)) {
                $block_content = preg_replace($pattern_with_class, '$1$2class="$3 tbl-' . $mode . '-mode"$4', $block_content, 1);
                $block_content = preg_replace('/^(\s*<[a-zA-Z0-9\-]+[^>]*?>)/i', '$1', preg_replace('/^(\s*<[a-zA-Z0-9\-]+)([^>]*?>)/i', '$1' . $extra_attrs . '$2', $block_content, 1));
            } else {
                $block_content = preg_replace(
                    '/^(\s*<[a-zA-Z0-9\-]+)([^>]*?>)/i',
                    '$1 class="tbl-' . $mode . '-mode"' . $extra_attrs . '$2',
                    $block_content, 1
                );
            }
        }

        // ── Schedule-based visibility ───────────────────────────────────
        if (!empty($block['attrs']['tblScheduleEnabled']) && $block['attrs']['tblScheduleEnabled'] === true) {
            $schedule = array(
                'mode'          => sanitize_key($block['attrs']['tblScheduleMode']         ?? 'show'),
                'recurrence'    => sanitize_key($block['attrs']['tblScheduleRecurrence']   ?? 'daily'),
                'timeStart'     => sanitize_text_field($block['attrs']['tblScheduleTimeStart']    ?? '09:00'),
                'timeEnd'       => sanitize_text_field($block['attrs']['tblScheduleTimeEnd']      ?? '18:00'),
                'days'          => array_map('intval', (array) ($block['attrs']['tblScheduleDays'] ?? [])),
                'dayOfMonth'    => (int) ($block['attrs']['tblScheduleDayOfMonth']   ?? 1),
                'month'         => (int) ($block['attrs']['tblScheduleMonth']        ?? 1),
                'dateTimeStart' => sanitize_text_field($block['attrs']['tblScheduleDateTimeStart'] ?? ''),
                'dateTimeEnd'   => sanitize_text_field($block['attrs']['tblScheduleDateTimeEnd']   ?? ''),
            );
            $schedule_attr = ' data-tbl-schedule="' . esc_attr(wp_json_encode($schedule)) . '"';
            $block_content = preg_replace_callback(
                '/^(\s*<[a-zA-Z0-9\-]+)([^>]*?>)/i',
                function ($m) use ($schedule_attr) {
                    return $m[1] . $schedule_attr . $m[2];
                },
                $block_content,
                1
            );
        }

        return $block_content;
    }

    public function enqueue_visibility_frontend_scripts() {
        wp_enqueue_style(
            'tulbrand-visibility-frontend',
            TULBRAND_PLUGIN_URL . 'assets/visibility-frontend.css',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/visibility-frontend.css')
        );
        wp_enqueue_script(
            'tulbrand-visibility-frontend',
            TULBRAND_PLUGIN_URL . 'assets/visibility-frontend.js',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/visibility-frontend.js'),
            true
        );

        // Pass WP timezone to the schedule evaluator in JS
        $tz = get_option('timezone_string');
        $offset_minutes = (int) round((float) get_option('gmt_offset') * 60);
        wp_localize_script('tulbrand-visibility-frontend', 'tblVis', array(
            'timezone'      => $tz ?: '',
            'offsetMinutes' => $offset_minutes,
        ));
    }
}

// Inicializar el plugin
TulBrandCMS::get_instance();
