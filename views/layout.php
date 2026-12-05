<?php
defined('ABSPATH') || exit;
$view = kar_view();
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class('kar'); ?>>
<?php wp_body_open(); ?>
<a class="kar-skip" href="#kar-main">Перейти к содержимому</a>
<header class="kar-header">
    <div class="kar-wrap kar-header-inner">
        <?php kar_brand_mark(); ?>
        <nav class="kar-nav" aria-label="Основная навигация" id="kar-nav">
            <?php foreach (kar_nav() as [$label, $url, $active]) : ?>
                <a href="<?php echo esc_url($url); ?>"<?php if (in_array($view, $active, true)) : ?> aria-current="true"<?php endif; ?>><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="kar-header-actions">
            <?php kar_saved_links(); ?>
            <a class="kar-button kar-button-outline kar-header-book" href="<?php echo esc_url(kar_aux('booking')); ?>">Оставить заявку</a>
            <button type="button" class="kar-icon kar-menu" aria-label="Меню" aria-expanded="false" aria-controls="kar-nav"><span aria-hidden="true">☰</span></button>
        </div>
    </div>
</header>
<main id="kar-main" class="kar-main">
    <?php
    $templates = ['home', 'catalog', 'product', 'booking', 'contacts', 'terms', 'archive', 'editorial', 'search', 'missing', 'saved', 'compare', 'privacy', 'showroom'];
    if (in_array($view, $templates, true)) {
        $file = in_array($view, ['saved', 'compare'], true) ? 'selection' : $view;
        require KAR_DIR . 'views/' . $file . '.php';
    }
    ?>
</main>
<footer class="kar-footer">
    <div class="kar-wrap">
        <div class="kar-footer-grid">
            <div><?php kar_brand_mark(); ?><p>Аренда автомобилей в Казахстане</p><a href="mailto:info@kazautorent.kz">info@kazautorent.kz</a></div>
            <div><h2>Клиентам</h2><a href="<?php echo esc_url(kar_catalog_url()); ?>">Автопарк</a><a href="<?php echo esc_url(kar_terms_url()); ?>">Условия аренды</a><a href="<?php echo esc_url(home_url('/blog/')); ?>">Блог</a><a href="<?php echo esc_url(home_url('/reviews/')); ?>">Справочник</a></div>
            <?php foreach (kar_cities() as $slug => $city) : ?>
                <div><h2><?php echo esc_html($city['name']); ?></h2><a href="tel:+<?php echo esc_attr($city['phone']); ?>"><?php echo esc_html(kar_phone($city['phone'])); ?></a><p><?php echo esc_html($city['address']); ?></p><a href="<?php echo esc_url(kar_city_url($slug)); ?>">Автопарк города</a></div>
            <?php endforeach; ?>
        </div>
        <div class="kar-footer-base"><small>© <?php echo esc_html(wp_date('Y')); ?> KazAutoRent</small><a href="<?php echo esc_url(kar_privacy_url()); ?>"><?php echo get_privacy_policy_url() ? 'Политика конфиденциальности' : 'Обработка данных заявки'; ?></a><a href="https://www.instagram.com/kazautorent/" rel="noopener noreferrer">Instagram</a><a href="https://ru-ru.facebook.com/pg/kzrent/posts/" rel="noopener noreferrer">Facebook</a></div>
    </div>
</footer>
<div class="kar-toast" role="status" hidden></div>
<?php wp_footer(); ?>
</body>
</html>


