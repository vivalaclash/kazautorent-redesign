<?php
defined('ABSPATH') || exit;
kar_page_heading('Контакты', 'Выберите город, чтобы связаться с офисом или менеджером по аренде.');
?>
<section class="kar-wrap kar-section">
    <div class="kar-grid kar-cities-grid">
        <?php foreach (kar_cities() as $slug => $info) : ?>
            <article class="kar-contact-card">
                <h2><?php echo esc_html($info['name']); ?></h2>
                <p><?php echo esc_html($info['address']); ?></p>
                <p><a href="tel:+<?php echo esc_attr($info['phone']); ?>"><?php echo esc_html(kar_phone($info['phone'])); ?></a></p>
                <?php if ($info['phone'] !== $info['rental']) : ?><p>По аренде <a href="tel:+<?php echo esc_attr($info['rental']); ?>"><?php echo esc_html(kar_phone($info['rental'])); ?></a></p><?php endif; ?>
                <div class="kar-actions"><a class="kar-button kar-button-dark" href="https://wa.me/<?php echo esc_attr($info['rental']); ?>">WhatsApp</a><a class="kar-text-link" href="<?php echo esc_url(kar_city_url($slug)); ?>">Автопарк</a></div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (function_exists('wpcf7_contact_form') && wpcf7_contact_form(184)) : ?>
        <div class="kar-contact-form" id="forma-svyazi"><h2>Форма обратной связи</h2><?php kar_cf7(); ?></div>
    <?php endif; ?>
    <div class="kar-prose kar-contact-privacy" id="obrabotka-dannyh">
        <h2>Обработка данных заявки</h2>
        <p>Если вы продолжите в WhatsApp, в поле сообщения добавятся имя, телефон, выбранный автомобиль, даты и адрес доставки, если вы его указали. Отправьте сообщение в чате, чтобы менеджер смог ответить на заявку.</p>
        <p>С вопросами об обработке данных можно обратиться по адресу <a href="mailto:info@kazautorent.kz">info@kazautorent.kz</a>.</p>
        <?php if (get_privacy_policy_url()) : ?><a class="kar-text-link" href="<?php echo esc_url(get_privacy_policy_url()); ?>">Политика конфиденциальности</a><?php endif; ?>
    </div>
</section>
