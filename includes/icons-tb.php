<?php
/**
 * Addon: Icons TB
 * Bloque de Gutenberg para insertar iconos de Font Awesome o SVG propio
 * con control de color, tamaño, alineación e hipervínculo.
 *
 * @package TulBrandCMS
 */

if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_Icons_TB {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init',                        array($this, 'register_block'));
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor_assets'));
        // enqueue_block_assets fires via wp_enqueue_scripts (frontend) AND dentro del
        // canvas iframe del editor de bloques — necesario para que FA renderice en el preview.
        add_action('enqueue_block_assets',        array($this, 'enqueue_block_assets'));
    }

    public function register_block() {
        register_block_type('tulbrand/icons-tb', array(
            'render_callback' => array($this, 'render_block'),

            'supports' => array(
                'html'     => false,
                'color'    => array(
                    'text'       => true,
                    'background' => true,
                    'gradients'  => false,
                ),
                'spacing' => array(
                    'margin'  => true,
                    'padding' => true,
                ),
                '__experimentalBorder' => array(
                    'radius' => true,
                    'width'  => true,
                    'color'  => true,
                    'style'  => true,
                ),
                'border' => array(
                    'radius' => true,
                    'width'  => true,
                    'color'  => true,
                    'style'  => true,
                ),
            ),

            'attributes' => array(
                'iconType'   => array('type' => 'string',  'default' => 'fontawesome'),
                'faClass'    => array('type' => 'string',  'default' => 'fa-solid fa-star'),
                'svgId'      => array('type' => 'number',  'default' => 0),
                'svgUrl'     => array('type' => 'string',  'default' => ''),
                'iconSize'   => array('type' => 'number',  'default' => 48),
                'iconUrl'    => array('type' => 'string',  'default' => ''),
                'linkTarget' => array('type' => 'string',  'default' => '_self'),
                'align'      => array('type' => 'string',  'default' => 'center'),
            ),
        ));
    }

    public function render_block($attrs) {
        $icon_type   = $attrs['iconType']   ?? 'fontawesome';
        $fa_class    = esc_attr($attrs['faClass']    ?? 'fa-solid fa-star');
        $svg_id      = intval($attrs['svgId']        ?? 0);
        $icon_size   = intval($attrs['iconSize']     ?? 48);
        $icon_url    = esc_url($attrs['iconUrl']     ?? '');
        $link_target = esc_attr($attrs['linkTarget'] ?? '_self');
        $align       = esc_attr($attrs['align']      ?? 'center');

        $wrapper_attrs = get_block_wrapper_attributes(array(
            'class' => 'tbl-icons-wrapper tbl-icons-align-' . $align,
            'style' => '--tbl-icon-size:' . $icon_size . 'px;',
        ));

        if ($icon_type === 'fontawesome') {
            $icon_html = '<i class="' . $fa_class . '"></i>';
        } else {
            $icon_html = $this->get_inline_svg($svg_id);
            if (!$icon_html) {
                return '';
            }
        }

        if ($icon_url) {
            $rel       = $link_target === '_blank' ? ' rel="noopener noreferrer"' : '';
            $icon_html = '<a href="' . $icon_url . '" target="' . $link_target . '"' . $rel . ' class="tbl-icon-link">' . $icon_html . '</a>';
        }

        return '<div ' . $wrapper_attrs . '><span class="tbl-icon-inner">' . $icon_html . '</span></div>';
    }

    private function get_inline_svg($attachment_id) {
        if (!$attachment_id) {
            return '';
        }
        $file = get_attached_file($attachment_id);
        if (!$file || !file_exists($file) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'svg') {
            return '';
        }

        $svg = file_get_contents($file);
        if (!$svg) {
            return '';
        }

        // Strip XML declaration, doctype and any script tags
        $svg = preg_replace('/<\?xml[^>]*\?>/i',          '', $svg);
        $svg = preg_replace('/<!DOCTYPE[^>]*>/i',          '', $svg);
        $svg = preg_replace('/<script[\s\S]*?<\/script>/i', '', $svg);

        // Inject class for CSS targeting — merge if class already exists
        if (preg_match('/<svg[^>]*class="/i', $svg)) {
            $svg = preg_replace('/(<svg[^>]*class=")/i', '$1tbl-icon-svg ', $svg, 1);
        } else {
            $svg = preg_replace('/<svg\b/i', '<svg class="tbl-icon-svg"', $svg, 1);
        }

        return trim($svg);
    }

    public function enqueue_editor_assets() {
        wp_enqueue_script(
            'tulbrand-icons-tb-editor',
            TULBRAND_PLUGIN_URL . 'assets/icons-tb-editor.js',
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n'),
            TULBRAND_VERSION,
            true
        );

        wp_localize_script('tulbrand-icons-tb-editor', 'tblIconsTbData', array(
            'svgSupport' => get_option('tulbrand_svg_support_active') === '1',
        ));

        wp_enqueue_style(
            'tulbrand-icons-tb-editor',
            TULBRAND_PLUGIN_URL . 'assets/icons-tb-editor.css',
            array(),
            TULBRAND_VERSION
        );
    }

    // FA + frontend CSS cargados tanto en el canvas del editor como en el frontend.
    public function enqueue_block_assets() {
        wp_enqueue_style(
            'font-awesome',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
            array(),
            '6.5.1'
        );

        wp_enqueue_style(
            'tulbrand-icons-tb-frontend',
            TULBRAND_PLUGIN_URL . 'assets/icons-tb-frontend.css',
            array(),
            TULBRAND_VERSION
        );
    }
}

TulBrand_Icons_TB::get_instance();
