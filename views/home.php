<?php
defined('ABSPATH') || exit;
$fleet = kar_fleet();
$cities = kar_cities();
$showcase = [];
foreach ([251, 470, 393, 555, 268, 411] as $id) {
    if (isset($fleet[$id])) {
        $showcase[$id] = $fleet[$id];
    }
}
foreach ($fleet as $id => $row) {
    if (count($showcase) >= 6) {
        break;
    }
    $showcase[$id] = $row;
}
$faq = [
    'Какие документы нужны для аренды?' => 'Паспорт или удостоверение личности, а также водительское удостоверение. Минимальный возраст — 24 года. Для экономкласса нужен стаж от 3 лет, для бизнес- и премиум-класса — от 5 лет.',
    'Как рассчитывается стоимость?' => 'Суточная ставка зависит от продолжительности аренды и выбранного автомобиля. Тарифы и калькулятор доступны в карточке машины.',
    'Когда вернут залог?' => 'Возврат залога предусмотрен через 7 рабочих дней после проверки на штрафы. Размер залога зависит от автомобиля и соответствует его суточной стоимости аренды.',
    'Можно получить машину по своему адресу?' => 'Да. Доставку и возврат по адресу можно согласовать с менеджером за дополнительную плату. Цена зависит от места и автомобиля.',
    'Можно выехать в другой регион?' => 'Выезд за пределы территории аренды согласуется индивидуально. Уточните маршрут у менеджера до поездки.',
];
?>
<?php $hero_key = kar3d_hero_key(); $hero_model = $hero_key === 'crossover' ? null : kar3d_product_model((int) substr($hero_key, 8)); ?>
<section class="kar-studio-hero" aria-labelledby="kar-hero-title">
    <div class="kar-wrap"><div class="kar-studio-copy">
        <p class="kar-studio-kicker">KazAutoRent · Казахстан</p>
        <h1 id="kar-hero-title">Аренда<br><em>с характером.</em></h1>
        <p>Автомобили в Алматы, Астане и Таразе. Выберите свой маршрут и рассчитайте аренду.</p>
        <div class="kar-actions">
            <a class="kar-button kar-button-gold" href="<?php echo esc_url(kar_catalog_url()); ?>">Смотреть автопарк</a>
            <a class="kar-button kar-button-lightline" href="<?php echo esc_url(kar3d_showroom_url()); ?>">Виртуальный автосалон</a>
        </div>
    </div></div>
    <?php kar3d_viewer('hero', $hero_key, $hero_model['poster'] ?? KAR_URL . 'assets/hero.webp'); ?>
</section>
<div class="kar-wrap kar-search-wrap">
    <form class="kar-search-panel" action="<?php echo esc_url(kar_catalog_url()); ?>" method="get" data-date-range>
        <div class="kar-search-intro"><strong>Подобрать авто</strong><span>Город и даты поездки</span></div>
        <label>Город<select name="kar_city"><option value="">Любой город</option><?php foreach ($cities as $slug => $city) : ?><option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($city['name']); ?></option><?php endforeach; ?></select></label>
        <label>Получение<input type="date" name="start" min="<?php echo esc_attr(kar_today()); ?>"></label>
        <label>Возврат<input type="date" name="end" min="<?php echo esc_attr(kar_today()); ?>"></label>
        <button class="kar-button kar-button-dark">Найти авто</button>
    </form>
</div>
<?php kar3d_story(); ?>
<section class="kar-section">
    <div class="kar-wrap">
        <div class="kar-section-head"><div><p class="kar-kicker">Автопарк</p><h2>Выберите свой автомобиль</h2></div><a class="kar-text-link" href="<?php echo esc_url(kar_catalog_url()); ?>">Весь автопарк</a></div>
        <div class="kar-grid kar-grid-cars"><?php foreach ($showcase as $row) { kar_card($row); } ?></div>
        <?php
        $categories = [];
        foreach (['body' => ['Седан' => 'Седаны', 'Кроссовер' => 'Кроссоверы', 'Внедорожник' => 'Внедорожники', 'Кабриолет' => 'Кабриолеты'], 'engine' => ['Электро' => 'Электромобили']] as $type => $labels) {
            $available = kar_options($type, $fleet);
            foreach (array_intersect_key($labels, $available) as $value => $label) {
                $categories[] = [$label, add_query_arg('kar_' . $type, $value, kar_catalog_url())];
            }
        }
        ?>
        <?php if ($categories) : ?><nav class="kar-pills kar-home-pills" aria-label="Категории автомобилей"><?php foreach ($categories as [$label, $url]) : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?></nav><?php endif; ?>
    </div>
</section>
<section class="kar-section kar-cities-section">
    <div class="kar-wrap">
        <div class="kar-section-head"><div><p class="kar-kicker">Города</p><h2>Откуда начинаем поездку?</h2></div></div>
        <div class="kar-grid kar-cities-grid">
            <?php foreach ($cities as $slug => $city) : $count = count(array_filter($fleet, static fn($row) => $row['city'] === $slug)); ?>
                <a href="<?php echo esc_url(kar_city_url($slug)); ?>" class="kar-city-tile"><span class="kar-city-count"><?php echo esc_html((string) $count); ?> в автопарке</span><strong><?php echo esc_html($city['name']); ?></strong><span><?php echo esc_html($city['address']); ?></span></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="kar-section">
    <div class="kar-wrap kar-process">
        <div><p class="kar-kicker">Как арендовать</p><h2>От выбора<br>до ключей</h2><a class="kar-text-link" href="<?php echo esc_url(kar_terms_url()); ?>">Условия аренды</a></div>
        <ol>
            <li><div><h3>Выберите город и машину</h3><p>Посмотрите фотографии, характеристики и суточные тарифы.</p></div></li>
            <li><div><h3>Укажите даты и способ получения</h3><p>Заберите машину в офисе или согласуйте доставку по адресу.</p></div></li>
            <li><div><h3>Отправьте заявку менеджеру</h3><p>Он уточнит доступность, стоимость и время передачи автомобиля.</p></div></li>
        </ol>
    </div>
</section>
<?php
$review_url = apply_filters('kar_review_url', 'https://otzyvnik.kz/almaty/arenda-avto/');
if ($review_url) :
?>
<section class="kar-review-strip">
    <div class="kar-wrap"><div><h2>KazAutoRent в обзоре аренды</h2><p>Независимый обзор сервисов аренды Алматы на Otzyvnik.kz.</p></div><a class="kar-button kar-button-outline" href="<?php echo esc_url($review_url); ?>" rel="noopener noreferrer">Открыть источник</a></div>
</section>
<?php endif; ?>
<section class="kar-section kar-faq">
    <div class="kar-wrap kar-process">
        <div><p class="kar-kicker">FAQ</p><h2>Частые вопросы</h2></div>
        <div><?php foreach ($faq as $question => $answer) : ?><details><summary><?php echo esc_html($question); ?></summary><p><?php echo esc_html($answer); ?></p></details><?php endforeach; ?></div>
    </div>
</section>
<section class="kar-contact-strip">
    <div class="kar-wrap"><div><h2>Поможем подобрать автомобиль</h2><p>Свяжитесь с менеджером в вашем городе.</p></div><a class="kar-button kar-button-gold" href="<?php echo esc_url(home_url('/kontakty/')); ?>">Контакты офисов</a></div>
</section>

