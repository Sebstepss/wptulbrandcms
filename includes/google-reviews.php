<?php
/**
 * Addon: Google Reviews
 * Bloque Gutenberg que muestra las reseñas de 5 estrellas de Google Places
 * en formato carrusel con diseño tipo tarjeta de Google.
 *
 * @package TulBrandCMS
 */

if (!defined('ABSPATH')) {
    exit;
}

class TulBrand_Google_Reviews {

    private static $instance = null;
    const CACHE_KEY    = 'tulbrand_google_reviews_cache_';
    const CACHE_EXPIRY = 12 * HOUR_IN_SECONDS; // 12 horas

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Registrar el bloque Gutenberg
        add_action('init', array($this, 'register_block'));

        // Assets del editor
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor_assets'));

        // Assets del frontend
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));

        // AJAX: obtener reseñas (usuarios logueados y no logueados)
        add_action('wp_ajax_tulbrand_get_reviews',        array($this, 'ajax_get_reviews'));
        add_action('wp_ajax_nopriv_tulbrand_get_reviews', array($this, 'ajax_get_reviews'));

        // AJAX: buscar Places para el selector en el editor
        add_action('wp_ajax_tulbrand_search_place', array($this, 'ajax_search_place'));

        // AJAX: limpiar caché de reseñas
        add_action('wp_ajax_tulbrand_clear_reviews_cache', array($this, 'ajax_clear_cache'));

        // REST API route para el editor (preview en tiempo real)
        add_action('rest_api_init', array($this, 'register_rest_routes'));
    }

    /* =========================================================
       REGISTRO DEL BLOQUE
    ========================================================= */

    public function register_block() {
        register_block_type('tulbrand/google-reviews', array(
            'editor_script'   => 'tulbrand-google-reviews-editor',
            'editor_style'    => 'tulbrand-google-reviews-editor',
            'style'           => 'tulbrand-google-reviews-frontend',
            'render_callback' => array($this, 'render_block'),
            'attributes'      => array(
                'placeId'       => array('type' => 'string',  'default' => ''),
                'placeName'     => array('type' => 'string',  'default' => ''),
                'placeRating'   => array('type' => 'number',  'default' => 0),
                'totalReviews'  => array('type' => 'number',  'default' => 0),
                'minRating'     => array('type' => 'number',  'default' => 5),
                'maxCards'      => array('type' => 'number',  'default' => 10),
                'showPhotos'    => array('type' => 'boolean', 'default' => true),
                'showDate'      => array('type' => 'boolean', 'default' => true),
                'autoplay'      => array('type' => 'boolean', 'default' => true),
                'autoplayDelay' => array('type' => 'number',  'default' => 4000),
                'accentColor'   => array('type' => 'string',  'default' => '#F5A623'),
                'cardBg'        => array('type' => 'string',  'default' => '#ffffff'),
                'textColor'     => array('type' => 'string',  'default' => '#222222'),
                'showSummary'   => array('type' => 'boolean', 'default' => true),
            ),
        ));
    }

    /* =========================================================
       ASSETS
    ========================================================= */

    public function enqueue_editor_assets() {
        wp_enqueue_script(
            'tulbrand-google-reviews-editor',
            TULBRAND_PLUGIN_URL . 'assets/google-reviews-editor.js',
            array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-api-fetch'),
            TULBRAND_VERSION,
            true
        );

        wp_localize_script('tulbrand-google-reviews-editor', 'tblGoogleReviews', array(
            'apiKey'   => get_option('tulbrand_google_places_api_key', ''),
            'ajaxUrl'  => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('tulbrand_reviews_nonce'),
            'restUrl'  => rest_url('tulbrand/v1/'),
        ));

        wp_enqueue_style(
            'tulbrand-google-reviews-editor',
            TULBRAND_PLUGIN_URL . 'assets/google-reviews-editor.css',
            array(),
            TULBRAND_VERSION
        );
    }

    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'tulbrand-google-reviews-frontend',
            TULBRAND_PLUGIN_URL . 'assets/google-reviews-frontend.css',
            array(),
            TULBRAND_VERSION
        );
        wp_enqueue_script(
            'tulbrand-google-reviews-frontend',
            TULBRAND_PLUGIN_URL . 'assets/google-reviews-frontend.js',
            array(),
            TULBRAND_VERSION,
            true
        );
    }

    /* =========================================================
       REST API
    ========================================================= */

    public function register_rest_routes() {
        register_rest_route('tulbrand/v1', '/reviews', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'rest_get_reviews'),
            'permission_callback' => function () {
                return current_user_can('edit_posts');
            },
            'args' => array(
                'place_id'   => array('required' => true, 'type' => 'string'),
                'min_rating' => array('required' => false, 'type' => 'integer', 'default' => 5),
                'max_cards'  => array('required' => false, 'type' => 'integer', 'default' => 10),
            ),
        ));

        register_rest_route('tulbrand/v1', '/search-place', array(
            'methods'             => 'GET',
            'callback'            => array($this, 'rest_search_place'),
            'permission_callback' => function () {
                return current_user_can('edit_posts');
            },
            'args' => array(
                'query' => array('required' => true, 'type' => 'string'),
            ),
        ));
    }

    public function rest_get_reviews($request) {
        $place_id   = sanitize_text_field($request->get_param('place_id'));
        $min_rating = intval($request->get_param('min_rating'));
        $max_cards  = intval($request->get_param('max_cards'));

        $reviews = $this->fetch_reviews($place_id, $min_rating, $max_cards);

        if (is_wp_error($reviews)) {
            return new WP_REST_Response(array('error' => $reviews->get_error_message()), 400);
        }

        return new WP_REST_Response($reviews, 200);
    }

    public function rest_search_place($request) {
        $query  = sanitize_text_field($request->get_param('query'));
        $result = $this->search_place($query);

        if (is_wp_error($result)) {
            return new WP_REST_Response(array('error' => $result->get_error_message()), 400);
        }

        return new WP_REST_Response($result, 200);
    }

    /* =========================================================
       AJAX HANDLERS
    ========================================================= */

    public function ajax_get_reviews() {
        check_ajax_referer('tulbrand_reviews_nonce', 'nonce');

        $place_id   = sanitize_text_field($_POST['place_id']   ?? '');
        $min_rating = intval($_POST['min_rating']              ?? 5);
        $max_cards  = intval($_POST['max_cards']               ?? 10);

        if (empty($place_id)) {
            wp_send_json_error('place_id requerido');
        }

        $reviews = $this->fetch_reviews($place_id, $min_rating, $max_cards);

        if (is_wp_error($reviews)) {
            wp_send_json_error($reviews->get_error_message());
        }

        wp_send_json_success($reviews);
    }

    public function ajax_search_place() {
        check_ajax_referer('tulbrand_reviews_nonce', 'nonce');

        $query  = sanitize_text_field($_POST['query'] ?? '');
        $result = $this->search_place($query);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success($result);
    }

    public function ajax_clear_cache() {
        check_ajax_referer('tulbrand_reviews_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error('Sin permisos');
        }

        $place_id = sanitize_text_field($_POST['place_id'] ?? '');
        if ($place_id) {
            delete_transient(self::CACHE_KEY . md5($place_id));
        }

        wp_send_json_success('Caché eliminada');
    }

    /* =========================================================
       API HELPERS
    ========================================================= */

    /**
     * Obtiene las reseñas desde Google Places API (con caché en transient)
     */
    private function fetch_reviews($place_id, $min_rating = 5, $max_cards = 10) {
        $api_key = get_option('tulbrand_google_places_api_key', '');

        if (empty($api_key)) {
            return new WP_Error('no_api_key', 'API Key de Google Places no configurada. Ve a TulBrand CMS → Google Reviews para configurarla.');
        }

        $cache_key = self::CACHE_KEY . md5($place_id . $min_rating);
        $cached    = get_transient($cache_key);

        if ($cached !== false) {
            // Aplicar filtro de cantidad sobre caché
            $cached['reviews'] = array_slice($cached['reviews'], 0, $max_cards);
            return $cached;
        }

        // Llamada a Places Details API
        $url = add_query_arg(array(
            'place_id' => $place_id,
            'fields'   => 'name,rating,user_ratings_total,reviews,url',
            'language' => get_locale(),
            'key'      => $api_key,
        ), 'https://maps.googleapis.com/maps/api/place/details/json');

        $response = wp_remote_get($url, array('timeout' => 15));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (empty($body['result'])) {
            $status = $body['status'] ?? 'UNKNOWN';
            return new WP_Error('api_error', 'Error de Google Places API: ' . $status);
        }

        $result  = $body['result'];
        $reviews = $result['reviews'] ?? array();

        // Filtrar solo las reseñas con la calificación mínima
        $filtered = array_filter($reviews, function ($r) use ($min_rating) {
            return isset($r['rating']) && $r['rating'] >= $min_rating;
        });

        // Normalizar datos
        $normalized = array();
        foreach ($filtered as $r) {
            $normalized[] = array(
                'author_name'        => $r['author_name']        ?? 'Anónimo',
                'author_url'         => $r['author_url']         ?? '#',
                'profile_photo_url'  => $r['profile_photo_url']  ?? '',
                'rating'             => intval($r['rating']       ?? 5),
                'relative_time_description' => $r['relative_time_description'] ?? '',
                'text'               => $r['text']               ?? '',
                'time'               => $r['time']               ?? 0,
                'photos'             => $r['photos']             ?? array(),
                'author_badges'      => $r['author_badges']      ?? array(),
            );
        }

        $data = array(
            'place_name'   => $result['name']                ?? '',
            'rating'       => $result['rating']              ?? 0,
            'total'        => $result['user_ratings_total']  ?? 0,
            'maps_url'     => $result['url']                 ?? '#',
            'reviews'      => $normalized,
        );

        // Guardar en caché
        set_transient($cache_key, $data, self::CACHE_EXPIRY);

        // Recortar al máximo pedido
        $data['reviews'] = array_slice($data['reviews'], 0, $max_cards);

        return $data;
    }

    /**
     * Busca un lugar por nombre en Google Places Autocomplete
     */
    private function search_place($query) {
        $api_key = get_option('tulbrand_google_places_api_key', '');

        if (empty($api_key)) {
            return new WP_Error('no_api_key', 'API Key no configurada');
        }

        $url = add_query_arg(array(
            'input'    => urlencode($query),
            'types'    => 'establishment',
            'language' => 'es',
            'key'      => $api_key,
        ), 'https://maps.googleapis.com/maps/api/place/autocomplete/json');

        $response = wp_remote_get($url, array('timeout' => 10));

        if (is_wp_error($response)) {
            return $response;
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (empty($body['predictions'])) {
            return array('predictions' => array());
        }

        $predictions = array();
        foreach ($body['predictions'] as $p) {
            $predictions[] = array(
                'place_id'    => $p['place_id']    ?? '',
                'description' => $p['description'] ?? '',
            );
        }

        return array('predictions' => $predictions);
    }

    /* =========================================================
       RENDER DEL BLOQUE (SERVER-SIDE)
    ========================================================= */

    public function render_block($attributes) {
        $place_id     = sanitize_text_field($attributes['placeId']       ?? '');
        $min_rating   = intval($attributes['minRating']                  ?? 5);
        $max_cards    = intval($attributes['maxCards']                   ?? 10);
        $show_photos  = !empty($attributes['showPhotos']);
        $show_date    = !empty($attributes['showDate']);
        $autoplay     = !empty($attributes['autoplay']);
        $delay        = intval($attributes['autoplayDelay']              ?? 4000);
        $accent       = sanitize_hex_color($attributes['accentColor']    ?? '#F5A623');
        $card_bg      = sanitize_hex_color($attributes['cardBg']         ?? '#ffffff');
        $text_color   = sanitize_hex_color($attributes['textColor']      ?? '#222222');
        $place_name   = esc_html($attributes['placeName']                ?? '');
        $place_rating = floatval($attributes['placeRating']              ?? 0);
        $total        = intval($attributes['totalReviews']               ?? 0);
        $show_summary = !empty($attributes['showSummary']);

        if (empty($place_id)) {
            if (is_admin()) {
                return '<div style="padding:20px;background:#f8f9fa;border:2px dashed #dee2e6;border-radius:8px;text-align:center;color:#6c757d;">
                    <p>🌟 <strong>Google Reviews</strong>: Selecciona un lugar en el panel del bloque para mostrar reseñas.</p>
                </div>';
            }
            return '';
        }

        $data = $this->fetch_reviews($place_id, $min_rating, $max_cards);

        if (is_wp_error($data)) {
            if (current_user_can('manage_options')) {
                return '<div style="padding:15px;background:#fff3cd;border:1px solid #ffc107;border-radius:8px;color:#856404;">
                    ⚠️ ' . esc_html($data->get_error_message()) . '
                </div>';
            }
            return '';
        }

        $reviews     = $data['reviews']     ?? array();
        $place_name  = $place_name  ?: ($data['place_name']  ?? '');
        $place_rating = $place_rating ?: ($data['rating']     ?? 0);
        $total       = $total       ?: ($data['total']        ?? 0);
        $maps_url    = esc_url($data['maps_url'] ?? '#');

        if (empty($reviews)) {
            return '';
        }

        // Stars helper
        $stars_html = function ($rating) use ($accent) {
            $html = '';
            for ($i = 1; $i <= 5; $i++) {
                $fill = $i <= $rating ? $accent : '#ddd';
                $html .= '<svg width="16" height="16" viewBox="0 0 24 24" fill="' . esc_attr($fill) . '" xmlns="http://www.w3.org/2000/svg"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
            }
            return $html;
        };

        // Badge del autor (Local Guide, etc.)
        $badge_html = function ($badges) {
            if (empty($badges)) return '';
            $parts = array();
            foreach ($badges as $b) {
                if (!empty($b['localGuide'])) $parts[] = 'Local Guide';
                if (!empty($b['numReviews'])) $parts[] = number_format($b['numReviews']) . ' reseñas';
                if (!empty($b['numPhotos']))  $parts[] = number_format($b['numPhotos'])  . ' fotos';
            }
            return implode(' · ', $parts);
        };

        ob_start();
        ?>
        <div class="tbl-gr-wrapper"
             data-autoplay="<?php echo $autoplay ? 'true' : 'false'; ?>"
             data-delay="<?php echo esc_attr($delay); ?>"
             style="--tbl-accent:<?php echo esc_attr($accent); ?>;--tbl-card-bg:<?php echo esc_attr($card_bg); ?>;--tbl-text:<?php echo esc_attr($text_color); ?>;">

            <?php if ($show_summary && $place_rating > 0) : ?>
            <!-- SUMMARY BAR -->
            <div class="tbl-gr-summary">
                <a href="<?php echo $maps_url; ?>" target="_blank" rel="noopener" class="tbl-gr-summary-inner">
                    <!-- Logo Google -->
                    <div class="tbl-gr-google-logo">
                        <svg viewBox="0 0 272 92" xmlns="http://www.w3.org/2000/svg" aria-label="Google">
                            <path fill="#4285F4" d="M115.75 47.18c0 12.77-9.99 22.18-22.25 22.18s-22.25-9.41-22.25-22.18C71.25 34.32 81.24 25 93.5 25s22.25 9.32 22.25 22.18zm-9.74 0c0-7.98-5.79-13.44-12.51-13.44S80.99 39.2 80.99 47.18c0 7.9 5.79 13.44 12.51 13.44s12.51-5.55 12.51-13.44z"/>
                            <path fill="#EA4335" d="M163.75 47.18c0 12.77-9.99 22.18-22.25 22.18s-22.25-9.41-22.25-22.18c0-12.85 9.99-22.18 22.25-22.18s22.25 9.32 22.25 22.18zm-9.74 0c0-7.98-5.79-13.44-12.51-13.44s-12.51 5.46-12.51 13.44c0 7.9 5.79 13.44 12.51 13.44s12.51-5.55 12.51-13.44z"/>
                            <path fill="#FBBC05" d="M209.75 26.34v39.82c0 16.38-9.66 23.07-21.08 23.07-10.75 0-17.22-7.19-19.66-13.07l8.48-3.53c1.51 3.61 5.21 7.87 11.17 7.87 7.31 0 11.84-4.51 11.84-13v-3.19h-.34c-2.18 2.69-6.38 5.04-11.68 5.04-11.09 0-21.25-9.66-21.25-22.09 0-12.52 10.16-22.26 21.25-22.26 5.29 0 9.49 2.35 11.68 4.96h.34v-3.61h9.25zm-8.56 20.92c0-7.81-5.21-13.52-11.84-13.52-6.72 0-12.35 5.71-12.35 13.52 0 7.73 5.63 13.36 12.35 13.36 6.63 0 11.84-5.63 11.84-13.36z"/>
                            <path fill="#4285F4" d="M225 3v65h-9.5V3h9.5z"/>
                            <path fill="#34A853" d="M262.02 54.48l7.56 5.04c-2.44 3.61-8.32 9.83-18.48 9.83-12.6 0-22.01-9.74-22.01-22.18 0-13.19 9.49-22.18 20.92-22.18 11.51 0 17.14 9.16 18.98 14.11l1.01 2.52-29.65 12.28c2.27 4.45 5.8 6.72 10.75 6.72 4.96 0 8.4-2.44 10.92-6.14zm-23.27-7.98l19.82-8.23c-1.09-2.77-4.37-4.7-8.23-4.7-4.95 0-11.84 4.37-11.59 12.93z"/>
                            <path fill="#EA4335" d="M35.29 41.41V32h31.36c.31 1.64.47 3.58.47 5.68 0 7.06-1.93 15.79-8.15 22.01-6.05 6.3-13.78 9.66-24.02 9.66C16.32 69.35.36 53.89.36 35.29.36 16.69 16.32 1.23 34.95 1.23c10.5 0 17.98 4.12 23.6 9.49l-6.64 6.64c-4.03-3.78-9.49-6.72-16.97-6.72-13.86 0-24.7 11.17-24.7 25.03 0 13.86 10.84 25.03 24.7 25.03 8.99 0 14.11-3.61 17.39-6.89 2.66-2.66 4.41-6.46 5.1-11.65l-22.14.25z"/>
                        </svg>
                    </div>
                    <div class="tbl-gr-summary-rating">
                        <span class="tbl-gr-big-rating"><?php echo number_format($place_rating, 1); ?></span>
                        <div class="tbl-gr-sum-stars"><?php echo $stars_html($place_rating); ?></div>
                        <span class="tbl-gr-sum-count"><?php echo number_format($total); ?> reseñas</span>
                    </div>
                    <div class="tbl-gr-summary-name"><?php echo esc_html($place_name); ?></div>
                </a>
            </div>
            <?php endif; ?>

            <!-- CARRUSEL -->
            <div class="tbl-gr-carousel">
                <div class="tbl-gr-track">
                    <?php foreach ($reviews as $review) : ?>
                    <div class="tbl-gr-card">
                        <!-- Cabecera de la tarjeta -->
                        <div class="tbl-gr-card-header">
                            <div class="tbl-gr-avatar-wrap">
                                <?php if (!empty($review['profile_photo_url'])) : ?>
                                    <img class="tbl-gr-avatar"
                                         src="<?php echo esc_url($review['profile_photo_url']); ?>"
                                         alt="<?php echo esc_attr($review['author_name']); ?>"
                                         loading="lazy">
                                <?php else : ?>
                                    <div class="tbl-gr-avatar tbl-gr-avatar-fallback">
                                        <?php echo mb_substr($review['author_name'], 0, 1); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="tbl-gr-author-info">
                                <a href="<?php echo esc_url($review['author_url']); ?>" target="_blank" rel="noopener" class="tbl-gr-author-name">
                                    <?php echo esc_html($review['author_name']); ?>
                                </a>
                                <?php
                                $badge_str = $badge_html($review['author_badges'] ?? array());
                                if ($badge_str) : ?>
                                    <span class="tbl-gr-author-badges"><?php echo esc_html($badge_str); ?></span>
                                <?php endif; ?>
                            </div>
                            <!-- Menú de 3 puntos (decorativo) -->
                            <div class="tbl-gr-card-menu">
                                <svg viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                            </div>
                        </div>

                        <!-- Estrellas + fecha -->
                        <div class="tbl-gr-card-stars">
                            <?php echo $stars_html($review['rating']); ?>
                            <?php if ($show_date && !empty($review['relative_time_description'])) : ?>
                                <span class="tbl-gr-date"><?php echo esc_html($review['relative_time_description']); ?></span>
                            <?php endif; ?>
                        </div>

                        <!-- Texto de la reseña -->
                        <?php if (!empty($review['text'])) : ?>
                        <div class="tbl-gr-card-text">
                            <p class="tbl-gr-review-text" data-full="<?php echo esc_attr($review['text']); ?>">
                                <?php
                                $text = $review['text'];
                                if (mb_strlen($text) > 220) {
                                    echo esc_html(mb_substr($text, 0, 220));
                                    echo '… <button class="tbl-gr-read-more">Más</button>';
                                } else {
                                    echo esc_html($text);
                                }
                                ?>
                            </p>
                        </div>
                        <?php endif; ?>

                        <!-- Miniaturas de fotos de la reseña -->
                        <?php if ($show_photos && !empty($review['photos'])) : ?>
                        <div class="tbl-gr-card-photos">
                            <?php
                            $api_key = get_option('tulbrand_google_places_api_key', '');
                            $count   = 0;
                            foreach ($review['photos'] as $photo) :
                                if ($count >= 3) break;
                                $photo_ref = $photo['photo_reference'] ?? '';
                                if (empty($photo_ref)) continue;
                                $photo_url = 'https://maps.googleapis.com/maps/api/place/photo?maxwidth=300&photo_reference=' . urlencode($photo_ref) . '&key=' . $api_key;
                                ?>
                                <img class="tbl-gr-photo" src="<?php echo esc_url($photo_url); ?>" alt="Foto reseña" loading="lazy">
                                <?php
                                $count++;
                            endforeach;
                            ?>
                        </div>
                        <?php endif; ?>

                        <!-- Footer con logo Google -->
                        <div class="tbl-gr-card-footer">
                            <svg class="tbl-gr-google-g" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                            </svg>
                            <span class="tbl-gr-verified">Reseña de Google</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div><!-- .tbl-gr-track -->

                <!-- Flechas -->
                <button class="tbl-gr-arrow tbl-gr-prev" aria-label="Anterior">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <button class="tbl-gr-arrow tbl-gr-next" aria-label="Siguiente">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M9 18L15 12L9 6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>

                <!-- Dots -->
                <div class="tbl-gr-dots">
                    <?php for ($i = 0; $i < count($reviews); $i++) : ?>
                        <button class="tbl-gr-dot<?php echo $i === 0 ? ' active' : ''; ?>"
                                data-index="<?php echo $i; ?>"
                                aria-label="Reseña <?php echo $i + 1; ?>"></button>
                    <?php endfor; ?>
                </div>
            </div><!-- .tbl-gr-carousel -->
        </div><!-- .tbl-gr-wrapper -->
        <?php
        return ob_get_clean();
    }

    /* =========================================================
       PÁGINA DE CONFIGURACIÓN (llamada desde tulbrandcms.php)
    ========================================================= */

    public static function render_settings_tab() {
        $api_key       = get_option('tulbrand_google_places_api_key', '');
        $default_place = get_option('tulbrand_google_default_place_id', '');
        ?>
        <div id="tab-google-reviews" class="tulbrand-tab-content" style="display:none;">
            <table class="form-table">

                <tr valign="top">
                    <th scope="row">Google Places API Key</th>
                    <td>
                        <input type="text"
                               name="tulbrand_google_places_api_key"
                               id="tulbrand_google_places_api_key"
                               value="<?php echo esc_attr($api_key); ?>"
                               class="regular-text"
                               placeholder="AIzaSy..." />
                        <p class="description">
                            Necesitas una API Key de Google Cloud con los servicios
                            <strong>Places API</strong> y <strong>Maps JavaScript API</strong> habilitados.<br>
                            <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">→ Crear API Key en Google Cloud Console</a>
                        </p>
                        <?php if (empty($api_key)) : ?>
                            <p class="description" style="color:#b32d2e;margin-top:4px;">⚠️ Sin API Key el bloque no mostrará reseñas reales.</p>
                        <?php else : ?>
                            <p class="description" style="color:#1a7a1a;margin-top:4px;">✅ API Key configurada.</p>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Duración de caché</th>
                    <td>
                        <p class="description">Las reseñas se almacenan en caché durante <strong>12 horas</strong> para no consumir cuota de la API en exceso.</p>
                        <?php if (!empty($default_place)) : ?>
                        <button type="button"
                                class="button"
                                id="tbl-clear-reviews-cache"
                                data-place="<?php echo esc_attr($default_place); ?>">
                            🗑️ Limpiar caché de reseñas
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Cómo usar el bloque</th>
                    <td>
                        <ol style="margin:0;padding-left:18px;line-height:1.8;">
                            <li>Guarda tu API Key y recarga la página.</li>
                            <li>En el editor de páginas, añade el bloque <strong>"⭐ Google Reviews"</strong>.</li>
                            <li>En el panel lateral del bloque, busca el nombre de tu negocio en Google.</li>
                            <li>Selecciona el lugar y ajusta el número de reseñas, colores y animación.</li>
                            <li>El bloque muestra solo reseñas de <strong>5 estrellas</strong> (puedes bajar a 4 desde el panel).</li>
                        </ol>
                    </td>
                </tr>

            </table>

            <script>
            document.addEventListener('DOMContentLoaded', function () {
                var btn = document.getElementById('tbl-clear-reviews-cache');
                if (!btn) return;
                btn.addEventListener('click', function () {
                    btn.disabled = true;
                    btn.textContent = 'Limpiando…';
                    fetch(ajaxurl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({
                            action: 'tulbrand_clear_reviews_cache',
                            nonce:  '<?php echo wp_create_nonce("tulbrand_reviews_nonce"); ?>',
                            place_id: btn.dataset.place,
                        }),
                    })
                    .then(r => r.json())
                    .then(function () {
                        btn.textContent = '✅ Caché eliminada';
                        setTimeout(function () {
                            btn.disabled = false;
                            btn.textContent = '🗑️ Limpiar caché de reseñas';
                        }, 3000);
                    });
                });
            });
            </script>
        </div><!-- /#tab-google-reviews -->
        <?php
    }
}

// Inicializar el addon
TulBrand_Google_Reviews::get_instance();
