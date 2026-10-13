<?php
/**
 * Addon: TB Audio Player
 * Bloque de Gutenberg para reproducir audio con 3 presets:
 * circle (botón circular), player (barra de progreso) y playlist.
 *
 * @package TulBrandCMS
 */

if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_Audio {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init',                       array($this, 'register_block'));
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor_assets'));
        add_action('wp_enqueue_scripts',          array($this, 'enqueue_frontend_assets'));
    }

    public function register_block() {
        register_block_type('tulbrand/tb-audio', array(
            'render_callback' => array($this, 'render_block'),
            'attributes'      => array(
                'preset'             => array('type' => 'string',  'default' => 'player'),
                'audioUrl'           => array('type' => 'string',  'default' => ''),
                'autoplay'           => array('type' => 'boolean', 'default' => false),
                'loop'               => array('type' => 'boolean', 'default' => false),
                'trackTitle'         => array('type' => 'string',  'default' => ''),
                'trackArtist'        => array('type' => 'string',  'default' => ''),
                'primaryColor'       => array('type' => 'string',  'default' => '#000000'),
                'backgroundColor'    => array('type' => 'string',  'default' => '#f5f5f5'),
                'textColor'          => array('type' => 'string',  'default' => '#000000'),
                'size'               => array('type' => 'string',  'default' => 'medium'),
                'tracks'             => array('type' => 'array',   'default' => array(), 'items' => array('type' => 'object')),
                'stickyPlayer'       => array('type' => 'boolean', 'default' => false),
                'stickyBreakpoints'  => array('type' => 'array',   'default' => array('mobile'), 'items' => array('type' => 'string')),
            ),
        ));
    }

    public function render_block($attrs) {
        $preset    = esc_attr($attrs['preset']          ?? 'player');
        $audio_url = esc_url($attrs['audioUrl']         ?? '');
        $primary   = esc_attr($attrs['primaryColor']    ?? '#000000');
        $bg        = esc_attr($attrs['backgroundColor'] ?? '#f5f5f5');
        $color     = esc_attr($attrs['textColor']       ?? '#000000');
        $size      = esc_attr($attrs['size']            ?? 'medium');
        $tracks    = $attrs['tracks']                   ?? array();

        $css_vars = 'style="--tba-primary:' . $primary . ';--tba-bg:' . $bg . ';--tba-color:' . $color . ';"';

        $config = json_encode(array(
            'preset'            => $preset,
            'audioUrl'          => $audio_url,
            'autoplay'          => !empty($attrs['autoplay']),
            'loop'              => !empty($attrs['loop']),
            'title'             => esc_html($attrs['trackTitle']  ?? ''),
            'artist'            => esc_html($attrs['trackArtist'] ?? ''),
            'size'              => $size,
            'tracks'            => $tracks,
            'stickyPlayer'      => !empty($attrs['stickyPlayer']),
            'stickyBreakpoints' => $attrs['stickyBreakpoints'] ?? array('mobile'),
        ));

        return '<div class="tba-player tba-preset-' . $preset . ' tba-size-' . $size . '" '
             . $css_vars . ' data-tba-config="' . esc_attr($config) . '"></div>';
    }

    public function enqueue_editor_assets() {
        wp_enqueue_script(
            'tulbrand-tb-audio-editor',
            TULBRAND_PLUGIN_URL . 'assets/tb-audio-editor.js',
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n'),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/tb-audio-editor.js'),
            true
        );
        wp_enqueue_style(
            'tulbrand-tb-audio-editor-style',
            TULBRAND_PLUGIN_URL . 'assets/tb-audio-editor.css',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/tb-audio-editor.css')
        );
        // Frontend CSS también en el editor para el preview
        wp_enqueue_style(
            'tulbrand-tb-audio-frontend-style',
            TULBRAND_PLUGIN_URL . 'assets/tb-audio-frontend.css',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/tb-audio-frontend.css')
        );
    }

    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'tulbrand-tb-audio-frontend-style',
            TULBRAND_PLUGIN_URL . 'assets/tb-audio-frontend.css',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/tb-audio-frontend.css')
        );
        wp_enqueue_script(
            'tulbrand-tb-audio-frontend',
            TULBRAND_PLUGIN_URL . 'assets/tb-audio-frontend.js',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/tb-audio-frontend.js'),
            true
        );
    }
}

TulBrand_Audio::get_instance();
