<?php
defined('ABSPATH') || exit;

function kar_nav() {
    return [
        ['Автопарк', kar_catalog_url(), ['catalog', 'product']],
        ['3D-автосалон', kar3d_showroom_url(), ['showroom']],
        ['Условия', kar_terms_url(), ['terms']],
        ['Контакты', home_url('/kontakty/'), ['contacts']],
        ['Блог', home_url('/blog/'), ['archive', 'editorial']],
    ];
}

function kar_brand_mark() {
    echo '<a class="kar-brand" href="' . esc_url(home_url('/')) . '" aria-label="KazAutoRent, главная"><span class="kar-brand-mark" aria-hidden="true"><i></i><i></i></span><span>KAZAUTO<b>RENT</b></span></a>';
}

function kar_saved_links() {
    foreach (['saved' => ['♡', 'Избранное'], 'compare' => ['⇄', 'Сравнение']] as $type => [$glyph, $label]) {
        printf(
            '<a class="kar-icon kar-nav-icon" href="%s" data-selection-link="%s" aria-label="%s" title="%s"><span aria-hidden="true">%s</span><span data-selection-count hidden></span></a>',
            esc_url(kar_aux($type)), esc_attr($type), esc_attr($label), esc_attr($label), esc_html($glyph)
        );
    }
}

function kar_selection_buttons($id) {
    foreach (['saved' => ['♡', 'Избранное'], 'compare' => ['⇄', 'Сравнение']] as $type => [$glyph, $label]) {
        printf(
            '<button type="button" class="kar-icon" data-pick="%s" data-car="%d" aria-label="%s" title="%s" aria-pressed="false"><span aria-hidden="true">%s</span></button>',
            esc_attr($type), $id, esc_attr($label), esc_attr($label), esc_html($glyph)
        );
    }
}

function kar_card(array $row) {
    $id = $row['id'];
    $image = $row['car']->get_image('woocommerce_single', [
        'loading' => 'lazy', 'decoding' => 'async', 'alt' => $row['title'],
        'sizes' => '(min-width: 1050px) 380px, (min-width: 640px) 47vw, 92vw',
    ]);
    $city = kar_cities()[$row['city']]['name'] ?? '';
    $url = get_permalink($id);
    foreach (['start', 'end'] as $key) {
        $date = kar_param($key);
        if (kar_day($date)) {
            $url = add_query_arg($key, $date, $url);
        }
    }
    ?>
    <article class="kar-card">
        <div class="kar-card-picture">
            <a class="kar-card-photo" href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true"><?php echo $image; ?></a>
            <span class="kar-card-city"><?php echo esc_html($city); ?></span>
            <div class="kar-card-actions"><?php kar_selection_buttons($id); ?></div>
        </div>
        <div class="kar-card-body">
            <h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($row['title']); ?></a></h3>
            <div class="kar-card-spec"><?php
                echo esc_html(implode(' · ', array_filter([$row['year'], $row['engine'], $row['seats'] ? $row['seats'] . ' мест' : ''])));
            ?></div>
            <div class="kar-card-end">
                <div><?php if ($row['price'] !== null) : ?>
                    <span class="kar-muted">от</span> <strong><?php echo esc_html(kar_money($row['price'])); ?></strong> <span class="kar-muted">/ сутки</span>
                <?php else : ?><span class="kar-muted">Цена по запросу</span><?php endif; ?></div>
                <a class="kar-card-more" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr('Подробнее, ' . $row['title']); ?>">Подробнее</a>
            </div>
        </div>
    </article>
    <?php
}

function kar_page_heading($title, $intro = '', $eyebrow = '') {
    ?>
    <section class="kar-page-head">
        <div class="kar-wrap">
            <nav class="kar-crumb" aria-label="Путь к странице"><a href="<?php echo esc_url(home_url('/')); ?>">Главная</a><span aria-hidden="true">/</span><span><?php echo esc_html($title); ?></span></nav>
            <?php if ($eyebrow) : ?><p class="kar-kicker"><?php echo esc_html($eyebrow); ?></p><?php endif; ?>
            <h1><?php echo esc_html($title); ?></h1>
            <?php if ($intro) : ?><p class="kar-deck"><?php echo esc_html($intro); ?></p><?php endif; ?>
        </div>
    </section>
    <?php
}

function kar_cf7() {
    if (function_exists('wpcf7_contact_form') && wpcf7_contact_form(184)) {
        echo do_shortcode('[contact-form-7 id="184"]');
    }
}

function kar_privacy_url() {
    return get_privacy_policy_url() ?: kar_aux('privacy');
}

function kar_date_fields($prefix, $start = '', $end = '') {
    ?>
    <div class="kar-date-pair">
        <label for="<?php echo esc_attr($prefix . '-start'); ?>">Получение<input id="<?php echo esc_attr($prefix . '-start'); ?>" name="start" type="date" min="<?php echo esc_attr(kar_today()); ?>" value="<?php echo esc_attr(kar_day($start) ? $start : ''); ?>" required></label>
        <label for="<?php echo esc_attr($prefix . '-end'); ?>">Возврат<input id="<?php echo esc_attr($prefix . '-end'); ?>" name="end" type="date" min="<?php echo esc_attr(kar_today()); ?>" value="<?php echo esc_attr(kar_day($end) ? $end : ''); ?>" required></label>
    </div>
    <?php
}

function kar_quote_markup() {
    ?>
    <div class="kar-quote" data-quote hidden>
        <dl>
            <div><dt>Количество суток</dt><dd data-q-days></dd></div>
            <div><dt>Аренда</dt><dd data-q-rental></dd></div>
            <div><dt>Доставка</dt><dd data-q-extras></dd></div>
            <div class="kar-quote-total"><dt>Итого за аренду</dt><dd data-q-total></dd></div>
            <div><dt>Возвратный залог отдельно</dt><dd data-q-deposit></dd></div>
        </dl>
        <p data-q-note class="kar-muted" hidden>Точную стоимость и доступность подтвердит менеджер.</p>
    </div>
    <?php
}


