<?php
defined('ABSPATH') || exit;

const KAR3D_LIMIT = 12582912;

function kar3d_showroom_url() {
    return kar_aux('showroom');
}

function kar3d_hero_key() {
    $id = absint(get_option('kar3d_hero_product', 0));
    return $id && kar3d_product_model($id) ? 'vehicle-' . $id : 'crossover';
}

function kar3d_product_model($id) {
    $post = get_post($id);
    if (!$post || $post->post_type !== 'product' || $post->post_status !== 'publish' || post_password_required($post)) {
        return null;
    }
    $meta = get_post_meta($id, '_kar3d', true);
    if (!is_array($meta) || empty($meta['enabled']) || !in_array(get_post_mime_type($meta['attachment']), ['model/gltf-binary', 'model/gltf+json'], true)) {
        return null;
    }
    $file = wp_get_attachment_url($meta['attachment']);
    $car = wc_get_product($id);
    $city = kar_city($id);
    if (!$file || !$city || !$car || !$car->is_visible()) {
        return null;
    }
    $row = kar_record($car);
    $description = implode(' · ', array_filter([$row['year'], $row['engine'], $row['seats'] ? $row['seats'] . ' мест' : '']));
    $price = $row['price'] === null ? '' : 'от ' . kar_money($row['price']) . ' / сутки';
    $poster = wp_get_attachment_image_url($meta['poster'] ?: $car->get_image_id(), 'large');
    return [
        'file' => $file,
        'poster' => $poster ?: KAR_URL . 'assets/hero.webp',
        'name' => $car->get_name(),
        'description' => $description . ($description && $price ? ' · ' : '') . $price,
        'rotation' => $meta['rotation'],
        'scale' => $meta['scale'],
        'camera' => ['yaw' => $meta['yaw']],
        'source' => $meta['source'],
        'author' => $meta['author'],
        'license' => $meta['license'],
        'maxBytes' => KAR3D_LIMIT,
        'hotspots' => $meta['hotspots'],
        'clips' => $meta['clips'],
        'lampMaterials' => $meta['lamps'],
        'details' => get_permalink($id),
        'booking' => kar_aux('booking', ['city' => $city, 'car' => $id]),
    ];
}

function kar3d_config() {
    $bundled = json_decode(file_get_contents(KAR_DIR . 'assets/showroom-models.json'), true);
    foreach ($bundled['models'] as &$model) {
        $model['file'] = KAR_URL . 'assets/' . $model['file'];
        $model['poster'] = KAR_URL . 'assets/' . $model['poster'];
    }
    unset($model);
    $products = get_posts([
        'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1,
        'fields' => 'ids', 'meta_key' => '_kar3d', 'cache_results' => true,
    ]);
    foreach ($products as $id) {
        $model = kar3d_product_model($id);
        if ($model) {
            $key = 'vehicle-' . $id;
            $bundled['models'][$key] = $model;
            $bundled['vehicles'][$id] = $key;
            $bundled['order'][] = $key;
        }
    }
    $bundled['hero'] = kar3d_hero_key();
    return rest_ensure_response($bundled);
}

add_action('rest_api_init', static function () {
    register_rest_route('kazautorent/v1', '/showroom', [
        'methods' => WP_REST_Server::READABLE,
        'callback' => 'kar3d_config',
        'permission_callback' => '__return_true',
    ]);
});

add_action('wp_enqueue_scripts', static function () {
    $view = kar_view();
    if (!$view) {
        return;
    }
    wp_enqueue_style('kar-studio', KAR_URL . 'assets/showroom.css', ['kar-front'], KAR_VERSION);
    wp_enqueue_script_module('kar-motion', KAR_URL . 'assets/motion-lite.js', [], KAR_VERSION);
    if ($view === 'home' || $view === 'showroom' || $view === 'product' && kar3d_product_model(get_queried_object_id())) {
        wp_enqueue_script_module('kar-showroom', KAR_URL . 'assets/showroom.js', [], KAR_VERSION);
    }
}, 55);

add_filter('wpseo_canonical', static function ($url) {
    return kar_view() === 'showroom' ? kar3d_showroom_url() : $url;
}, 101);

add_filter('get_canonical_url', static function ($url) {
    return kar_view() === 'showroom' ? kar3d_showroom_url() : $url;
});

