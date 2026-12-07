<?php
/**
 * Template Part: Product Card
 */

global $product;

// Garante o produto mesmo quando o template é chamado de um loop próprio
// (páginas de coleção da home, /categorias/, /mais-desejados/, /recentes/).
if (!is_object($product) || !($product instanceof WC_Product)) {
    if (function_exists('wc_get_product') && get_the_ID()) {
        $product = wc_get_product(get_the_ID());
    }
}

if (!is_object($product) || !($product instanceof WC_Product)) {
    return;
}
?>

<article <?php wc_product_class('product', $product); ?>>
    <div class="product-image">
        <?php
        // Tags do produto
        $is_new    = has_term('novo', 'product_tag', $product->get_id());
        $is_sale   = $product->is_on_sale();
        $is_featured = $product->is_featured();

        if ($is_new) :
        ?>
            <span class="tag"><?php esc_html_e('NOVO', 'dandra'); ?></span>
        <?php elseif ($is_sale) : ?>
            <span class="tag">
                <?php
                $regular = (float) $product->get_regular_price();
                $sale    = (float) $product->get_sale_price();
                if ($regular > 0) {
                    $discount = round(100 - ($sale / $regular * 100));
                    printf('-%d%%', $discount);
                }
                ?>
            </span>
        <?php elseif ($is_featured) : ?>
            <span class="tag"><?php esc_html_e('BEST SELLER', 'dandra'); ?></span>
        <?php endif; ?>

        <a href="<?php echo esc_url(get_permalink()); ?>">
            <?php echo wp_kses_post($product->get_image('dandra-product')); ?>
        </a>
    </div>

    <div class="product-info">
        <?php
        // Avaliação
        $rating = $product->get_average_rating();
        $count  = $product->get_review_count();
        if ($rating > 0) :
        ?>
            <div class="rating">
                <?php echo wc_get_rating_html($rating, $count); ?>
                <small><?php echo number_format((float) $rating, 1, ',', '.'); ?> (<?php echo esc_html($count); ?>)</small>
            </div>
        <?php endif; ?>

        <h3>
            <a href="<?php echo esc_url(get_permalink()); ?>">
                <?php echo esc_html($product->get_name()); ?>
            </a>
        </h3>

        <div class="price-wrapper">
            <?php if ($product->is_on_sale() && function_exists('wc_price')) : ?>
                <span class="old-price">
                    <?php echo wp_kses_post(wc_price($product->get_regular_price())); ?>
                </span>
            <?php endif; ?>

            <span class="price">
                <?php echo wp_kses_post($product->get_price_html()); ?>
            </span>

            <?php
            // Desconto no Pix (Pay for Payment) + parcelamento real do Asaas.
            if (function_exists('dandra_pd_render_extras')) {
                dandra_pd_render_extras($product, 'card');
            }
            ?>
        </div>

        <button class="quick-add add_to_cart_button" data-product_id="<?php echo esc_attr($product->get_id()); ?>">
            <?php esc_html_e('Adicionar ao carrinho', 'dandra'); ?>
        </button>
    </div>
</article>
