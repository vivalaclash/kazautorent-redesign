<?php
defined('ABSPATH') || exit;
while (have_posts()) :
    the_post();
    kar_page_heading(get_the_title(), '', is_single() ? get_the_date() : '');
?>
<section class="kar-wrap kar-section">
    <article <?php post_class('kar-prose kar-article'); ?>>
        <?php if (has_post_thumbnail()) { the_post_thumbnail('large', ['decoding' => 'async']); } ?>
        <?php the_content(); ?>
        <?php wp_link_pages(); ?>
    </article>
</section>
<?php endwhile; ?>
