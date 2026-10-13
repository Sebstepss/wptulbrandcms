<?php
/**
 * Addon: Dynamic Animations
 * Bloque de Gutenberg para mostrar ítems animados:
 * ticker (texto corriente), circular (órbita) y cards (tarjetas).
 *
 * @package TulBrandCMS
 */

if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_Dynamic_Animations {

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
        add_action('wp_enqueue_scripts',          array($this, 'enqueue_frontend_assets'));
    }

    public function register_block() {
        register_block_type('tulbrand/dynamic-animations', array(
            'render_callback' => array($this, 'render_block'),

            // ── Supports: controles nativos de Gutenberg ────────────────
            'supports' => array(
                'html'     => false,
                'color'    => array(
                    'text'       => true,
                    'background' => true,
                    'link'       => true,
                    'gradients'  => false,
                ),
                'typography' => array(
                    'fontSize'                        => true,
                    'lineHeight'                      => true,
                    'fontFamily'                      => true,
                    'fontWeight'                      => true,
                    'fontStyle'                       => true,
                    'letterSpacing'                   => true,
                    'textTransform'                   => true,
                    'textDecoration'                  => true,
                    // Alias experimentales para compatibilidad con WP < 6.2
                    '__experimentalFontFamily'        => true,
                    '__experimentalFontWeight'        => true,
                    '__experimentalFontStyle'         => true,
                    '__experimentalLetterSpacing'     => true,
                    '__experimentalTextTransform'     => true,
                    '__experimentalTextDecoration'    => true,
                ),
                'spacing'  => array(
                    'margin'  => true,
                    'padding' => true,
                ),
                // Alias experimental para compatibilidad con WP < 6.2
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

            // ── Atributos propios (los de supports los gestiona WP) ─────
            'attributes' => array(
                // Animación
                'preset'        => array('type' => 'string',  'default' => 'ticker'),
                'loop'          => array('type' => 'boolean', 'default' => true),
                'speed'         => array('type' => 'number',  'default' => 30),
                'direction'     => array('type' => 'string',  'default' => 'left'),
                'separator'     => array('type' => 'string',  'default' => ' • '),
                'pauseOnHover'  => array('type' => 'boolean', 'default' => true),
                // Contenido
                'source'        => array('type' => 'string',  'default' => 'custom'),
                'postType'      => array('type' => 'string',  'default' => 'post'),
                'postCount'     => array('type' => 'number',  'default' => 10),
                'postField'     => array('type' => 'string',  'default' => 'title'),
                'metaKey'       => array('type' => 'string',  'default' => ''),
                'linkTarget'    => array('type' => 'string',  'default' => '_self'),
                'items'         => array(
                    'type'    => 'array',
                    'default' => array(),
                    'items'   => array('type' => 'object'),
                ),
            ),
        ));
    }

    public function render_block($attrs) {
        $preset      = esc_attr($attrs['preset']     ?? 'ticker');
        $loop        = !empty($attrs['loop']);
        $speed       = intval($attrs['speed']        ?? 30);
        $direction   = esc_attr($attrs['direction']  ?? 'left');
        $separator   = $attrs['separator']           ?? ' • ';
        $pause_hover = !empty($attrs['pauseOnHover']);
        $link_target = esc_attr($attrs['linkTarget'] ?? '_self');

        $items = $this->get_items($attrs);

        if (empty($items)) {
            return '<div class="tbl-da-wrapper tbl-da-empty"><span>No hay ítems para mostrar.</span></div>';
        }

        $config = wp_json_encode(array(
            'preset'       => $preset,
            'loop'         => $loop,
            'speed'        => $speed,
            'direction'    => $direction,
            'pauseOnHover' => $pause_hover,
            'count'        => count($items),
        ));

        // CSS vars propias (las de tipografía/color las gestiona WP nativo)
        $custom_style = '--tbl-da-speed:' . $speed . 's;';
        $custom_style .= '--tbl-da-hover-state:' . ($pause_hover ? 'paused' : 'running') . ';';

        // get_block_wrapper_attributes() fusiona: clase nativa WP + supports (color, typo…)
        // + clases y estilos inline generados automáticamente.
        $wrapper_attrs = get_block_wrapper_attributes(array(
            'class'       => 'tbl-da-wrapper tbl-da-preset-' . $preset,
            'data-tbl-da' => $config,
            'style'       => $custom_style,
        ));

        $build_items = function () use ($items, $preset, $separator, $link_target) {
            $html = '';
            foreach ($items as $item) {
                $text = esc_html($item['text']);
                $url  = !empty($item['url']) ? esc_url($item['url']) : '';
                $rel  = $link_target === '_blank' ? ' rel="noopener noreferrer"' : '';

                $inner = '<span class="tbl-da-text">' . $text . '</span>';
                if ($url) {
                    $inner = '<a href="' . $url . '" class="tbl-da-link" target="' . $link_target . '"' . $rel . '>' . $inner . '</a>';
                }

                $html .= '<div class="tbl-da-item">' . $inner . '</div>';

                if ($preset === 'ticker' && $separator !== '') {
                    $html .= '<div class="tbl-da-sep" aria-hidden="true"><span>' . esc_html($separator) . '</span></div>';
                }
            }
            return $html;
        };

        $items_html = $build_items();
        $inner      = '';

        if ($preset === 'ticker') {
            $dir_class = $direction === 'right' ? ' tbl-da-dir-right' : '';
            $inner .= '<div class="tbl-da-track' . $dir_class . '">';
            $inner .= $items_html;
            if ($loop) {
                $inner .= $items_html; // duplicate for seamless scroll
            }
            $inner .= '</div>';

        } elseif ($preset === 'circular') {
            $inner .= '<div class="tbl-da-orbit" data-count="' . count($items) . '">';
            $inner .= $items_html;
            $inner .= '</div>';

        } elseif ($preset === 'cards') {
            $inner .= '<div class="tbl-da-cards">';
            $inner .= $items_html;
            $inner .= '</div>';
        }

        return '<div ' . $wrapper_attrs . '>' . $inner . '</div>';
    }

    // Devuelve array de ['text' => ..., 'url' => ...].
    private function get_items($attrs) {
        $source = $attrs['source'] ?? 'custom';

        if ($source === 'custom') {
            $items = array();
            foreach (($attrs['items'] ?? array()) as $raw) {
                if (!empty($raw['text'])) {
                    $items[] = array(
                        'text' => $raw['text'],
                        'url'  => $raw['url'] ?? '',
                    );
                }
            }
            return $items;
        }

        $post_type  = sanitize_key($attrs['postType']  ?? 'post');
        $post_count = intval($attrs['postCount']       ?? 10);
        $post_field = sanitize_key($attrs['postField'] ?? 'title');
        $meta_key   = sanitize_key($attrs['metaKey']   ?? '');

        $posts = get_posts(array(
            'post_type'      => $post_type,
            'posts_per_page' => $post_count,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
        ));

        $items = array();
        foreach ($posts as $post) {
            $text = '';
            switch ($post_field) {
                case 'title':
                    $text = get_the_title($post);
                    break;
                case 'excerpt':
                    $text = wp_trim_words(get_the_excerpt($post), 20, '…');
                    break;
                case 'date':
                    $text = get_the_date(get_option('date_format'), $post);
                    break;
                case 'meta':
                    if ($meta_key) {
                        $val  = get_post_meta($post->ID, $meta_key, true);
                        $text = $val ? (string) $val : '';
                    }
                    break;
                default:
                    $text = get_the_title($post);
            }

            if ($text !== '') {
                $items[] = array(
                    'text' => $text,
                    'url'  => get_permalink($post),
                );
            }
        }

        return $items;
    }

    public function enqueue_editor_assets() {
        wp_enqueue_script(
            'tulbrand-dynamic-animations-editor',
            TULBRAND_PLUGIN_URL . 'assets/dynamic-animations-editor.js',
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n'),
            TULBRAND_VERSION,
            true
        );

        $post_types = get_post_types(array('public' => true), 'objects');
        $pt_options = array();
        foreach ($post_types as $pt) {
            if ($pt->name === 'attachment') {
                continue;
            }
            $pt_options[] = array(
                'label' => $pt->labels->singular_name . ' (' . $pt->name . ')',
                'value' => $pt->name,
            );
        }

        wp_localize_script('tulbrand-dynamic-animations-editor', 'tblDaData', array(
            'postTypes' => $pt_options,
        ));

        wp_enqueue_style(
            'tulbrand-dynamic-animations-editor',
            TULBRAND_PLUGIN_URL . 'assets/dynamic-animations-editor.css',
            array(),
            TULBRAND_VERSION
        );
    }

    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'tulbrand-dynamic-animations-frontend',
            TULBRAND_PLUGIN_URL . 'assets/dynamic-animations-frontend.css',
            array(),
            TULBRAND_VERSION
        );
        wp_enqueue_script(
            'tulbrand-dynamic-animations-frontend',
            TULBRAND_PLUGIN_URL . 'assets/dynamic-animations-frontend.js',
            array(),
            TULBRAND_VERSION,
            true
        );
    }
}

TulBrand_Dynamic_Animations::get_instance();
