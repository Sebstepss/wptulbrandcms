<?php
/**
 * Addon: Block Carousel
 * Convierte un bloque Group o Row de Gutenberg en un carrusel infinito / slider
 * con flechas personalizadas (SVG), selector de animación y autoplay.
 *
 * @package TulBrandCMS
 */

if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_Block_Carousel {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Encolar scripts del editor de bloques
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor_assets'));

        // Encolar scripts/estilos del frontend
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));

        // Filtrar el render de bloques para inyectar el HTML del carrusel
        add_filter('render_block', array($this, 'render_carousel_block'), 10, 2);

        // AJAX: guardar SVG custom de flechas (opcional para futuro)
        add_action('wp_ajax_tulbrand_save_carousel_svg', array($this, 'ajax_save_carousel_svg'));
    }

    /**
     * Encola los assets en el editor de Gutenberg
     */
    public function enqueue_editor_assets() {
        wp_enqueue_script(
            'tulbrand-block-carousel-editor',
            TULBRAND_PLUGIN_URL . 'assets/block-carousel-editor.js',
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-compose', 'wp-hooks', 'wp-i18n'),
            TULBRAND_VERSION,
            true
        );

        wp_enqueue_style(
            'tulbrand-block-carousel-editor',
            TULBRAND_PLUGIN_URL . 'assets/block-carousel-editor.css',
            array(),
            TULBRAND_VERSION
        );
    }

    /**
     * Encola los assets en el frontend
     */
    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'tulbrand-block-carousel-frontend',
            TULBRAND_PLUGIN_URL . 'assets/block-carousel-frontend.css',
            array(),
            TULBRAND_VERSION
        );
        wp_enqueue_script(
            'tulbrand-block-carousel-frontend',
            TULBRAND_PLUGIN_URL . 'assets/block-carousel-frontend.js',
            array(),
            TULBRAND_VERSION,
            true
        );
    }

    /**
     * Transforma los bloques Group/Row marcados como carrusel
     */
    public function render_carousel_block($block_content, $block) {
        // Solo actúa sobre core/group (incluye variante row/stack/grid)
        if (empty($block['blockName']) || $block['blockName'] !== 'core/group') {
            return $block_content;
        }

        $attrs = $block['attrs'] ?? array();

        // Verificar que el atributo tblCarousel esté activado
        if (empty($attrs['tblCarouselEnabled'])) {
            return $block_content;
        }

        // Recoger atributos del carrusel
        $animation      = esc_attr($attrs['tblCarouselAnimation']    ?? 'slide');
        $autoplay       = !empty($attrs['tblCarouselAutoplay']);
        $autoplay_delay = intval($attrs['tblCarouselAutoplayDelay']  ?? 3000);
        $infinite       = !empty($attrs['tblCarouselInfinite']);
        $show_arrows    = !empty($attrs['tblCarouselShowArrows']);
        $show_dots      = !empty($attrs['tblCarouselShowDots']);
        $arrow_prev_svg = $attrs['tblCarouselPrevSvg'] ?? '';
        $arrow_next_svg = $attrs['tblCarouselNextSvg'] ?? '';
        $slides_visible = intval($attrs['tblCarouselSlidesVisible'] ?? 1);
        $gap            = intval($attrs['tblCarouselGap']            ?? 0);

        // Encontrar los bloques hijos directos (slides)
        $inner_blocks = $block['innerBlocks'] ?? array();
        if (empty($inner_blocks)) {
            // Si no hay innerBlocks analizados, los buscamos en el HTML
            return $this->wrap_html_carousel($block_content, $attrs);
        }

        // Construir slides desde los innerBlocks
        // Cada innerBlock hijo se convierte en un slide
        global $post;
        $slides_html = '';
        foreach ($inner_blocks as $inner_block) {
            $inner_content = render_block($inner_block);
            $slides_html .= '<div class="tbl-carousel-slide">' . $inner_content . '</div>';
        }

        // SVG por defecto si no se provee uno personalizado
        $default_prev_svg = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $default_next_svg = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 18L15 12L9 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

        $prev_icon = !empty($arrow_prev_svg) ? wp_kses_post($arrow_prev_svg) : $default_prev_svg;
        $next_icon = !empty($arrow_next_svg) ? wp_kses_post($arrow_next_svg) : $default_next_svg;

        // Extraer clases del wrapper original del grupo
        preg_match('/^<[a-zA-Z0-9]+([^>]*?)>/', $block_content, $wrapper_match);
        $wrapper_classes = '';
        if (!empty($wrapper_match[1])) {
            preg_match('/class="([^"]*)"/', $wrapper_match[1], $class_match);
            $wrapper_classes = $class_match[1] ?? '';
        }

        // Construir el data JSON de configuración
        $config = json_encode(array(
            'animation'     => $animation,
            'autoplay'      => $autoplay,
            'autoplayDelay' => $autoplay_delay,
            'infinite'      => $infinite,
            'slidesVisible' => $slides_visible,
            'gap'           => $gap,
        ));

        // Construcción del HTML final del carrusel
        $html  = '<div class="tbl-carousel-wrapper ' . esc_attr($wrapper_classes) . '" data-tbl-carousel=\'' . $config . '\'>';
        $html .= '<div class="tbl-carousel-track-container">';
        $html .= '<div class="tbl-carousel-track" data-animation="' . $animation . '">';
        $html .= $slides_html;
        $html .= '</div>'; // .tbl-carousel-track
        $html .= '</div>'; // .tbl-carousel-track-container

        if ($show_arrows) {
            $html .= '<button class="tbl-carousel-arrow tbl-carousel-prev" aria-label="Anterior">' . $prev_icon . '</button>';
            $html .= '<button class="tbl-carousel-arrow tbl-carousel-next" aria-label="Siguiente">' . $next_icon . '</button>';
        }

        if ($show_dots) {
            $slides_count = count($inner_blocks);
            $html .= '<div class="tbl-carousel-dots">';
            for ($i = 0; $i < $slides_count; $i++) {
                $active = $i === 0 ? ' class="tbl-carousel-dot active"' : ' class="tbl-carousel-dot"';
                $html .= '<button' . $active . ' data-index="' . $i . '" aria-label="Slide ' . ($i + 1) . '"></button>';
            }
            $html .= '</div>';
        }

        $html .= '</div>'; // .tbl-carousel-wrapper

        return $html;
    }

    /**
     * Fallback: envuelve el HTML ya renderizado en el carrusel
     * (para casos donde innerBlocks no esté disponible)
     */
    private function wrap_html_carousel($block_content, $attrs) {
        $animation      = esc_attr($attrs['tblCarouselAnimation']    ?? 'slide');
        $autoplay       = !empty($attrs['tblCarouselAutoplay']);
        $autoplay_delay = intval($attrs['tblCarouselAutoplayDelay']  ?? 3000);
        $infinite       = !empty($attrs['tblCarouselInfinite']);
        $show_arrows    = !empty($attrs['tblCarouselShowArrows']);
        $show_dots      = !empty($attrs['tblCarouselShowDots']);
        $arrow_prev_svg = $attrs['tblCarouselPrevSvg'] ?? '';
        $arrow_next_svg = $attrs['tblCarouselNextSvg'] ?? '';
        $slides_visible = intval($attrs['tblCarouselSlidesVisible'] ?? 1);
        $gap            = intval($attrs['tblCarouselGap']            ?? 0);

        $default_prev_svg = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $default_next_svg = '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 18L15 12L9 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

        $prev_icon = !empty($arrow_prev_svg) ? wp_kses_post($arrow_prev_svg) : $default_prev_svg;
        $next_icon = !empty($arrow_next_svg) ? wp_kses_post($arrow_next_svg) : $default_next_svg;

        $config = json_encode(array(
            'animation'     => $animation,
            'autoplay'      => $autoplay,
            'autoplayDelay' => $autoplay_delay,
            'infinite'      => $infinite,
            'slidesVisible' => $slides_visible,
            'gap'           => $gap,
        ));

        $html  = '<div class="tbl-carousel-wrapper" data-tbl-carousel=\'' . $config . '\'>';
        $html .= '<div class="tbl-carousel-track-container">';
        $html .= '<div class="tbl-carousel-track" data-animation="' . $animation . '">';
        // Convertir hijos directos del grupo en slides
        $html .= '<div class="tbl-carousel-slide">' . $block_content . '</div>';
        $html .= '</div>';
        $html .= '</div>';

        if ($show_arrows) {
            $html .= '<button class="tbl-carousel-arrow tbl-carousel-prev" aria-label="Anterior">' . $prev_icon . '</button>';
            $html .= '<button class="tbl-carousel-arrow tbl-carousel-next" aria-label="Siguiente">' . $next_icon . '</button>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * AJAX handler para guardar SVG personalizado global (no usado por ahora)
     */
    public function ajax_save_carousel_svg() {
        check_ajax_referer('tulbrand_carousel_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }
        wp_send_json_success();
    }
}

// Inicializar el addon
TulBrand_Block_Carousel::get_instance();
