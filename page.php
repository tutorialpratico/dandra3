<?php
/**
 * Template de páginas
 */

get_header();
?>

<main id="primary" class="site-main">
    <div class="container" style="padding: 50px 0;">

        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
                <header class="entry-header">
                    <h1 class="entry-title"><?php the_title(); ?></h1>
                </header>
                <div class="entry-content">
                    <?php the_content(); ?>
                </div>
            </article>
        <?php endwhile; ?>

    </div>
</main>

<?php
get_sidebar();
get_footer();
