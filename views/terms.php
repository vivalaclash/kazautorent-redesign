<?php
defined('ABSPATH') || exit;
kar_page_heading('Условия аренды', 'Требования к водителю, документы, залог и территория поездки.');
?>
<section class="kar-wrap kar-section">
    <div class="kar-legal">
        <article class="kar-prose kar-legal-body"><?php while (have_posts()) { the_post(); the_content(); } ?></article>
        <aside class="kar-book-help"><h2>Готовы выбрать машину?</h2><a class="kar-button kar-button-dark" href="<?php echo esc_url(kar_catalog_url()); ?>">Посмотреть автопарк</a><a class="kar-text-link" href="<?php echo esc_url(home_url('/kontakty/')); ?>">Связаться с офисом</a></aside>
    </div>
</section>
