<?php
if (!defined('ABSPATH')) exit;

class TulBrand_DynamicContent {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('enqueue_block_editor_assets', array($this, 'enqueue_editor_assets'));
        add_filter('render_block', array($this, 'render_dynamic_content'), 10, 2);
    }

    public function enqueue_editor_assets() {
        $screen = get_current_screen();
        if (!$screen || !$screen->is_block_editor()) return;

        wp_enqueue_script(
            'tulbrand-dynamic-editor',
            TULBRAND_PLUGIN_URL . 'assets/dynamic-content-editor.js',
            array('wp-hooks', 'wp-compose', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-blocks'),
            TULBRAND_VERSION,
            true
        );
    }

    public function render_dynamic_content($block_content, $block) {
        $attrs = isset($block['attrs']) ? $block['attrs'] : array();
        if (empty($attrs['dynamicEnabled']) || empty($attrs['dynamicSource'])) {
            return $block_content;
        }

        $source = $attrs['dynamicSource'];
        $meta_key = isset($attrs['dynamicMetaKey']) ? $attrs['dynamicMetaKey'] : '';
        $replace_link = !empty($attrs['dynamicLink']);

        // Check if we are inside a query loop, otherwise use global post
        global $post;
        $current_post = $post;
        
        // In block themes, Gutenberg sets the post context automatically
        // But if there's block context for postId, use it
        $context = isset($block['context']) ? $block['context'] : array();
        if (!empty($context['postId'])) {
            $current_post = get_post($context['postId']);
        }

        if (!$current_post) return $block_content;

        $items = array();

        switch ($source) {
            case 'post_title':
                $items[] = array('value' => get_the_title($current_post), 'url' => get_permalink($current_post));
                break;
            case 'post_date':
                $items[] = array('value' => get_the_date('', $current_post), 'url' => get_permalink($current_post));
                break;
            case 'post_excerpt':
                $items[] = array('value' => get_the_excerpt($current_post), 'url' => get_permalink($current_post));
                break;
            case 'category_name':
                // For custom post types, get terms from the first available taxonomy
                $taxonomies = get_object_taxonomies($current_post->post_type);
                if (!empty($taxonomies)) {
                    foreach ($taxonomies as $tax) {
                        $p_terms = get_the_terms($current_post->ID, $tax);
                        if (!empty($p_terms) && !is_wp_error($p_terms)) {
                            foreach ($p_terms as $term) {
                                $items[] = array(
                                    'value' => $term->name,
                                    'url' => get_term_link($term)
                                );
                            }
                            break; // Stop at the first taxonomy that has terms
                        }
                    }
                }
                break;
            case 'post_meta':
                if (!empty($meta_key)) {
                    // Get all meta values for this key
                    $meta_values = get_post_meta($current_post->ID, $meta_key, false);
                    if (!empty($meta_values)) {
                        foreach ($meta_values as $val) {
                            if (is_array($val)) {
                                foreach ($val as $v) {
                                    if (is_scalar($v) && trim($v) !== '') {
                                        $url = (is_string($v) && filter_var($v, FILTER_VALIDATE_URL)) ? trim($v) : '';
                                        $items[] = array('value' => trim($v), 'url' => $url);
                                    }
                                }
                            } else if (is_string($val) && strpos($val, ',') !== false && !filter_var($val, FILTER_VALIDATE_URL)) {
                                $parts = explode(',', $val);
                                foreach ($parts as $p) {
                                    $p = trim($p);
                                    if ($p !== '') {
                                        $items[] = array('value' => $p, 'url' => '');
                                    }
                                }
                            } else if (is_scalar($val) && trim($val) !== '') {
                                $url = (is_string($val) && filter_var($val, FILTER_VALIDATE_URL)) ? trim($val) : '';
                                $items[] = array('value' => trim($val), 'url' => $url);
                            }
                        }
                    }
                }
                break;
        }

        if (empty($items)) {
            return $block_content; 
        }

        $output = '';

        foreach ($items as $item) {
            $value = $item['value'];
            $url = $item['url'];
            $content = $block_content;

            // Replace link if enabled and is a string
            if ($replace_link && !empty($url) && !is_wp_error($url)) {
                $content = preg_replace('/href="[^"]*"/', 'href="' . esc_url($url) . '"', $content);
            }

            // Replace the innermost text content (first non-empty text node)
            if (is_scalar($value)) {
                $content = preg_replace_callback('/>([^<]+)</', function($matches) use ($value) {
                    if (trim($matches[1]) !== '') {
                        return '>' . esc_html(strval($value)) . '<';
                    }
                    return $matches[0];
                }, $content, 1);
            }

            $output .= $content;
        }

        return $output;
    }
}

TulBrand_DynamicContent::get_instance();
