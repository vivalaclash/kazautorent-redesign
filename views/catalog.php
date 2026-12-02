<?php
defined('ABSPATH') || exit;
$fleet = kar_fleet();
$cities = kar_cities();
$queried_city = is_product_category() ? get_queried_object()->slug : '';
$city = isset($cities[$queried_city]) ? $queried_city : kar_param('kar_city');
$city = isset($cities[$city]) ? $city : '';
$scope = $city ? array_filter($fleet, static fn($row) => $row['city'] === $city) : $fleet;
if ($queried_city && !$city) {
    $term = get_queried_object_id();
    $scope = array_filter($scope, static fn($row) => has_term($term, 'product_cat', $row['id']));
}
$filter_labels = kar_filter_labels();
$filters = ['city' => $city];
$current = [];
foreach ($filter_labels as $key => $label) {
    if ($key === 'city') {
        continue;
    }
    $value = kar_param('kar_' . $key);
    if ($value !== '' && isset(kar_options($key, $fleet)[$value])) {
        $filters[$key] = $value;
        $current['kar_' . $key] = $value;
    }
}
$sorts = ['popular' => 'Популярные', 'low' => 'Сначала дешевле', 'high' => 'Сначала дороже', 'new' => 'По новизне'];
$legacy_sort = ['price' => 'low', 'price-desc' => 'high', 'date' => 'new', 'popularity' => 'popular'];
$sort = kar_param('kar_sort', $legacy_sort[kar_param('orderby')] ?? 'popular');
$sort = isset($sorts[$sort]) ? $sort : 'popular';
if ($sort !== 'popular') {
    $current['kar_sort'] = $sort;
}
if ($city && !$queried_city) {
    $current['kar_city'] = $city;
}
$query = kar_param('kar_q');
$max = kar_param('kar_max');
$max = preg_match('/^\d{1,9}$/', $max) ? $max : '';
foreach (['kar_q' => $query, 'kar_max' => $max, 'start' => kar_param('start'), 'end' => kar_param('end')] as $name => $value) {
    if ($value !== '' && (!in_array($name, ['start', 'end'], true) || kar_day($value))) {
        $current[$name] = $value;
    }
}
$results = array_filter($scope, static function ($row) use ($filters, $query, $max) {
    if ($query !== '' && mb_stripos($row['title'] . ' ' . $row['brand'], $query) === false) {
        return false;
    }
    if ($max !== '' && ($row['price'] === null || $row['price'] > (int) $max)) {
        return false;
    }
    foreach ($filters as $key => $value) {
        if ($value !== '' && ($value === 'unknown' ? $row[$key] !== '' : (string) $row[$key] !== $value)) {
            return false;
        }
    }
    return true;
});
usort($results, static function ($a, $b) use ($sort) {
    switch ($sort) {
        case 'low':
            return ($a['price'] ?? INF) <=> ($b['price'] ?? INF) ?: $a['id'] <=> $b['id'];
        case 'high':
            return ($b['price'] ?? -INF) <=> ($a['price'] ?? -INF) ?: $a['id'] <=> $b['id'];
        case 'new':
            return (int) $b['year'] <=> (int) $a['year'] ?: $b['id'] <=> $a['id'];
        default:
            return [$b['featured'], $b['sales'], $b['id']] <=> [$a['featured'], $a['sales'], $a['id']];
    }
});
$base = $queried_city ? get_term_link(get_queried_object()) : kar_catalog_url();
$base = is_wp_error($base) ? kar_catalog_url() : $base;
$size = 18;
$pages = max(1, (int) ceil(count($results) / $size));
$page = max(1, min($pages, absint(kar_param('kar_page', (string) get_query_var('paged')))));
$visible = array_slice($results, ($page - 1) * $size, $size);
$title = $city ? 'Аренда авто в ' . $cities[$city]['where'] : ($queried_city ? single_term_title('', false) : 'Автопарк');
$intro = $city ? $cities[$city]['address'] . ' · ' . kar_phone($cities[$city]['rental']) : 'Автомобили в Алматы, Астане и Таразе. Подберите вариант для своей поездки.';
kar_page_heading($title, $intro);
?>
<section class="kar-wrap kar-section kar-catalog">
    <nav class="kar-pills kar-city-tabs" aria-label="Город">
        <?php $city_args = $current; unset($city_args['kar_city'], $city_args['kar_brand'], $city_args['kar_class'], $city_args['kar_body'], $city_args['kar_gear'], $city_args['kar_seats'], $city_args['kar_engine']); ?>
        <a href="<?php echo esc_url(add_query_arg($city_args, kar_catalog_url())); ?>"<?php if (!$city) : ?> aria-current="true"<?php endif; ?>>Все города</a>
        <?php foreach ($cities as $slug => $info) : ?>
            <a href="<?php echo esc_url(add_query_arg($city_args, kar_city_url($slug))); ?>"<?php if ($city === $slug) : ?> aria-current="true"<?php endif; ?>><?php echo esc_html($info['name']); ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="kar-catalog-layout">
        <aside>
            <details class="kar-filter-drawer" open>
                <summary>Фильтры</summary>
                <form action="<?php echo esc_url($base); ?>" method="get" class="kar-filter-form" id="kar-filters">
                    <?php foreach (['kar_sort', 'start', 'end'] as $name) : if (!isset($current[$name])) { continue; } ?>
                        <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($current[$name]); ?>">
                    <?php endforeach; ?>
                    <label>Модель или марка<input type="search" name="kar_q" maxlength="80" placeholder="Например, Audi" value="<?php echo esc_attr($query); ?>"></label>
                    <?php foreach ($filter_labels as $key => $label) : if ($key === 'city' && $queried_city) { continue; } ?>
                        <label><?php echo esc_html($label); ?>
                            <select name="kar_<?php echo esc_attr($key); ?>">
                                <option value="">Любой вариант</option>
                                <?php
                                $options = kar_options($key, $scope);
                                if (($filters[$key] ?? '') !== '' && !isset($options[$filters[$key]])) {
                                    $options[$filters[$key]] = kar_options($key, $fleet)[$filters[$key]];
                                }
                                foreach ($options as $value => $text) : ?>
                                    <option value="<?php echo esc_attr((string) $value); ?>" <?php selected((string) ($filters[$key] ?? ''), (string) $value); ?>><?php echo esc_html($text); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endforeach; ?>
                    <label>Суточная цена до, ₸<input type="number" min="0" max="999999999" step="1" name="kar_max" placeholder="Любая цена" value="<?php echo esc_attr($max); ?>"></label>
                    <button class="kar-button kar-button-dark">Показать автомобили</button>
                    <a class="kar-text-link" href="<?php echo esc_url(add_query_arg(array_intersect_key($current, ['start' => '', 'end' => '']), $base)); ?>">Сбросить фильтры</a>
                </form>
            </details>
        </aside>
        <div class="kar-catalog-main">
            <div class="kar-results-bar">
                <strong><?php echo esc_html('Найдено: ' . count($results)); ?></strong>
                <form method="get" action="<?php echo esc_url($base); ?>" class="kar-sort">
                    <?php foreach ($current as $name => $value) : if ($name === 'kar_sort') { continue; } ?>
                        <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
                    <?php endforeach; ?>
                    <label><span class="kar-sr">Сортировка</span><select name="kar_sort" data-auto-sort><?php foreach ($sorts as $value => $label) : ?><option value="<?php echo esc_attr($value); ?>" <?php selected($sort, $value); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label>
                    <noscript><button class="kar-button kar-button-outline">Сортировать</button></noscript>
                </form>
            </div>
            <?php if (!empty($current['start']) && !empty($current['end'])) : ?>
                <p class="kar-date-banner"><?php echo esc_html(kar_day($current['start'])->format('d.m.Y') . ' — ' . kar_day($current['end'])->format('d.m.Y')); ?>. Даты подставятся в калькулятор. Наличие автомобиля подтвердит менеджер.</p>
            <?php endif; ?>
            <?php if ($visible) : ?>
                <div class="kar-grid kar-grid-catalog"><?php foreach ($visible as $row) { kar_card($row); } ?></div>
            <?php else : ?>
                <div class="kar-empty"><h2>Нет машин по этим параметрам</h2><p>Измените город, цену или другие фильтры.</p><a class="kar-button kar-button-dark" href="<?php echo esc_url($base); ?>">Показать все</a></div>
            <?php endif; ?>
            <?php if ($pages > 1) : ?>
                <nav class="kar-pages" aria-label="Страницы каталога">
                    <?php for ($number = 1; $number <= $pages; $number++) : $href = add_query_arg($current + ($number > 1 ? ['kar_page' => $number] : []), $base); ?>
                        <a href="<?php echo esc_url($href); ?>"<?php if ($number === $page) : ?> aria-current="page"<?php endif; ?> aria-label="<?php echo esc_attr('Страница ' . $number); ?>"><?php echo esc_html((string) $number); ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</section>

