<?php
/**
 * Template: Página Inicial
 */

get_header();
?>

<main id="primary" class="site-main">

    <!-- Hero Slider -->
    <?php get_template_part('template-parts/home/hero-slider'); ?>

    <!-- Benefícios -->
    <?php get_template_part('template-parts/home/benefits'); ?>

    <!-- Categorias -->
    <?php get_template_part('template-parts/home/categories'); ?>

    <!-- Mais Desejados -->
    <?php get_template_part('template-parts/home/products'); ?>

    <!-- Últimos Produtos -->
    <?php get_template_part('template-parts/home/latest-products'); ?>

    <!-- Newsletter -->
    <?php get_template_part('template-parts/home/newsletter'); ?>

</main><!-- #primary -->

<?php
get_footer();
