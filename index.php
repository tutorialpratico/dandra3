<?php
/**
 * Template fallback
 */

get_header();
?>

<main id="primary" class="site-main">
    <div class="container" style="padding: 60px 0;">

        <?php if (have_posts()) : ?>

            <?php if (is_home() && !is_front_page()) : ?>
                <header class="page-header">
                    <h1 class="page-title"><?php single_post_title(); ?></h1>
                </header>
            <?php endif; ?>

            <?php while (have_posts()) : the_post(); ?>
                <?php get_template_part('template-parts/components/content', get_post_type()); ?>
            <?php endwhile; ?>

            <?php the_posts_pagination(); ?>

        <?php else : ?>
            <p><?php esc_html_e('Nenhum conteúdo encontrado.', 'dandra'); ?></p>
        <?php endif; ?>

    </div>
</main>

<?php
get_sidebar();
get_footer();
