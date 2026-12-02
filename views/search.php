<?php
defined('ABSPATH') || exit;
kar_page_heading('Результаты поиска', get_search_query(false));
?>
<section class="kar-wrap kar-section">
    <form class="kar-site-search" method="get" action="<?php echo esc_url(home_url('/')); ?>"><label>Поиск по сайту<input name="s" type="search" value="<?php echo esc_attr(get_search_query(false)); ?>" required></label><button class="kar-button kar-button-dark">Найти</button></form>
    <div class="kar-search-results">
        <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
            <article><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 24, '…')); ?></p></article>
        <?php endwhile; else : ?><p>По этому запросу ничего не найдено.</p><?php endif; ?>
        <?php the_posts_pagination(['prev_text' => 'Назад', 'next_text' => 'Далее', 'screen_reader_text' => 'Страницы поиска']); ?>
    </div>
</section>
