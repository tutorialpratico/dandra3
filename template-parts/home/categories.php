<?php
/**
 * Template Part: Categories Section
 * 8 categorias por linha (desktop) / 4 por linha (mobile, 2 linhas)
 */

$args = array(
    'taxonomy'   => 'product_cat',
    'hide_empty' => true,
    'number'     => 8,
    'parent'     => 0,
    'orderby'    => 'menu_order',
    'order'      => 'ASC',
);

$categories = get_terms($args);

// Página própria de categorias: nunca cai na home.
$ver_todas_url = function_exists('dandra_get_collection_url')
    ? dandra_get_collection_url('categories')
    : home_url('/categorias/');
?>

<section class="categories" id="categorias">
    <div class="container">
        <div class="section-head">
            <div>
                <h2><?php esc_html_e('Explore por categoria', 'dandra'); ?></h2>
                <p><?php esc_html_e('Uma seleção para cada momento e desejo.', 'dandra'); ?></p>
            </div>
            <a class="text-link" href="<?php echo esc_url($ver_todas_url); ?>" aria-label="<?php esc_attr_e('Ver todas as categorias', 'dandra'); ?>">
                <?php esc_html_e('Ver todas', 'dandra'); ?> &rarr;
            </a>
        </div>

        <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
            <div class="category-grid">
                <?php
                foreach ($categories as $category) {
                    set_query_var('category', $category);
                    get_template_part('template-parts/components/category-card');
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
</section>
