<?php
defined('ABSPATH') || exit;
$type = kar_view();
$fleet = kar_fleet();
$ids = array_slice(array_unique(array_filter(array_map('absint', explode(',', kar_param('ids'))))), 0, $type === 'compare' ? 3 : 200);
$selected = [];
foreach ($ids as $id) {
    if (isset($fleet[$id])) {
        $selected[$id] = $fleet[$id];
    }
}
$title = $type === 'compare' ? 'Сравнить автомобили' : 'Избранное';
$hint = $type === 'compare' ? 'Добавьте до трёх автомобилей из каталога, чтобы сравнить их характеристики.' : 'Сохраните понравившиеся автомобили, чтобы вернуться к ним позже.';
kar_page_heading($title, $hint);
?>
<section class="kar-wrap kar-section" data-selection-page="<?php echo esc_attr($type); ?>">
    <?php if (!$selected) : ?>
        <div class="kar-empty"><h2><?php echo $type === 'compare' ? 'Автомобили для сравнения не выбраны' : 'В избранном пока пусто'; ?></h2><a href="<?php echo esc_url(kar_catalog_url()); ?>" class="kar-button kar-button-dark">Перейти в автопарк</a></div>
    <?php elseif ($type === 'saved') : ?>
        <div class="kar-grid kar-grid-cars"><?php foreach ($selected as $row) { kar_card($row); } ?></div>
    <?php else :
        $specs = ['city' => 'Город', 'price' => 'Цена от, за сутки', 'year' => 'Год выпуска', 'class' => 'Класс', 'body' => 'Кузов', 'gear' => 'Коробка передач', 'engine' => 'Двигатель', 'seats' => 'Места'];
        ?>
        <div class="kar-grid kar-compare" style="--cars:<?php echo count($selected); ?>">
            <?php foreach ($selected as $row) : ?>
                <section><?php kar_card($row); ?><dl><?php foreach ($specs as $key => $label) :
                    $value = $row[$key];
                    if ($key === 'city') { $value = kar_cities()[$value]['name']; }
                    if ($key === 'price' && $value !== null) { $value = kar_money($value); }
                    ?><div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html((string) ($value ?: 'Не указано')); ?></dd></div><?php endforeach; ?></dl></section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