function kar3d_viewer($mode, $model, $poster = '') {
    $hero = $mode === 'hero';
    $story = $mode === 'story';
    $product = $mode === 'product';
    $full = !$hero && !$story;
    $style = $hero ? 'kar-hero-visual' : ($story ? 'kar-story-visual' : 'kar-view-shell');
    $poster = $poster ?: KAR_URL . 'assets/models/crossover.webp';
    ?>
    <div class="<?php echo esc_attr($style); ?>" data-kar-3d data-mode="<?php echo esc_attr($mode); ?>" data-model="<?php echo esc_attr($model); ?>" data-config="<?php echo esc_url(rest_url('kazautorent/v1/showroom')); ?>">
        <div class="kar-view-stage">
            <?php if ($hero) : ?><picture><source media="(max-width:680px)" srcset="<?php echo esc_url(KAR_URL . 'assets/hero-mobile.webp'); ?>"><?php endif; ?>
            <img class="kar-poster" data-poster src="<?php echo esc_url($poster); ?>" width="1280" height="800" alt="" <?php echo $hero ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
            <?php if ($hero) : ?></picture><?php endif; ?>
            <div class="kar-webgl" data-webgl role="region" aria-label="3D-обзор. Стрелки для вращения, плюс и минус для масштаба"></div>
            <?php if ($full) : ?>
                <?php foreach (['optics' => 'Оптика', 'wheel' => 'Колесо', 'cabin' => 'Салон'] as $point => $name) : ?>
                    <button class="kar-point" data-hotspot="<?php echo esc_attr($point); ?>" aria-label="<?php echo esc_attr($name); ?>" type="button" hidden>+</button>
                <?php endforeach; ?>
                <div class="kar-point-panel" data-point-panel hidden aria-live="polite"><strong></strong><p></p><button type="button" data-close-point aria-label="Закрыть">×</button></div>
            <?php endif; ?>
            <?php if (!$hero) : ?><div class="kar-view-dock"><button class="kar-view-chip" type="button" data-load-3d <?php if (!$product) echo 'hidden'; ?>>Включить 3D</button><p data-view-status role="status" hidden></p></div><?php endif; ?>
        </div>
        <?php if ($hero) : ?>
            <div class="kar-hero-shade"></div>
            <div class="kar-view-dock"><button class="kar-view-chip" type="button" data-load-3d hidden>Включить 3D</button><button class="kar-view-chip" type="button" data-auto data-needs-view disabled>Автовращение</button><p data-view-status role="status" hidden></p></div>
        <?php elseif ($story) : ?><div class="kar-story-progress" aria-hidden="true"></div>
        <?php else : ?>
            <aside class="kar-view-panel">
                <?php if (!$product) : ?><label class="kar-view-label">Экспонат<select data-select-model aria-label="Экспонат"></select></label><?php endif; ?>
                <h2 data-model-title><?php echo $product ? '3D-обзор' : 'Charcoal Crossover'; ?></h2>
                <p data-model-description><?php echo $product ? 'Включите 3D, чтобы рассмотреть автомобиль.' : 'Студийный концепт для интерактивного просмотра.'; ?></p>
                <div class="kar-view-buttons"><?php foreach (['studio'=>'¾','front'=>'Спереди','side'=>'Сбоку','rear'=>'Сзади'] as $key=>$label) : ?><button class="kar-view-control" type="button" data-camera="<?php echo esc_attr($key); ?>" data-needs-view disabled aria-pressed="<?php echo $key === 'studio' ? 'true' : 'false'; ?>"><?php echo esc_html($label); ?></button><?php endforeach; ?></div>
                <div class="kar-view-buttons">
                    <button class="kar-view-control" data-zoom="0.88" aria-label="Приблизить" type="button" data-needs-view disabled>+</button><button class="kar-view-control" data-zoom="1.13" aria-label="Отдалить" type="button" data-needs-view disabled>−</button>
                    <button class="kar-view-control" data-reset type="button" data-needs-view disabled>Сброс</button><button class="kar-view-control" data-fullscreen type="button">На весь экран</button><button class="kar-view-control" data-auto type="button" data-needs-view disabled>Автовращение</button>
                </div>
                <div class="kar-view-buttons"><?php foreach (['doors'=>'Двери','hood'=>'Капот','trunk'=>'Багажник','steering'=>'Колёса','lights'=>'Фары','interior'=>'Салон'] as $key=>$label) : ?><button class="kar-view-control" type="button" data-action="<?php echo esc_attr($key); ?>" hidden><?php echo esc_html($label); ?></button><?php endforeach; ?></div>
                <label class="kar-view-label">Качество графики<select data-quality aria-label="Качество графики"><option value="auto">Авто</option><option value="high">Высокое</option><option value="medium">Среднее</option><option value="low">Низкое</option><option value="photo">Фото</option></select></label>
                <a class="kar-view-credit" data-attribution hidden></a>
                <a class="kar-text-link" data-product-link href="<?php echo esc_url(kar_catalog_url()); ?>">Автомобили в аренду</a>
                <p><a class="kar-text-link" data-model-booking hidden>Оставить заявку</a></p>
            </aside>
        <?php endif; ?>
    </div>
    <?php
}

function kar3d_story() {
    $chapters = [
        ['Знакомство', 'Рассмотрите силуэт в мягком студийном свете.'],
        ['Вокруг кузова', 'Камера следует за прокруткой, открывая боковой ракурс.'],
        ['Внимание к деталям', 'Приблизьтесь к оптике и колёсам.'],
        ['Условия вашей поездки', 'В карточках машин есть характеристики, посуточные тарифы и калькулятор.'],
        ['Выберите автомобиль', 'Сравните предложения по городу, цене и классу.'],
    ];
    ?>
    <section class="kar-scroll-story" data-scroll-story aria-labelledby="kar-story-title">
        <div class="kar-wrap">
            <div class="kar-story-heading"><p class="kar-studio-kicker">Виртуальная студия</p><h2 id="kar-story-title">Ближе к деталям</h2></div>
            <div class="kar-story-grid">
                <?php kar3d_viewer('story', 'crossover'); ?>
                <div class="kar-story-text">
                    <?php foreach ($chapters as $index => [$title, $intro]) : ?>
                        <article class="kar-story-chapter" data-story-chapter><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($intro); ?></p>
                            <?php if ($index === 4) : ?><a class="kar-text-link" href="<?php echo esc_url(kar_catalog_url()); ?>">Перейти в автопарк</a><?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <?php
}
