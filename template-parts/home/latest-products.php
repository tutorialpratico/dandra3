<?php
/**
 * Template Part: Últimos Produtos (20 mais recentes)
 * Substitui a antiga seção de promoção "Até 50% OFF"
 */

$title    = dandra_opt('latest_title', __('Recém-chegados', 'dandra'));
$subtitle = dandra_opt('latest_subtitle', __('Os últimos produtos adicionados na loja.', 'dandra'));

$products = new WP_Query(array(
    'post_type'      => 'product',
    'posts_per_page' => 20,
    'orderby'        => 'date',
    'order'          => 'DESC',
));
?>

<?php if ($products->have_posts()) : ?>
<section class="latest-products" id="ultimos">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><?php echo esc_html($title); ?></h2>
                <p><?php echo esc_html($subtitle); ?></p>
            </div>
            <a class="text-link" href="<?php echo esc_url(function_exists('dandra_get_collection_url') ? dandra_get_collection_url('latest') : home_url('/recentes/')); ?>" aria-label="<?php esc_attr_e('Ver todos os produtos recém-chegados', 'dandra'); ?>">
                <?php esc_html_e('Ver todos', 'dandra'); ?> &rarr;
            </a>
        </div>

        <div class="latest-grid">
            <?php while ($products->have_posts()) : $products->the_post(); ?>
                <?php get_template_part('template-parts/components/product-card'); ?>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php wp_reset_postdata(); ?>
<?php endif; ?>
