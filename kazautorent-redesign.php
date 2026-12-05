<?php
/**
 * Plugin Name: KazAutoRent Redesign
 * Description: Интерфейс аренды для каталога KazAutoRent на WooCommerce.
 * Version: 1.1.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: KazAutoRent
 */

defined('ABSPATH') || exit;

define('KAR_DIR', plugin_dir_path(__FILE__));
define('KAR_URL', plugin_dir_url(__FILE__));
define('KAR_VERSION', '1.1.0');

require KAR_DIR . 'fleet.php';
require KAR_DIR . 'render.php';
require KAR_DIR . 'showroom.php';
require KAR_DIR . 'showroom-admin.php';

add_filter('template_include', static function ($template) {
    return kar_view() ? KAR_DIR . 'views/layout.php' : $template;
}, 99);

add_action('wp_enqueue_scripts', static function () {
    if (!kar_view()) {
        return;
    }
    wp_enqueue_style('kar-front', KAR_URL . 'assets/front.css', [], KAR_VERSION);
    wp_enqueue_script('kar-front', KAR_URL . 'assets/front.js', [], KAR_VERSION, true);
    if (kar_view() === 'booking' || kar_view() === 'product') {
        wp_enqueue_script('kar-reservation', KAR_URL . 'assets/reservation.js', ['kar-front'], KAR_VERSION, true);
        wp_localize_script('kar-reservation', 'karReservation', ['endpoint' => rest_url('kazautorent/v1/quote')]);
    }
}, 50);

add_action('wp_enqueue_scripts', static function () {
    if (!kar_view()) {
        return;
    }
    // The old theme's assets assume markup that this frontend replaces.
    foreach ([wp_styles(), wp_scripts()] as $registry) {
        foreach ($registry->queue as $handle) {
            $source = (string) ($registry->registered[$handle]->src ?? '');
            if (preg_match('~/themes/autozone(?:-child)?/~i', $source) || preg_match('/^autozone(?:[-_]|$)/i', $handle)) {
                $registry->dequeue($handle);
            }
        }
    }
}, PHP_INT_MAX);

add_filter('document_title_parts', static function ($parts) {
    $titles = ['booking' => 'Заявка на аренду', 'saved' => 'Избранное', 'compare' => 'Сравнение автомобилей', 'privacy' => 'Обработка данных', 'showroom' => 'Виртуальный автосалон'];
    if (isset($titles[kar_view()])) {
        $parts['title'] = $titles[kar_view()];
    }
    return $parts;
});

add_filter('wp_robots', static function ($directives) {
    if (kar_should_noindex()) {
        unset($directives['index']);
        $directives['noindex'] = true;
    }
    return $directives;
});

add_filter('wpseo_robots_array', static function ($directives) {
    if (kar_should_noindex()) {
        $directives['index'] = 'noindex';
    }
    return $directives;
});

add_action('wp_head', static function () {
    $view = kar_view();
    if (!$view || defined('WPSEO_VERSION') || is_404() || kar_should_noindex()) {
        return;
    }
    $description = is_singular() ? wp_strip_all_tags(get_the_excerpt(get_queried_object_id())) : '';
    $description = $description ?: 'Аренда автомобилей в Алматы, Астане и Таразе. Автопарк, условия аренды и заявка менеджеру.';
    $description = wp_trim_words($description, 26, '…');
    $url = $view === 'showroom' ? kar3d_showroom_url() : (is_singular() ? get_permalink() : (is_tax() ? get_term_link(get_queried_object()) : get_pagenum_link()));
    if (is_wp_error($url)) {
        $url = home_url('/');
    }
    $image = is_singular() ? get_the_post_thumbnail_url(get_queried_object_id(), 'large') : '';
    echo '<meta name="description" content="' . esc_attr($description) . '">' . PHP_EOL;
    echo '<meta property="og:title" content="' . esc_attr(wp_get_document_title()) . '">' . PHP_EOL;
    echo '<meta property="og:description" content="' . esc_attr($description) . '">' . PHP_EOL;
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . PHP_EOL;
    echo '<meta property="og:image" content="' . esc_url($image ?: KAR_URL . 'assets/hero.webp') . '">' . PHP_EOL;
    if (!is_singular()) {
        echo '<link rel="canonical" href="' . esc_url(kar_catalog_canonical(strtok($url, '?'))) . '">' . PHP_EOL;
    }
}, 5);

add_filter('redirect_canonical', static function ($redirect) {
    if (is_front_page() && in_array(kar_param('kar_view'), ['booking', 'saved', 'compare', 'privacy', 'showroom'], true)) {
        return false;
    }
    return $redirect;
});

add_action('rest_api_init', static function () {
    register_rest_route('kazautorent/v1', '/quote', [
        'methods' => WP_REST_Server::READABLE,
        'permission_callback' => '__return_true',
        'args' => [
            'car' => ['type' => 'integer', 'minimum' => 1, 'required' => true],
            'start' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'required' => true],
            'end' => ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'required' => true],
            'pickup' => ['type' => 'string', 'enum' => ['office', 'delivery'], 'default' => 'office'],
        ],
        'callback' => 'kar_rest_quote',
    ]);
});


function kar_should_noindex() {
    $view = kar_view();
    if (in_array($view, ['saved', 'booking', 'compare', 'search', 'privacy'], true)) {
        return true;
    }
    if ($view === 'catalog') {
        foreach (array_merge(array_keys(kar_filter_labels()), ['q', 'max', 'sort']) as $field) {
            if (kar_param('kar_' . $field) !== '') {
                return true;
            }
        }
        return kar_param('orderby') !== '';
    }
    return false;
}

function kar_catalog_canonical($url) {
    $page = absint(kar_param('kar_page'));
    return $url && kar_view() === 'catalog' && $page > 1 && !kar_should_noindex() ? add_query_arg('kar_page', $page, $url) : $url;
}

add_filter('wpseo_canonical', 'kar_catalog_canonical', 99);

