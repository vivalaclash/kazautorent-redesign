<?php
defined('ABSPATH') || exit;
$cities = kar_cities();
$fleet = kar_fleet();
$preselected = absint(kar_param('car'));
$selected_city = $fleet[$preselected]['city'] ?? kar_param('city');
$start = kar_param('start');
$end = kar_param('end');
$pickup = kar_param('pickup') === 'delivery' ? 'delivery' : 'office';
$steps = ['Город и автомобиль', 'Даты и получение', 'Контакты', 'Проверка и отправка'];
kar_page_heading('Заявка на аренду', 'Согласуйте наличие автомобиля и условия поездки с менеджером.');
?>
<section class="kar-wrap kar-section kar-book-shell">
    <div class="kar-wizard-card">
        <ol class="kar-wizard-progress" aria-label="Этапы заявки">
            <?php foreach ($steps as $i => $heading) : ?><li data-step-marker="<?php echo $i; ?>"><span><?php echo ($i + 1); ?></span><b><?php echo esc_html($heading); ?></b></li><?php endforeach; ?>
        </ol>
        <form data-wizard data-date-range method="post" novalidate>
            <fieldset data-step><legend><?php echo esc_html($steps[0]); ?></legend>
                <label>Город<select name="city" required><option value="">Выберите город</option><?php foreach ($cities as $slug => $info) : ?><option value="<?php echo esc_attr($slug); ?>" data-whatsapp="<?php echo esc_attr($info['rental']); ?>" data-address="<?php echo esc_attr($info['address']); ?>" <?php selected($selected_city, $slug); ?>><?php echo esc_html($info['name']); ?></option><?php endforeach; ?></select></label>
                <label>Автомобиль<select name="car" required><option value="">Выберите автомобиль</option><?php foreach ($fleet as $row) : ?><option value="<?php echo esc_attr((string) $row['id']); ?>" data-city="<?php echo esc_attr($row['city']); ?>" <?php selected($preselected, $row['id']); ?>><?php echo esc_html($row['title'] . ($row['year'] ? ' · ' . $row['year'] : '')); ?></option><?php endforeach; ?></select></label>
            </fieldset>
            <fieldset data-step><legend><?php echo esc_html($steps[1]); ?></legend>
                <?php kar_date_fields('book', $start, $end); ?>
                <label>Как получить автомобиль<select name="pickup" required><option value="office" <?php selected($pickup, 'office'); ?>>Самовывоз из офиса</option><option value="delivery" <?php selected($pickup, 'delivery'); ?>>Доставка по адресу</option></select></label>
                <p class="kar-muted" data-office-address></p>
                <label data-delivery-address hidden>Адрес доставки<input type="text" name="address" maxlength="160" placeholder="Улица, дом"></label>
                <p class="kar-muted" data-delivery-address hidden>Стоимость доставки уточнит менеджер.</p>
            </fieldset>
            <fieldset data-step><legend><?php echo esc_html($steps[2]); ?></legend>
                <label>Ваше имя<input name="name" type="text" autocomplete="name" minlength="2" maxlength="80" required></label>
                <label>Номер телефона<input name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+7 (___) ___-__-__" maxlength="18" required></label>
                <label class="kar-check"><input name="consent" type="checkbox" required><span>Я согласен на <a href="<?php echo esc_url(kar_privacy_url()); ?>" target="_blank" rel="noopener">обработку данных для ответа на заявку</a>.</span></label>
            </fieldset>
            <fieldset data-step><legend><?php echo esc_html($steps[3]); ?></legend>
                <dl class="kar-wizard-summary" data-wizard-summary></dl>
                <?php kar_quote_markup(); ?>
                <p class="kar-muted">Заявка будет подготовлена в WhatsApp. Нажмите «Отправить» в чате. Менеджер подтвердит наличие, итоговую стоимость и бронирование.</p>
                <a class="kar-button kar-button-dark kar-full" href="#" data-send-whatsapp hidden>Открыть заявку в WhatsApp</a>
            </fieldset>
            <p class="kar-form-status" role="status" data-wizard-status hidden></p>
            <div class="kar-wizard-actions" hidden>
                <button class="kar-button kar-button-outline" type="button" data-step-back hidden>Назад</button>
                <button class="kar-button kar-button-dark" type="button" data-step-next>Далее</button>
            </div>
        </form>
        <noscript><p>Для многошаговой формы нужен JavaScript. Вы можете связаться с менеджером напрямую.</p></noscript>
    </div>
    <aside class="kar-book-help">
        <h2>Нужна помощь?</h2>
        <?php foreach ($cities as $info) : ?><p><strong><?php echo esc_html($info['name']); ?></strong><br><a href="tel:+<?php echo esc_attr($info['rental']); ?>"><?php echo esc_html(kar_phone($info['rental'])); ?></a><br><a class="kar-text-link" href="https://wa.me/<?php echo esc_attr($info['rental']); ?>">WhatsApp</a></p><?php endforeach; ?>
        <?php if (function_exists('wpcf7_contact_form') && wpcf7_contact_form(184)) : ?>
            <a class="kar-text-link" href="<?php echo esc_url(home_url('/kontakty/#forma-svyazi')); ?>">Форма обратной связи</a>
        <?php endif; ?>
    </aside>
</section>
