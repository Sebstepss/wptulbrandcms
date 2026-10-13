<?php
/**
 * Addon: PostList TB
 * Bloque Gutenberg: Editorial Grid, Banner y Carrusel con diseño configurable.
 *
 * @package TulBrandCMS
 */

if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_PostList {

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
        add_action('enqueue_block_assets',        array($this, 'enqueue_block_assets'));
        add_action('wp_enqueue_scripts',          array($this, 'enqueue_frontend_assets'));
    }

    public function register_block() {
        register_block_type('tulbrand/postlist-tb', array(
            'render_callback' => array($this, 'render_block'),
            'supports'        => array(
                'color'      => array('background' => true, 'text' => true, 'gradients' => true),
                'typography' => array('fontSize' => true, 'lineHeight' => true, 'fontWeight' => true),
                'spacing'    => array('margin' => true, 'padding' => true),
                'border'     => array('radius' => true, 'color' => true, 'width' => true, 'style' => true),
            ),
            'attributes' => array(
                // ── Layout ──────────────────────────────────
                'layout'           => array('type' => 'string',  'default' => 'editorial-grid'),
                'cardStyle'        => array('type' => 'string',  'default' => 'overlay'),
                // ── Query ───────────────────────────────────
                'postType'         => array('type' => 'string',  'default' => 'post'),
                'postsPerPage'     => array('type' => 'number',  'default' => 6),
                'categoryIds'      => array('type' => 'array',   'default' => array(), 'items' => array('type' => 'number')),
                'orderBy'          => array('type' => 'string',  'default' => 'date'),
                'order'            => array('type' => 'string',  'default' => 'DESC'),
                // ── Metadatos ────────────────────────────────
                'showImage'        => array('type' => 'boolean', 'default' => true),
                'showTitle'        => array('type' => 'boolean', 'default' => true),
                'showExcerpt'      => array('type' => 'boolean', 'default' => false),
                'excerptLength'    => array('type' => 'number',  'default' => 20),
                'showDate'         => array('type' => 'boolean', 'default' => true),
                'showAuthor'       => array('type' => 'boolean', 'default' => false),
                'showCategory'     => array('type' => 'boolean', 'default' => true),
                'showTags'         => array('type' => 'boolean', 'default' => false),
                'showCommentCount' => array('type' => 'boolean', 'default' => false),
                'showReadMore'     => array('type' => 'boolean', 'default' => true),
                'readMoreText'     => array('type' => 'string',  'default' => 'Ver más'),
                'customMetas'      => array(
                    'type' => 'array', 'default' => array(),
                    'items' => array('type' => 'object', 'properties' => array(
                        'key'   => array('type' => 'string'),
                        'label' => array('type' => 'string'),
                    )),
                ),
                // ── Layout específico ─────────────────────────
                'bannerHeight'     => array('type' => 'number',  'default' => 420),
                'carouselPerView'  => array('type' => 'number',  'default' => 3),
                'carouselAutoplay' => array('type' => 'boolean', 'default' => false),
                'carouselInterval' => array('type' => 'number',  'default' => 4000),
                // ── Diseño — General ──────────────────────────
                'gap'              => array('type' => 'number',  'default' => 20),
                'cardRadius'       => array('type' => 'number',  'default' => 10),
                'cardShadow'       => array('type' => 'string',  'default' => 'sm'),
                // ── Diseño — Imagen ───────────────────────────
                'imgRatio'         => array('type' => 'string',  'default' => '16/9'),
                // ── Diseño — Overlay ──────────────────────────
                'overlayGradient'  => array('type' => 'number',  'default' => 85),
                'overlayCardBg'    => array('type' => 'string',  'default' => ''),
                // ── Diseño — Card básica ──────────────────────
                'cardBg'           => array('type' => 'string',  'default' => ''),
                // ── Diseño — Categoría ────────────────────────
                'catBg'            => array('type' => 'string',  'default' => ''),
                'catColor'         => array('type' => 'string',  'default' => ''),
                'catRadius'        => array('type' => 'number',  'default' => 4),
                // ── Diseño — Tipografía ───────────────────────
                'titleSize'        => array('type' => 'number',  'default' => 0),
                'titleWeight'      => array('type' => 'string',  'default' => '700'),
                // ── Diseño — Botón ────────────────────────────
                'rmStyle'          => array('type' => 'string',  'default' => 'link'),
                'rmBg'             => array('type' => 'string',  'default' => ''),
                'rmColor'          => array('type' => 'string',  'default' => ''),
                'rmRadius'         => array('type' => 'number',  'default' => 6),
            ),
        ));
    }

    // ── CSS vars ────────────────────────────────────────────────────
    private function build_css_vars($attrs) {
        $shadow_map = array(
            'none' => 'none',
            'sm'   => '0 1px 6px rgba(0,0,0,.08)',
            'md'   => '0 4px 16px rgba(0,0,0,.13)',
            'lg'   => '0 8px 28px rgba(0,0,0,.18)',
            'xl'   => '0 20px 48px rgba(0,0,0,.24)',
        );
        $allowed_ratios = array('16/9', '4/3', '3/2', '1/1', '21/9');

        $gap     = max(0, intval($attrs['gap']       ?? 20));
        $radius  = max(0, intval($attrs['cardRadius'] ?? 10));
        $shadow  = sanitize_key($attrs['cardShadow']  ?? 'sm');
        $ov_op   = max(0, min(100, intval($attrs['overlayGradient'] ?? 85)));
        $ov_bg   = sanitize_hex_color($attrs['overlayCardBg'] ?? '') ?: '';
        $card_bg = sanitize_hex_color($attrs['cardBg']   ?? '') ?: '';
        $ratio   = in_array($attrs['imgRatio'] ?? '16/9', $allowed_ratios) ? $attrs['imgRatio'] : '16/9';
        $cat_bg  = sanitize_hex_color($attrs['catBg']    ?? '') ?: '';
        $cat_col = sanitize_hex_color($attrs['catColor'] ?? '') ?: '';
        $cat_r   = max(0, intval($attrs['catRadius']  ?? 4));
        $t_sz    = max(0, intval($attrs['titleSize']   ?? 0));
        $t_wt    = in_array($attrs['titleWeight'] ?? '700', array('300','400','500','600','700','800','900'))
                   ? $attrs['titleWeight'] : '700';
        $rm_bg   = sanitize_hex_color($attrs['rmBg']    ?? '') ?: '';
        $rm_col  = sanitize_hex_color($attrs['rmColor'] ?? '') ?: '';
        $rm_r    = max(0, intval($attrs['rmRadius'] ?? 6));

        $v  = '--pltb-gap:'          . $gap . 'px;';
        $v .= '--pltb-radius:'       . $radius . 'px;';
        $v .= '--pltb-shadow:'       . ($shadow_map[$shadow] ?? $shadow_map['sm']) . ';';
        $v .= '--pltb-overlay-op:'   . round($ov_op / 100, 2) . ';';
        $v .= '--pltb-img-ratio:'    . $ratio . ';';
        $v .= '--pltb-cat-radius:'   . $cat_r . 'px;';
        $v .= '--pltb-title-weight:' . $t_wt . ';';
        $v .= '--pltb-rm-radius:'    . $rm_r . 'px;';

        if ($ov_bg)  $v .= '--pltb-overlay-card-bg:' . $ov_bg . ';';
        if ($card_bg) $v .= '--pltb-card-bg:'        . $card_bg . ';';
        if ($cat_bg)  $v .= '--pltb-cat-bg:'          . $cat_bg . ';';
        if ($cat_col) $v .= '--pltb-cat-color:'       . $cat_col . ';';
        if ($t_sz)    $v .= '--pltb-title-size:'      . $t_sz . 'px;';
        if ($rm_bg)   $v .= '--pltb-rm-bg:'           . $rm_bg . ';';
        if ($rm_col)  $v .= '--pltb-rm-color:'        . $rm_col . ';';

        return $v;
    }

    // ── Render principal ────────────────────────────────────────────
    public function render_block($attrs) {
        $layout         = sanitize_key($attrs['layout']        ?? 'editorial-grid');
        $card_style     = sanitize_key($attrs['cardStyle']     ?? 'overlay');
        $post_type      = sanitize_key($attrs['postType']      ?? 'post');
        $posts_per_page = max(1, min(24, intval($attrs['postsPerPage'] ?? 6)));
        $order_by       = sanitize_key($attrs['orderBy']       ?? 'date');
        $order          = ($attrs['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $excerpt_length = max(1, intval($attrs['excerptLength']  ?? 20));
        $banner_height  = max(100, intval($attrs['bannerHeight'] ?? 420));
        $carousel_per   = max(1, min(6, intval($attrs['carouselPerView']  ?? 3)));
        $carousel_auto  = !empty($attrs['carouselAutoplay']);
        $carousel_int   = max(1000, intval($attrs['carouselInterval'] ?? 4000));
        $read_more_text = esc_html($attrs['readMoreText'] ?? 'Ver más');
        $custom_metas   = (isset($attrs['customMetas']) && is_array($attrs['customMetas'])) ? $attrs['customMetas'] : array();

        $show = array(
            'image'         => (bool)($attrs['showImage']        ?? true),
            'title'         => (bool)($attrs['showTitle']        ?? true),
            'excerpt'       => (bool)($attrs['showExcerpt']      ?? false),
            'date'          => (bool)($attrs['showDate']         ?? true),
            'author'        => (bool)($attrs['showAuthor']       ?? false),
            'category'      => (bool)($attrs['showCategory']     ?? true),
            'tags'          => (bool)($attrs['showTags']         ?? false),
            'comment_count' => (bool)($attrs['showCommentCount'] ?? false),
            'read_more'     => (bool)($attrs['showReadMore']     ?? true),
        );

        $design = array(
            'rmStyle' => sanitize_key($attrs['rmStyle'] ?? 'link'),
        );

        $query_args = array(
            'post_type'           => $post_type,
            'posts_per_page'      => $posts_per_page,
            'orderby'             => $order_by,
            'order'               => $order,
            'post_status'         => 'publish',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        );

        if (!empty($attrs['categoryIds']) && is_array($attrs['categoryIds'])) {
            $cat_ids = array_filter(array_map('intval', $attrs['categoryIds']));
            if ($cat_ids) $query_args['category__in'] = $cat_ids;
        }

        $query = new WP_Query($query_args);

        if (!$query->have_posts()) {
            $wa = get_block_wrapper_attributes(array('class' => 'pltb-wrapper'));
            return '<div ' . $wa . '><p class="pltb-empty">No se encontraron entradas.</p></div>';
        }

        $post_ids = array();
        while ($query->have_posts()) {
            $query->the_post();
            $post_ids[] = get_the_ID();
        }
        wp_reset_postdata();

        $css_vars      = $this->build_css_vars($attrs);
        $wrapper_attrs = get_block_wrapper_attributes(array(
            'class' => 'pltb-wrapper pltb-layout-' . $layout,
            'style' => $css_vars,
        ));

        $html = '<div ' . $wrapper_attrs . '>';

        if ($layout === 'editorial-grid') {
            $html .= $this->render_editorial_grid($card_style, $post_ids, $show, $read_more_text, $excerpt_length, $custom_metas, $design);
        } elseif ($layout === 'banner') {
            $html .= $this->render_banner($card_style, $post_ids, $show, $read_more_text, $excerpt_length, $custom_metas, $banner_height, $design);
        } elseif ($layout === 'carousel') {
            $html .= $this->render_carousel($card_style, $post_ids, $show, $read_more_text, $excerpt_length, $custom_metas, $carousel_per, $carousel_auto, $carousel_int, $design);
        }

        $html .= '</div>';
        return $html;
    }

    // ── Layouts ─────────────────────────────────────────────────────
    private function render_editorial_grid($cs, $ids, $show, $rmt, $el, $cm, $design) {
        $h  = '<div class="pltb-editorial-grid">';
        $h .= '<div class="pltb-col pltb-col-main">';
        if (!empty($ids[0])) $h .= $this->render_card($ids[0], $cs, $show, $rmt, $el, $cm, 'large', $design);
        $h .= '</div>';
        $h .= '<div class="pltb-col pltb-col-secondary">';
        for ($i = 1; $i <= 2; $i++) {
            if (!empty($ids[$i])) $h .= $this->render_card($ids[$i], $cs, $show, $rmt, $el, $cm, 'medium', $design);
        }
        $h .= '</div>';
        $h .= '<div class="pltb-col pltb-col-tertiary">';
        for ($i = 3; $i <= 5; $i++) {
            if (!empty($ids[$i])) $h .= $this->render_card($ids[$i], $cs, $show, $rmt, $el, $cm, 'small', $design);
        }
        $h .= '</div></div>';
        return $h;
    }

    private function render_banner($cs, $ids, $show, $rmt, $el, $cm, $height, $design) {
        if (empty($ids)) return '';
        $h  = '<div class="pltb-banner" style="--pltb-banner-h:' . intval($height) . 'px">';
        $h .= $this->render_card($ids[0], $cs, $show, $rmt, $el, $cm, 'banner', $design);
        $h .= '</div>';
        return $h;
    }

    private function render_carousel($cs, $ids, $show, $rmt, $el, $cm, $per, $auto, $interval, $design) {
        $ap  = $auto ? intval($interval) : 0;
        $h   = '<div class="pltb-carousel" data-pltb-per-view="' . $per . '" data-pltb-autoplay="' . $ap . '">';
        $h  .= '<div class="pltb-carousel-track">';
        foreach ($ids as $id) {
            $h .= '<div class="pltb-carousel-slide">' . $this->render_card($id, $cs, $show, $rmt, $el, $cm, 'normal', $design) . '</div>';
        }
        $h .= '</div>';
        $h .= '<button class="pltb-carousel-btn pltb-carousel-prev" aria-label="Anterior"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" width="20" height="20"><polyline points="15 18 9 12 15 6"></polyline></svg></button>';
        $h .= '<button class="pltb-carousel-btn pltb-carousel-next" aria-label="Siguiente"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" width="20" height="20"><polyline points="9 18 15 12 9 6"></polyline></svg></button>';
        $h .= '<div class="pltb-carousel-dots"></div>';
        $h .= '</div>';
        return $h;
    }

    // ── Card ────────────────────────────────────────────────────────
    private function render_card($post_id, $card_style, $show, $read_more_text, $excerpt_length, $custom_metas, $size, $design) {
        $post = get_post($post_id);
        if (!$post) return '';

        $url       = get_permalink($post_id);
        $title     = get_the_title($post_id);
        $img_size  = ($size === 'large' || $size === 'banner') ? 'large' : ($size === 'medium' ? 'medium_large' : 'medium');
        $img_id    = get_post_thumbnail_id($post_id);
        $img_url   = $img_id ? wp_get_attachment_image_url($img_id, $img_size) : '';
        $date_fmt  = get_the_date(get_option('date_format'), $post_id);
        $date_iso  = get_the_date('c', $post_id);
        $author_id = (int) get_post_field('post_author', $post_id);
        $author    = get_the_author_meta('display_name', $author_id);
        $cats      = get_the_category($post_id);
        $tags      = get_the_tags($post_id);
        $excerpt   = wp_trim_words(
            get_post_field('post_excerpt', $post_id) ?: wp_strip_all_tags(get_post_field('post_content', $post_id)),
            $excerpt_length
        );
        $comment_count = intval($post->comment_count);
        $rm_class      = 'pltb-read-more pltb-rm-' . esc_attr($design['rmStyle']);

        $cls = 'pltb-card pltb-style-' . esc_attr($card_style) . ' pltb-size-' . esc_attr($size);
        $out = '<article class="' . $cls . '">';

        if ($card_style === 'overlay') {
            $out .= '<a href="' . esc_url($url) . '" class="pltb-card-link" aria-label="' . esc_attr($title) . '">';
            if ($show['image']) {
                $out .= '<div class="pltb-card-img">';
                $out .= $img_url
                    ? '<img src="' . esc_url($img_url) . '" alt="' . esc_attr($title) . '" loading="lazy">'
                    : '<div class="pltb-placeholder"><span>' . esc_html(mb_strtoupper(mb_substr($title, 0, 1))) . '</span></div>';
                $out .= '</div>';
            }
            $out .= '<div class="pltb-card-overlay">';
            if ($show['category'] && $cats) {
                $out .= '<div class="pltb-cats">';
                foreach (array_slice($cats, 0, 2) as $cat) {
                    $out .= '<span class="pltb-cat">' . esc_html($cat->name) . '</span>';
                }
                $out .= '</div>';
            }
            if ($show['tags'] && $tags) {
                $out .= '<div class="pltb-tags">';
                foreach (array_slice($tags, 0, 2) as $tag) {
                    $out .= '<span class="pltb-tag">#' . esc_html($tag->name) . '</span>';
                }
                $out .= '</div>';
            }
            if ($show['title'])   $out .= '<h3 class="pltb-title">' . esc_html($title) . '</h3>';
            if ($show['excerpt'] && $excerpt) $out .= '<p class="pltb-excerpt">' . esc_html($excerpt) . '</p>';
            $meta = array();
            if ($show['date'])          $meta[] = '<time class="pltb-date" datetime="' . esc_attr($date_iso) . '">' . esc_html($date_fmt) . '</time>';
            if ($show['author'])        $meta[] = '<span class="pltb-author">' . esc_html($author) . '</span>';
            if ($show['comment_count']) $meta[] = '<span class="pltb-comments">' . $comment_count . ' comentarios</span>';
            if ($meta) $out .= '<div class="pltb-meta">' . implode('<span class="pltb-sep"> · </span>', $meta) . '</div>';
            $out .= '</div></a>';

        } else {
            if ($show['image']) {
                $out .= '<a href="' . esc_url($url) . '" class="pltb-card-img-wrap" tabindex="-1" aria-hidden="true"><div class="pltb-card-img">';
                $out .= $img_url
                    ? '<img src="' . esc_url($img_url) . '" alt="' . esc_attr($title) . '" loading="lazy">'
                    : '<div class="pltb-placeholder"><span>' . esc_html(mb_strtoupper(mb_substr($title, 0, 1))) . '</span></div>';
                $out .= '</div></a>';
            }
            $out .= '<div class="pltb-card-body">';
            if ($show['category'] && $cats) {
                $out .= '<div class="pltb-cats">';
                foreach (array_slice($cats, 0, 2) as $cat) {
                    $out .= '<a class="pltb-cat" href="' . esc_url(get_category_link($cat->term_id)) . '">' . esc_html($cat->name) . '</a>';
                }
                $out .= '</div>';
            }
            if ($show['title']) $out .= '<h3 class="pltb-title"><a href="' . esc_url($url) . '">' . esc_html($title) . '</a></h3>';
            $meta = array();
            if ($show['date'])          $meta[] = '<time class="pltb-date" datetime="' . esc_attr($date_iso) . '">' . esc_html($date_fmt) . '</time>';
            if ($show['author'])        $meta[] = '<span class="pltb-author">Por ' . esc_html($author) . '</span>';
            if ($show['comment_count']) $meta[] = '<span class="pltb-comments">' . $comment_count . ' comentarios</span>';
            if ($meta) $out .= '<div class="pltb-meta">' . implode('<span class="pltb-sep"> · </span>', $meta) . '</div>';
            if ($show['excerpt'] && $excerpt) $out .= '<p class="pltb-excerpt">' . esc_html($excerpt) . '</p>';
            if ($show['tags'] && $tags) {
                $out .= '<div class="pltb-tags">';
                foreach (array_slice($tags, 0, 3) as $tag) {
                    $out .= '<a class="pltb-tag" href="' . esc_url(get_tag_link($tag->term_id)) . '">#' . esc_html($tag->name) . '</a>';
                }
                $out .= '</div>';
            }
            foreach ($custom_metas as $cm) {
                if (empty($cm['key'])) continue;
                $val = get_post_meta($post_id, sanitize_key($cm['key']), true);
                if ($val) {
                    $lbl = !empty($cm['label']) ? esc_html($cm['label']) : esc_html($cm['key']);
                    $out .= '<div class="pltb-custom-meta"><b class="pltb-cm-label">' . $lbl . '</b> ' . esc_html($val) . '</div>';
                }
            }
            if ($show['read_more']) {
                $out .= '<a class="' . $rm_class . '" href="' . esc_url($url) . '">' . esc_html($read_more_text);
                if ($design['rmStyle'] === 'link') {
                    $out .= ' <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" width="13" height="13"><path d="M5 12h14M12 5l7 7-7 7"/></svg>';
                }
                $out .= '</a>';
            }
            $out .= '</div>';
        }

        $out .= '</article>';
        return $out;
    }

    // ── Assets ──────────────────────────────────────────────────────
    public function enqueue_editor_assets() {
        wp_enqueue_script(
            'tulbrand-postlist-tb-editor',
            TULBRAND_PLUGIN_URL . 'assets/postlist-tb-editor.js',
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data'),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/postlist-tb-editor.js'),
            true
        );
        wp_enqueue_style(
            'tulbrand-postlist-tb-editor-css',
            TULBRAND_PLUGIN_URL . 'assets/postlist-tb-editor.css',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/postlist-tb-editor.css')
        );
    }

    public function enqueue_block_assets() {
        wp_enqueue_style(
            'tulbrand-postlist-tb-frontend-css',
            TULBRAND_PLUGIN_URL . 'assets/postlist-tb-frontend.css',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/postlist-tb-frontend.css')
        );
    }

    public function enqueue_frontend_assets() {
        wp_enqueue_script(
            'tulbrand-postlist-tb-frontend',
            TULBRAND_PLUGIN_URL . 'assets/postlist-tb-frontend.js',
            array(),
            filemtime(TULBRAND_PLUGIN_DIR . 'assets/postlist-tb-frontend.js'),
            true
        );
    }
}

TulBrand_PostList::get_instance();
