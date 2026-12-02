<?php
defined('ABSPATH') || exit;
$title = is_home() ? 'Блог' : wp_strip_all_tags(get_the_archive_title());
if (is_category('blog')) {
    $title = 'Блог';
} elseif (is_category('reviews')) {
    $title = 'Справочник';
}
$directory = [];
$guide = get_category_by_slug('reviews');
$term_id = is_category() ? get_queried_object_id() : 0;
if ($guide && $term_id && ($term_id === $guide->term_id || term_is_ancestor_of($guide->term_id, $term_id, 'category'))) {
    $directory = get_terms(['taxonomy' => 'category', 'parent' => $term_id, 'hide_empty' => false, 'orderby' => 'name']);
    if (is_wp_error($directory)) {
        $directory = [];
    }
    $title = $term_id === $guide->term_id ? 'Справочник' : single_cat_title('', false);
}
kar_page_heading($title, $directory ? 'Выберите марку или модель автомобиля.' : '');
?>
<section class="kar-wrap kar-section">
    <?php if ($directory) : ?>
        <div class="kar-guide-brands"><h2 class="kar-guide-heading"><?php echo $term_id === $guide->term_id ? 'Марки автомобилей' : 'Разделы справочника'; ?></h2>
            <nav class="kar-pills" aria-label="Разделы справочника">
                <?php foreach ($directory as $child) : $child_url = get_term_link($child); if (is_wp_error($child_url)) { continue; } ?>
                    <a href="<?php echo esc_url($child_url); ?>"><?php echo esc_html($child->name); ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    <?php endif; ?>
    <?php if (have_posts()) : ?>
        <div class="kar-grid kar-grid-cars">
            <?php while (have_posts()) : the_post(); ?>
                <article class="kar-editorial-card">
                    <?php if (has_post_thumbnail()) : ?><a class="kar-article-photo" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1"><?php the_post_thumbnail('medium_large', ['loading' => 'lazy', 'alt' => '']); ?></a><?php endif; ?>
                    <div><time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_excerpt()), 20, '…')); ?></p></div>
                </article>
            <?php endwhile; ?>
        </div>
        <?php the_posts_pagination(['prev_text' => 'Назад', 'next_text' => 'Далее', 'screen_reader_text' => 'Страницы статей']); ?>
    <?php elseif (!$directory) : ?><div class="kar-empty"><h2>Публикации пока отсутствуют</h2><a class="kar-button kar-button-outline" href="<?php echo esc_url(kar_catalog_url()); ?>">Смотреть автопарк</a></div><?php endif; ?>
</section>

