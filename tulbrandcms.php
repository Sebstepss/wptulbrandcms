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

// Cargar archivo de rutas personalizadas
// // Rutas personalizadas desactivadas
// require_once TULBRAND_PLUGIN_DIR . 'includes/rutas.php';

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

        // Redirigir dashboard a páginas
        add_action('load-index.php', array($this, 'redirect_dashboard_to_pages'));

        // Cargar estilos en el frontend (admin bar)
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_styles'));

        // Soporte para editor de bloques y site editor
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_block_editor_styles'));

        // Cambiar nombre del tema activo
        add_filter('theme_mod_name', array($this, 'change_theme_name'));
        add_filter('wp_get_theme', array($this, 'change_theme_object_name'));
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
        $logo_url = get_option('tulbrand_admin_logo', TULBRAND_PLUGIN_URL . 'assets/logo-admin.png');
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
        wp_enqueue_style('tulbrand-admin', TULBRAND_PLUGIN_URL . 'assets/admin-style.css', array(), TULBRAND_VERSION);
        wp_enqueue_style('tulbrand-heroicons', TULBRAND_PLUGIN_URL . 'assets/heroicons.css', array(), TULBRAND_VERSION);

        // Cargar JavaScript para Heroicons
        wp_enqueue_script('tulbrand-heroicons', TULBRAND_PLUGIN_URL . 'assets/heroicons.js', array('jquery'), TULBRAND_VERSION, true);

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
            // Solo cargar Heroicons para el admin bar
            wp_enqueue_style('tulbrand-heroicons-frontend', TULBRAND_PLUGIN_URL . 'assets/heroicons.css', array(), TULBRAND_VERSION);

            // Cargar JavaScript para Heroicons
            wp_enqueue_script('tulbrand-heroicons-frontend', TULBRAND_PLUGIN_URL . 'assets/heroicons.js', array('jquery'), TULBRAND_VERSION, true);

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

                /* Ocultar dashicons originales en admin bar */
                #wpadminbar .ab-icon:before {
                    display: none !important;
                    content: none !important;
                }

                /* Heroicons en admin bar */
                #wpadminbar .heroicon {
                    width: 20px;
                    height: 20px;
                    display: inline-block;
                    vertical-align: middle;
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
        wp_enqueue_style('tulbrand-admin', TULBRAND_PLUGIN_URL . 'assets/admin-style.css', array(), TULBRAND_VERSION);
        wp_enqueue_style('tulbrand-heroicons', TULBRAND_PLUGIN_URL . 'assets/heroicons.css', array(), TULBRAND_VERSION);

        // Cargar JavaScript para Heroicons
        wp_enqueue_script('tulbrand-heroicons', TULBRAND_PLUGIN_URL . 'assets/heroicons.js', array('jquery'), TULBRAND_VERSION, true);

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
        add_options_page(
            'TulBrand CMS Settings',
            'TulBrand CMS',
            'manage_options',
            'tulbrandcms',
            array($this, 'settings_page')
        );
    }

    // Registrar configuraciones
    public function register_settings() {
        register_setting('tulbrandcms_settings', 'tulbrand_primary_color');
        register_setting('tulbrandcms_settings', 'tulbrand_secondary_color');
        register_setting('tulbrandcms_settings', 'tulbrand_login_logo');
        register_setting('tulbrandcms_settings', 'tulbrand_admin_logo');
        register_setting('tulbrandcms_settings', 'tulbrand_footer_text');
        register_setting('tulbrandcms_settings', 'tulbrand_dashboard_redirect');
    }

    // Página de configuración
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1>Configuración de TulBrand CMS</h1>
            <form method="post" action="options.php">
                <?php settings_fields('tulbrandcms_settings'); ?>
                <?php do_settings_sections('tulbrandcms_settings'); ?>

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
                            <input type="text" name="tulbrand_login_logo" value="<?php echo esc_attr(get_option('tulbrand_login_logo', TULBRAND_PLUGIN_URL . 'assets/logo.svg')); ?>" class="regular-text" />
                            <p class="description">URL de la imagen para el logo de la página de login</p>
                        </td>
                    </tr>

                    <tr valign="top">
                        <th scope="row">Logo del Admin Bar (URL)</th>
                        <td>
                            <input type="text" name="tulbrand_admin_logo" value="<?php echo esc_attr(get_option('tulbrand_admin_logo', TULBRAND_PLUGIN_URL . 'assets/logo-admin.png')); ?>" class="regular-text" />
                            <p class="description">URL de la imagen para el logo del admin bar (tamaño pequeño)</p>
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
                </table>

                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

// Inicializar el plugin
TulBrandCMS::get_instance();
