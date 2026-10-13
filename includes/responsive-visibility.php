<?php
/**
 * TulBrand CMS — Addon: Responsive Visibility TB
 * Añade controles de visibilidad responsive a todos los bloques de Gutenberg:
 * ocultar en Mobile (< 768px), Tablet (768–1024px) o Desktop (> 1024px).
 */
if (!defined('ABSPATH')) exit;

class TulBrand_ResponsiveVisibility {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_editor_assets']);
        add_action('enqueue_block_assets',        [$this, 'enqueue_block_assets']);
        add_filter('render_block',                [$this, 'inject_visibility_classes'], 10, 2);
    }

    public function enqueue_editor_assets() {
        $screen = get_current_screen();
        if ($screen && !$screen->is_block_editor()) return;

        wp_enqueue_script(
            'tulbrand-responsive-visibility-editor',
            TULBRAND_PLUGIN_URL . 'assets/responsive-visibility-editor.js',
            ['wp-blocks', 'wp-hooks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-compose'],
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/responsive-visibility-editor.js'),
            true
        );

        wp_enqueue_style(
            'tulbrand-responsive-visibility-editor',
            TULBRAND_PLUGIN_URL . 'assets/responsive-visibility-editor.css',
            [],
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/responsive-visibility-editor.css')
        );
    }

    // enqueue_block_assets carga en el canvas del editor y en el frontend
    public function enqueue_block_assets() {
        wp_enqueue_style(
            'tulbrand-responsive-visibility-frontend',
            TULBRAND_PLUGIN_URL . 'assets/responsive-visibility-frontend.css',
            [],
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/responsive-visibility-frontend.css')
        );
    }

    public function inject_visibility_classes($block_content, $block) {
        if (empty($block_content)) return $block_content;

        $visibility = $block['attrs']['tbVisibility'] ?? [];

        if (empty($visibility)) return $block_content;

        $classes = [];
        if (!empty($visibility['hideOnMobile']))  $classes[] = 'tb-hidden-mobile';
        if (!empty($visibility['hideOnTablet']))  $classes[] = 'tb-hidden-tablet';
        if (!empty($visibility['hideOnDesktop'])) $classes[] = 'tb-hidden-desktop';

        if (empty($classes)) return $block_content;

        $class_str = implode(' ', $classes);

        if (preg_match('/\bclass="[^"]*"/i', $block_content)) {
            return preg_replace('/\bclass="([^"]*)"/i', 'class="$1 ' . $class_str . '"', $block_content, 1);
        }

        return preg_replace(
            '/^(\s*<[a-zA-Z][a-zA-Z0-9-]*\b)/i',
            '$1 class="' . $class_str . '"',
            $block_content, 1
        );
    }
}

TulBrand_ResponsiveVisibility::get_instance();
