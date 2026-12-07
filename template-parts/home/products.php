<?php
/**
 * Template Part: Mais Desejados
 * Produtos selecionados em Dandra > Página Inicial
 */

$selected = (array) dandra_opt('mais_desejados', array());

if (!empty($selected)) {
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => count($selected),
        'post__in'       => array_map('absint', $selected),
        'orderby'        => 'post__in',
    );
    $products = new WP_Query($args);
} else {
    // Fallback: produtos em destaque
    $args = array(
        'post_type'      => 'product',
        'posts_per_page' => 4,
        'meta_query'     => array(
            array(
                'key'     => '_featured',
                'value'   => 'yes',
                'compare' => '=',
            ),
        ),
    );
    $products = new WP_Query($args);

    if (!$products->have_posts()) {
        $args = array(
            'post_type'      => 'product',
            'posts_per_page' => 4,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );
        $products = new WP_Query($args);
    }
}
?>

<section id="destaques">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><?php esc_html_e('Mais desejados', 'dandra'); ?></h2>
                <p><?php esc_html_e('Os favoritos de quem busca bem-estar e novas experiências.', 'dandra'); ?></p>
            </div>
            <a class="text-link" href="<?php echo esc_url(function_exists('dandra_get_collection_url') ? dandra_get_collection_url('most_wanted') : home_url('/mais-desejados/')); ?>" aria-label="<?php esc_attr_e('Ver todos os produtos mais desejados', 'dandra'); ?>">
                <?php esc_html_e('Ver todos', 'dandra'); ?> &rarr;
            </a>
        </div>

        <?php if ($products->have_posts()) : ?>
            <div class="product-grid">
                <?php while ($products->have_posts()) : $products->the_post(); ?>
                    <?php get_template_part('template-parts/components/product-card'); ?>
                <?php endwhile; ?>
            </div>
            <?php wp_reset_postdata(); ?>
        <?php endif; ?>
    </div>
</section>
