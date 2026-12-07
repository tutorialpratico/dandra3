<?php
/**
 * Template Name: Todas as Categorias
 * Rota: /categorias/
 *
 * Exibe TODAS as categorias da loja e, abaixo, todos os produtos com paginação.
 * O tema cria esta página automaticamente em inc/home-collections.php; também
 * é possível criá-la manualmente com o slug "categorias".
 */

if (!defined('ABSPATH')) {
    exit;
}

$paged = function_exists('dandra_get_collection_paged')
    ? dandra_get_collection_paged()
    : max(1, (int) get_query_var('paged'), (int) get_query_var('page'));


$todas_categorias = get_terms(array(
    'taxonomy'   => 'product_cat',
    'hide_empty' => true,
    'parent'     => 0,
    'orderby'    => 'menu_order',
    'order'      => 'ASC',
));

$products = function_exists('dandra_collection_product_query')
    ? dandra_collection_product_query(array('paged' => $paged))
    : new WP_Query(array(
        'post_type'           => 'product',
        'post_status'         => 'publish',
        'posts_per_page'      => 24,
        'paged'               => $paged,
        'orderby'             => 'date',
        'order'               => 'DESC',
        'ignore_sticky_posts' => true,
    ));

get_header();
?>

<main id="primary" class="site-main dandra-page-colecao dandra-page-categorias">
    <div class="container" style="padding: 40px 0 60px;">

        <header class="section-head">
            <div>
                <h1 class="entry-title"><?php esc_html_e('Categorias', 'dandra'); ?></h1>
                <p><?php esc_html_e('Uma seleção para cada momento e desejo.', 'dandra'); ?></p>
            </div>
        </header>

        <!-- Todas as categorias -->
        <?php if (!empty($todas_categorias) && !is_wp_error($todas_categorias)) : ?>
            <div class="category-grid">
                <?php
                foreach ($todas_categorias as $category) {
                    set_query_var('category', $category);
                    get_template_part('template-parts/components/category-card');
                }
                ?>
            </div>
        <?php endif; ?>

        <!-- Todos os produtos da loja -->
        <div class="section-head">
            <div>
                <h2><?php esc_html_e('Todos os produtos', 'dandra'); ?></h2>
                <p><?php esc_html_e('Navegue pelo catálogo completo da loja.', 'dandra'); ?></p>
            </div>
        </div>
            <!-- Paginação -->
        <?php
        $rendered = function_exists('dandra_render_collection_products')
            ? dandra_render_collection_products($products)
            : 0;
        if ($rendered > 0) {
            if (function_exists('dandra_render_collection_pagination')) {
                dandra_render_collection_pagination($products, $paged, 'categories');
            }
        } elseif (function_exists('dandra_collection_empty_message')) {
            dandra_collection_empty_message();
        } else {
            echo '<p>' . esc_html__('Nenhum produto encontrado.', 'dandra') . '</p>';
        }
        ?>

    </div>
</main>

<?php
get_footer();
