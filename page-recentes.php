<?php
/**
 * Template Name: Recém-chegados
 * Rota: /recentes/
 *
 * Lista os produtos mais recentes, com paginação.
 */

if (!defined('ABSPATH')) {
    exit;
}

$paged = function_exists('dandra_get_collection_paged')
    ? dandra_get_collection_paged()
    : max(1, (int) get_query_var('paged'), (int) get_query_var('page'));

$title    = function_exists('dandra_opt') ? dandra_opt('latest_title', __('Recém-chegados', 'dandra')) : __('Recém-chegados', 'dandra');
$subtitle = function_exists('dandra_opt') ? dandra_opt('latest_subtitle', __('Os últimos produtos adicionados na loja.', 'dandra')) : __('Os últimos produtos adicionados na loja.', 'dandra');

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

<main id="primary" class="site-main dandra-page-colecao dandra-page-recentes">
    <div class="container" style="padding: 40px 0 60px;">
        <header class="section-head">
            <div>
                <h1 class="entry-title"><?php echo esc_html($title); ?></h1>
                <p><?php echo esc_html($subtitle); ?></p>
            </div>
        </header>

        <?php
        $rendered = function_exists('dandra_render_collection_products')
            ? dandra_render_collection_products($products)
            : 0;

        if ($rendered > 0) {
            if (function_exists('dandra_render_collection_pagination')) {
                dandra_render_collection_pagination($products, $paged, 'latest');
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
