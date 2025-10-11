<?php
/**
 * TulBrand CMS - Rutas Personalizadas
 * Cambia wp-admin por t-admin y oculta wp-login.php
 */

// Evitar acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_Rutas {

    private static $instance = null;
    private $nueva_ruta_admin = 't-admin';
    private $nueva_ruta_login = 'acceso';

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
        // Registrar rewrite rules
        add_action('init', array($this, 'add_rewrite_rules'));

        // Modificar URLs generadas por WordPress (solo los enlaces, no las requests)
        add_filter('admin_url', array($this, 'reemplazar_admin_url'), 10, 3);
        add_filter('login_url', array($this, 'reemplazar_login_url'), 10, 3);
        add_filter('site_url', array($this, 'reemplazar_site_url'), 10, 4);
        add_filter('network_admin_url', array($this, 'reemplazar_admin_url'), 10, 3);

        // Modificar el action del formulario de login
        add_filter('login_form_top', array($this, 'modificar_login_form_action'));

        // Actualizar .htaccess al activar/desactivar
        register_activation_hook(TULBRAND_PLUGIN_DIR . 'tulbrandcms.php', array($this, 'activar'));
        register_deactivation_hook(TULBRAND_PLUGIN_DIR . 'tulbrandcms.php', array($this, 'desactivar'));
    }

    /**
     * Agregar reglas de reescritura
     */
    public function add_rewrite_rules() {
        // Agregar reglas para t-admin
        add_rewrite_rule(
            '^' . $this->nueva_ruta_admin . '/?(.*)$',
            'wp-admin/$1',
            'top'
        );

        // Agregar regla para acceso (login)
        add_rewrite_rule(
            '^' . $this->nueva_ruta_login . '/?(.*)$',
            'wp-login.php?$1',
            'top'
        );
    }

    /**
     * Reemplazar URLs de admin en enlaces
     */
    public function reemplazar_admin_url($url, $path = '', $blog_id = null) {
        // Solo reemplazar en URLs que contienen wp-admin
        if (strpos($url, 'wp-admin') !== false) {
            $url = str_replace('wp-admin', $this->nueva_ruta_admin, $url);
        }
        return $url;
    }

    /**
     * Reemplazar URL de login
     */
    public function reemplazar_login_url($login_url, $redirect = '', $force_reauth = false) {
        // Reemplazar wp-login.php por la nueva ruta
        if (strpos($login_url, 'wp-login.php') !== false) {
            $login_url = str_replace('wp-login.php', $this->nueva_ruta_login, $login_url);
        }
        return $login_url;
    }

    /**
     * Reemplazar URLs del sitio
     */
    public function reemplazar_site_url($url, $path, $scheme, $blog_id) {
        // Solo reemplazar si es una URL de admin
        if (strpos($url, 'wp-admin') !== false) {
            $url = str_replace('wp-admin', $this->nueva_ruta_admin, $url);
        }
        if (strpos($url, 'wp-login.php') !== false) {
            $url = str_replace('wp-login.php', $this->nueva_ruta_login, $url);
        }
        return $url;
    }

    /**
     * Modificar el action del formulario de login
     */
    public function modificar_login_form_action($content) {
        ?>
        <script type="text/javascript">
        document.addEventListener('DOMContentLoaded', function() {
            var form = document.getElementById('loginform');
            if (form) {
                var currentAction = form.getAttribute('action');
                if (currentAction) {
                    form.setAttribute('action', currentAction.replace('wp-login.php', '<?php echo $this->nueva_ruta_login; ?>'));
                }
            }
        });
        </script>
        <?php
        return $content;
    }

    /**
     * Activar plugin - actualizar .htaccess
     */
    public function activar() {
        // Agregar reglas de reescritura
        $this->add_rewrite_rules();

        // Limpiar y regenerar reglas
        flush_rewrite_rules();

        // Agregar reglas personalizadas al .htaccess
        $this->actualizar_htaccess(true);
    }

    /**
     * Desactivar plugin - limpiar .htaccess
     */
    public function desactivar() {
        // Limpiar reglas de reescritura
        flush_rewrite_rules();

        // Eliminar reglas del .htaccess
        $this->actualizar_htaccess(false);
    }

    /**
     * Actualizar archivo .htaccess
     */
    private function actualizar_htaccess($agregar = true) {
        $htaccess_file = ABSPATH . '.htaccess';

        // Verificar si el archivo es escribible
        if (!is_writable($htaccess_file)) {
            return false;
        }

        // Leer contenido actual
        $htaccess = file_get_contents($htaccess_file);

        // Marcadores para nuestras reglas
        $marca_inicio = '# BEGIN TulBrand CMS Rules';
        $marca_fin = '# END TulBrand CMS Rules';

        // Eliminar reglas existentes si existen
        if (strpos($htaccess, $marca_inicio) !== false) {
            $htaccess = preg_replace(
                '/' . preg_quote($marca_inicio, '/') . '.*?' . preg_quote($marca_fin, '/') . '\s*/s',
                '',
                $htaccess
            );
        }

        // Si se debe agregar, crear las nuevas reglas
        if ($agregar) {
            // Obtener la base del sitio (por ejemplo: /rintegra_wp/)
            $site_path = parse_url(site_url(), PHP_URL_PATH);
            if (empty($site_path)) {
                $site_path = '/';
            }
            if (substr($site_path, -1) !== '/') {
                $site_path .= '/';
            }

            $reglas = $marca_inicio . "\n";
            $reglas .= "<IfModule mod_rewrite.c>\n";
            $reglas .= "RewriteEngine On\n";
            $reglas .= "RewriteBase " . $site_path . "\n\n";

            // Redireccionar t-admin a wp-admin (ANTES de las reglas de WordPress)
            $reglas .= "# Redireccionar t-admin a wp-admin\n";
            $reglas .= "RewriteRule ^" . $this->nueva_ruta_admin . "/?(.*)$ " . $site_path . "wp-admin/$1 [L,QSA]\n\n";

            // Redireccionar acceso a wp-login.php
            $reglas .= "# Redireccionar acceso a wp-login.php\n";
            $reglas .= "RewriteRule ^" . $this->nueva_ruta_login . "/?(.*)$ " . $site_path . "wp-login.php?$1 [L,QSA]\n\n";

            $reglas .= "</IfModule>\n";
            $reglas .= $marca_fin . "\n\n";

            // Insertar las reglas al inicio del archivo (antes de las reglas de WordPress)
            $posicion = strpos($htaccess, '# BEGIN WordPress');
            if ($posicion !== false) {
                $htaccess = substr_replace($htaccess, $reglas, $posicion, 0);
            } else {
                $htaccess = $reglas . $htaccess;
            }
        }

        // Guardar el archivo
        return file_put_contents($htaccess_file, $htaccess);
    }

    /**
     * Obtener la nueva ruta de admin
     */
    public function get_admin_slug() {
        return $this->nueva_ruta_admin;
    }

    /**
     * Obtener la nueva ruta de login
     */
    public function get_login_slug() {
        return $this->nueva_ruta_login;
    }
}

// Inicializar
TulBrand_Rutas::get_instance();
