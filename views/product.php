<?php
defined('ABSPATH') || exit;
$car = wc_get_product(get_queried_object_id());
$row = kar_record($car);
$id = $row['id'];
$city = kar_cities()[$row['city']];
$images = array_values(array_filter(array_unique(array_merge([$car->get_image_id()], $car->get_gallery_image_ids()))));
$tariffs = kar_tariffs($car);
$start = kar_param('start');
$end = kar_param('end');
$book = kar_aux('booking', array_filter(['city' => $row['city'], 'car' => $id, 'start' => kar_day($start) ? $start : '', 'end' => kar_day($end) ? $end : '']));
$specs = kar_specs($car);
foreach (['Класс' => 'class', 'Кузов' => 'body', 'Коробка передач' => 'gear'] as $label => $key) {
    if ($row[$key] !== '' && !isset($specs[$label])) {
        $specs[$label] = $row[$key];
    }
}
$gear_reference = kar_transmission_reference($car);
$features = $car->get_short_description();
$description = $car->get_description();
WC()->structured_data->generate_product_data($car);
$model = kar3d_product_model($id);
?>
<div class="kar-wrap kar-product">
    <nav class="kar-crumb" aria-label="Путь к странице"><a href="<?php echo esc_url(home_url('/')); ?>">Главная</a><span aria-hidden="true">/</span><a href="<?php echo esc_url(kar_catalog_url()); ?>">Автопарк</a><span aria-hidden="true">/</span><a href="<?php echo esc_url(kar_city_url($row['city'])); ?>"><?php echo esc_html($city['name']); ?></a></nav>
    <div class="kar-product-head"><div><p class="kar-kicker"><?php echo esc_html($city['name'] . ($row['year'] ? ' · ' . $row['year'] : '')); ?></p><h1><?php echo esc_html($row['title']); ?></h1></div><div class="kar-product-pick"><?php kar_selection_buttons($id); ?></div></div>
    <?php if ($model) : ?>
        <details class="kar-product-3d">
            <summary>3D-обзор</summary>
            <div class="kar-showroom-body"><?php kar3d_viewer('product', 'vehicle-' . $id, $model['poster']); ?></div>
        </details>
    <?php endif; ?>
    <div class="kar-product-layout">
        <div>
            <?php if ($images) : ?>
                <section class="kar-gallery" aria-label="Фотогалерея" data-gallery>
                    <a class="kar-gallery-main" href="<?php echo esc_url(wp_get_attachment_image_url($images[0], 'full')); ?>" target="_blank" rel="noopener" data-gallery-open aria-label="Открыть фотографию на весь экран">
                        <?php echo wp_get_attachment_image($images[0], 'large', false, ['loading' => 'eager', 'fetchpriority' => 'high', 'alt' => $row['title'], 'sizes' => '(min-width: 1000px) 57vw, 95vw', 'data-gallery-photo' => '']); ?>
                        <span class="kar-gallery-zoom" aria-hidden="true">⛶</span>
                    </a>
                    <div class="kar-thumbs" <?php if (count($images) < 2) { echo 'hidden'; } ?>>
                        <?php foreach ($images as $i => $image) : ?>
                            <a class="kar-thumb" href="<?php echo esc_url(wp_get_attachment_image_url($image, 'full')); ?>" data-thumb data-large="<?php echo esc_url(wp_get_attachment_image_url($image, 'large')); ?>" aria-label="<?php echo esc_attr('Фотография ' . ($i + 1)); ?>"<?php if (!$i) : ?> aria-current="true"<?php endif; ?>>
                                <?php echo wp_get_attachment_image($image, 'thumbnail', false, ['loading' => 'lazy', 'alt' => '']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <dialog class="kar-gallery-dialog" aria-label="Фотографии автомобиля">
                        <button class="kar-icon kar-gallery-close" type="button" aria-label="Закрыть" data-gallery-close>×</button>
                        <?php if (count($images) > 1) : ?><button class="kar-icon kar-gallery-prev" type="button" aria-label="Предыдущая фотография" data-gallery-delta="-1">‹</button><?php endif; ?>
                        <img alt="<?php echo esc_attr($row['title']); ?>" data-gallery-full>
                        <?php if (count($images) > 1) : ?><button class="kar-icon kar-gallery-next" type="button" aria-label="Следующая фотография" data-gallery-delta="1">›</button><?php endif; ?>
                        <span class="kar-gallery-index" aria-live="polite"></span>
                    </dialog>
                </section>
            <?php else : ?><div class="kar-gallery-main"><?php echo $car->get_image('large', ['alt' => $row['title']]); ?></div><?php endif; ?>

            <?php if ($specs) : ?>
                <section class="kar-product-section">
                    <h2>Характеристики</h2>
                    <dl class="kar-specs"><?php foreach ($specs as $label => $value) : ?><div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd></div><?php endforeach; ?></dl>
                    <?php if ($gear_reference && ($specs['Коробка передач'] ?? '') === $gear_reference[0]) : ?><a class="kar-text-link" href="<?php echo esc_url($gear_reference[1]); ?>" rel="noopener noreferrer">Данные производителя о трансмиссии</a><?php endif; ?>
                </section>
            <?php endif; ?>
            <?php if ($features || $description) : ?>
                <section class="kar-product-section kar-prose"><h2>Об автомобиле</h2><?php echo wp_kses_post(wpautop($features)); ?><?php if ($description !== $features) { echo wp_kses_post(wpautop($description)); } ?></section>
            <?php endif; ?>
            <section class="kar-product-section" id="kar-rates">
                <h2>Тарифы</h2>
                <?php if ($tariffs) : ?>
                    <table class="kar-tariffs"><thead><tr><th scope="col">Сутки аренды</th><th scope="col">Цена за сутки</th></tr></thead><tbody>
                        <?php foreach ($tariffs as $tier) : ?><tr><th scope="row"><?php echo esc_html((string) $tier['min'] . ($tier['min'] === $tier['max'] ? '' : '–' . $tier['max'])); ?></th><td><?php echo esc_html(kar_money($tier['price'])); ?></td></tr><?php endforeach; ?>
                    </tbody></table>
                    <p class="kar-muted">Если для срока опубликовано несколько разных ставок или ставка отсутствует, стоимость уточнит менеджер.</p>
                <?php else : ?><p>Тариф можно уточнить у менеджера.</p><?php endif; ?>
            </section>
            <section class="kar-product-section">
                <h2>Получение и залог</h2>
                <p><?php echo esc_html($city['name'] . ', ' . $city['address']); ?>. Доставку или возврат по адресу можно согласовать с менеджером за дополнительную плату.</p>
                <p>Размер возвратного залога соответствует суточной стоимости выбранного автомобиля. Возврат предусмотрен через 7 рабочих дней после проверки на штрафы.</p>
                <a class="kar-text-link" href="<?php echo esc_url(kar_terms_url()); ?>">Все условия аренды</a>
            </section>
        </div>
        <aside>
            <section class="kar-calculator">
                <p class="kar-kicker">Стоимость аренды</p>
                <h2><?php echo $row['price'] === null ? 'По запросу' : 'от ' . esc_html(kar_money($row['price'])); ?></h2>
                <?php if ($row['price'] !== null) : ?><p class="kar-muted">за сутки по минимальному тарифу</p><?php endif; ?>
                <form data-calculator data-date-range data-car-id="<?php echo esc_attr((string) $id); ?>" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                    <input type="hidden" name="kar_view" value="booking">
                    <input type="hidden" name="city" value="<?php echo esc_attr($row['city']); ?>">
                    <input type="hidden" name="car" value="<?php echo esc_attr((string) $id); ?>">
                    <?php kar_date_fields('calc', $start, $end); ?>
                    <label>Способ получения<select name="pickup"><option value="office">Самовывоз</option><option value="delivery">Доставка по адресу</option></select></label>
                    <button class="kar-button kar-button-outline kar-full">Рассчитать стоимость</button>
                    <p class="kar-form-status" role="status" hidden></p>
                    <?php kar_quote_markup(); ?>
                </form>
                <a href="<?php echo esc_url($book); ?>" class="kar-button kar-button-dark kar-full" data-start-booking>Оставить заявку</a>
                <a class="kar-text-link kar-calculator-phone" href="tel:+<?php echo esc_attr($city['rental']); ?>"><?php echo esc_html(kar_phone($city['rental'])); ?></a>
            </section>
        </aside>
    </div>
</div>
<?php
$related = array_filter(kar_fleet(), static fn($other) => $other['id'] !== $id && $other['city'] === $row['city']);
usort($related, static function ($a, $b) use ($row) {
    $score = static fn($other) => 4 * (int) ($other['brand'] === $row['brand']) + 2 * (int) ($row['body'] && $other['body'] === $row['body']) + (int) ($other['engine'] === $row['engine']);
    return $score($b) <=> $score($a) ?: $b['id'] <=> $a['id'];
});
if ($related) :
?>
<section class="kar-section kar-related"><div class="kar-wrap"><div class="kar-section-head"><h2>Похожие автомобили</h2><a class="kar-text-link" href="<?php echo esc_url(kar_city_url($row['city'])); ?>">Автопарк города</a></div><div class="kar-grid kar-grid-cars"><?php foreach (array_slice($related, 0, 3) as $other) { kar_card($other); } ?></div></div></section>
<?php endif; ?>
<div class="kar-mobile-book"><a href="<?php echo esc_url($book); ?>" class="kar-button kar-button-gold" data-start-booking>Оставить заявку</a></div>

