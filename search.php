<?php
/**
 * Template de resultados de busca
 * Exibe produtos em grade igual ao bloco Recém-chegados
 */

get_header();
?>

<main id="primary" class="site-main woocommerce-main">
    <div class="container" style="padding: 50px 0;">

        <header class="page-header">
            <h1 class="page-title">
                <?php
                /* translators: %s: search query */
                printf(esc_html__('Resultados para: %s', 'dandra'), '<span>' . esc_html(get_search_query()) . '</span>');
                ?>
            </h1>
        </header>

        <?php if (have_posts()) : ?>

            <?php if (dandra_woo_active()) : ?>
                <ul class="products">
                    <?php while (have_posts()) : the_post(); ?>
                        <?php if (get_post_type() === 'product') : ?>
                            <?php wc_get_template_part('content', 'product'); ?>
                        <?php endif; ?>
                    <?php endwhile; ?>
                </ul>
            <?php else : ?>
                <?php while (have_posts()) : the_post(); ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class(); ?> style="margin-bottom: 40px;">
                        <h2 class="entry-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                        <div class="entry-content"><?php the_excerpt(); ?></div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>

            <?php the_posts_pagination(); ?>

        <?php else : ?>
            <p><?php esc_html_e('Nada encontrado. Tente outra busca.', 'dandra'); ?></p>
            <?php get_search_form(); ?>
        <?php endif; ?>

    </div>
</main>

<?php
get_footer();
