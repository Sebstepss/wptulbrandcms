<?php
/**
 * TulBrand CMS — Addon: Fancy Animations
 * Añade animaciones configurables a todos los bloques de Gutenberg.
 * Triggers: hover, active, loop, scroll.
 */
if (!defined('ABSPATH')) exit;

class TulBrand_FancyAnimations {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Assets en el editor de Gutenberg
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor_assets'));

        // Assets en el frontend
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));

        // Filtro render_block: inyectar clases y CSS vars en bloques animados
        add_filter('render_block', array($this, 'inject_animation'), 10, 2);
    }

    // ── Enqueue editor (Gutenberg panel) ─────────────────────────────────
    public function enqueue_editor_assets() {
        $screen = get_current_screen();
        if (!$screen || !$screen->is_block_editor()) return;

        wp_enqueue_style(
            'tulbrand-fancy-editor',
            TULBRAND_PLUGIN_URL . 'assets/fancy-animations-editor.css',
            array(),
            TULBRAND_VERSION
        );

        wp_enqueue_script(
            'tulbrand-fancy-editor',
            TULBRAND_PLUGIN_URL . 'assets/fancy-animations-editor.js',
            array('wp-hooks', 'wp-compose', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-blocks'),
            TULBRAND_VERSION,
            true
        );

        // CSS de las animaciones también en el editor (para previsualización)
        wp_enqueue_style(
            'tulbrand-fancy-animations',
            TULBRAND_PLUGIN_URL . 'assets/fancy-animations.css',
            array(),
            TULBRAND_VERSION
        );
    }

    // ── Enqueue frontend ──────────────────────────────────────────────────
    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'tulbrand-fancy-animations',
            TULBRAND_PLUGIN_URL . 'assets/fancy-animations.css',
            array(),
            TULBRAND_VERSION
        );

        wp_enqueue_script(
            'tulbrand-fancy-frontend',
            TULBRAND_PLUGIN_URL . 'assets/fancy-animations-frontend.js',
            array(),
            TULBRAND_VERSION,
            true
        );
    }

    // ── render_block filter: inyectar clases y CSS vars ───────────────────
    public function inject_animation($content, $block) {
        $attrs = isset($block['attrs']) ? $block['attrs'] : array();

        // Solo procesar si el addon está activo para este bloque
        if (empty($attrs['fancyEnabled']) || empty($attrs['fancyAnimation'])) {
            return $content;
        }

        // Sanitizar parámetros
        $anim      = sanitize_key($attrs['fancyAnimation']);
        $trigger   = sanitize_key(isset($attrs['fancyTrigger'])    ? $attrs['fancyTrigger']    : 'hover');
        $duration  = max(100,  intval(isset($attrs['fancyDuration'])  ? $attrs['fancyDuration']  : 600));
        $delay     = max(0,    intval(isset($attrs['fancyDelay'])     ? $attrs['fancyDelay']     : 0));
        $intensity = max(1, min(30, intval(isset($attrs['fancyIntensity']) ? $attrs['fancyIntensity'] : 5)));
        $easing    = sanitize_text_field(isset($attrs['fancyEasing']) ? $attrs['fancyEasing'] : 'ease');
        $iters_raw = isset($attrs['fancyIterations']) ? intval($attrs['fancyIterations']) : 1;
        // Loop → siempre infinite; scroll → 1 vez; otros → lo que el usuario configuró
        $iter_val  = ($trigger === 'loop' || $iters_raw === 0) ? 'infinite' : max(1, $iters_raw);

        $fa_classes = 'fa-block fa-anim-' . $anim . ' fa-trigger-' . $trigger;
        $fa_styles  = '--fa-dur:' . $duration . 'ms;'
                    . '--fa-delay:' . $delay . 'ms;'
                    . '--fa-ease:' . $easing . ';'
                    . '--fa-iter:' . $iter_val . ';'
                    . '--fa-intensity:' . ($intensity / 100) . ';';

        // Inyectar en el primer elemento HTML del bloque
        // 1. Añadir clase (fusionando con class= existente si la hay)
        if (preg_match('/\bclass="[^"]*"/i', $content)) {
            $content = preg_replace(
                '/\bclass="([^"]*)"/i',
                'class="$1 ' . esc_attr($fa_classes) . '"',
                $content, 1
            );
        } else {
            $content = preg_replace(
                '/^(\s*<[a-zA-Z][a-zA-Z0-9-]*\b)/i',
                '$1 class="' . esc_attr($fa_classes) . '"',
                $content, 1
            );
        }

        // 2. Añadir style CSS vars (fusionando con style= existente)
        if (preg_match('/\bstyle="[^"]*"/i', $content)) {
            $content = preg_replace(
                '/\bstyle="([^"]*)"/i',
                'style="$1;' . esc_attr($fa_styles) . '"',
                $content, 1
            );
        } else {
            $content = preg_replace(
                '/^(\s*<[a-zA-Z][a-zA-Z0-9-]*(?:\s[^>]*)?)(\s*>)/is',
                '$1 style="' . esc_attr($fa_styles) . '"$2',
                $content, 1
            );
        }

        // 3. Atributo data para el JS de scroll
        if ($trigger === 'scroll') {
            $content = preg_replace(
                '/^(\s*<[a-zA-Z][a-zA-Z0-9-]*\b)/i',
                '$1 data-fa-scroll="1"',
                $content, 1
            );
        }

        return $content;
    }
}

TulBrand_FancyAnimations::get_instance();
