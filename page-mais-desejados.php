<?php
/**
 * Template Name: Mais Desejados
 * Rota: /mais-desejados/
 *
 * Mesma lógica da seção "Mais desejados" da home: produtos escolhidos em
 * Dandra → Página Inicial; sem seleção, produtos em destaque; sem destaque,
 * os produtos mais recentes.
 */

if (!defined('ABSPATH')) {
    exit;
}

$paged = function_exists('dandra_get_collection_paged')
    ? dandra_get_collection_paged()
    : max(1, (int) get_query_var('paged'), (int) get_query_var('page'));

$selected = function_exists('dandra_opt') ? (array) dandra_opt('mais_desejados', array()) : array();
$selected = array_values(array_filter(array_map('absint', (array) $selected)));

$products = null;

// A mesma lógica da seção da home (template-parts/home/products.php):
// 1) produtos escolhidos em Dandra → Página Inicial;
// 2) se não houver seleção (ou ela não tiver produtos publicados),
//    produtos em destaque;
// 3) se também não houver destaque, os produtos mais recentes.
if (!empty($selected) && function_exists('dandra_collection_product_query')) {
    $products = dandra_collection_product_query(array(
        'paged'          => $paged,
        'post__in'       => $selected,
        'orderby'        => 'post__in',
        'posts_per_page' => max(24, count($selected)),
    ));

    if (!$products->have_posts()) {
        $products = null;
    }
}

if (!$products && function_exists('dandra_collection_product_query')) {
    // WooCommerce 3.0+ marca produtos em destaque via taxonomia product_visibility.
    $products = dandra_collection_product_query(array(
        'paged'     => $paged,
        'tax_query' => array(
            array(
                'taxonomy' => 'product_visibility',
                'field'    => 'name',
                'terms'    => 'featured',
            ),
        ),
    ));

    if (!$products->have_posts()) {
        $products = dandra_collection_product_query(array(
            'paged'      => $paged,
            'meta_query' => array(
                array(
                    'key'     => '_featured',
                    'value'   => 'yes',
                    'compare' => '=',
                ),
            ),
        ));
    }

    if (!$products->have_posts()) {
        $products = dandra_collection_product_query(array('paged' => $paged));
    }
}

get_header();
?>

<main id="primary" class="site-main dandra-page-colecao dandra-page-mais-desejados">
    <div class="container" style="padding: 40px 0 60px;">
        <header class="section-head">
            <div>
                <h1 class="entry-title"><?php esc_html_e('Mais desejados', 'dandra'); ?></h1>
                <p><?php esc_html_e('Os favoritos de quem busca bem-estar e novas experiências.', 'dandra'); ?></p>
            </div>
        </header>

        <?php
        $rendered = function_exists('dandra_render_collection_products')
            ? dandra_render_collection_products($products)
            : 0;

        if ($rendered > 0) {
            if (function_exists('dandra_render_collection_pagination')) {
                dandra_render_collection_pagination($products, $paged, 'most_wanted');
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
