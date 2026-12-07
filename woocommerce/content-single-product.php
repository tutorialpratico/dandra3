<?php
/**
 * Template override: Content Single Product (layout Dandra)
 *
 * Estrutura: breadcrumbs (Yoast), galeria, título, preço, tamanhos,
 * quantidade + botões, frete, descrição, características, avaliações,
 * relacionados.
 *
 * @package Dandra
 */

if (!defined('ABSPATH')) {
    exit;
}

global $product;

if (empty($product) || !$product->is_visible()) {
    return;
}

do_action('woocommerce_before_single_product');

if (post_password_required()) {
    echo get_the_password_form();
    return;
}

$size_attribute = $product->get_attribute('pa_tamanho');
if (!$size_attribute) {
    $size_attribute = $product->get_attribute('tamanho');
}
?>

<div id="product-<?php the_ID(); ?>" <?php wc_product_class('dandra-single-product', $product); ?>>
    <div class="container">

        <!-- Breadcrumbs (Yoast com fallback WooCommerce) -->
        <nav class="dandra-breadcrumbs" aria-label="<?php esc_attr_e('Breadcrumb', 'dandra'); ?>">
            <?php
            if (function_exists('yoast_breadcrumb')) {
                yoast_breadcrumb();
            } else {
                woocommerce_breadcrumb();
            }
            ?>
        </nav>

        <div class="dandra-product-top">

            <!-- Galeria -->
            <div class="dandra-product-gallery">
                <?php woocommerce_show_product_sale_flash(); ?>
                <?php woocommerce_show_product_images(); ?>
            </div>

            <!-- Resumo -->
            <div class="dandra-product-summary">
                <h1 class="product_title entry-title"><?php the_title(); ?></h1>

                <?php woocommerce_template_single_rating(); ?>

                <div class="dandra-price-wrapper">
                    <?php woocommerce_template_single_price(); ?>

                    <!-- Preço no Pix (Pay for Payment) + parcelamento do Asaas; recalculado via AJAX. -->
                    <div class="dandra-pd-host"
                         data-product-id="<?php echo esc_attr($product->get_id()); ?>"
                         aria-live="polite">
                        <?php
                        if (function_exists('dandra_pd_render_extras')) {
                            dandra_pd_render_extras($product, 'single');
                        }
                        ?>
                    </div>
                </div>

                <?php woocommerce_template_single_excerpt(); ?>

                <!-- Tamanhos -->
                <?php if ($size_attribute) : ?>
                    <div class="dandra-sizes">
                        <span class="dandra-sizes-label"><?php esc_html_e('Tamanhos disponíveis', 'dandra'); ?></span>
                        <div class="dandra-size-chips">
                            <?php foreach (explode(', ', $size_attribute) as $size) : ?>
                                <span class="dandra-size-chip"><?php echo esc_html($size); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Compra -->
                <?php wc_print_notices(); ?>

                <?php if ($product->is_in_stock()) : ?>
                    <?php if ($product->is_type('simple')) : ?>
                        <form class="dandra-buy-form cart" method="post" action="<?php echo esc_url(apply_filters('woocommerce_add_to_cart_form_action', $product->get_permalink())); ?>" enctype="multipart/form-data">
                            <div class="quantity-row">
                                <label for="quantity_<?php echo esc_attr($product->get_id()); ?>"><?php esc_html_e('Quantidade', 'dandra'); ?></label>
                                <?php woocommerce_quantity_input(array('input_id' => 'quantity_' . $product->get_id())); ?>
                            </div>
                            <div class="dandra-buy-buttons">
                                <button type="submit" name="add-to-cart" value="<?php echo esc_attr($product->get_id()); ?>" class="single_add_to_cart_button button alt">
                                    <?php esc_html_e('Adicionar ao carrinho', 'dandra'); ?>
                                </button>
                                <button type="button" id="dandra-buy-now" class="buy-now-button button" data-product-id="<?php echo esc_attr($product->get_id()); ?>" data-checkout-url="<?php echo esc_url(wc_get_checkout_url()); ?>" data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"<?php echo wp_get_referer() ? '' : ''; ?>>
                                    <?php esc_html_e('Comprar Agora', 'dandra'); ?>
                                </button>
                            </div>
                        </form>
                    <?php else : ?>
                        <div class="dandra-variations">
                            <?php woocommerce_template_single_add_to_cart(); ?>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <p class="stock out-of-stock"><?php esc_html_e('Fora de estoque', 'dandra'); ?></p>
                <?php endif; ?>

<!-- Cálculo de frete -->
<?php if ($product->needs_shipping() && ($product->is_type('simple') || $product->is_type('variable'))) : ?>
    <section class="dandra-shipping" aria-labelledby="dandra-shipping-title">
        <h2 id="dandra-shipping-title" class="dandra-shipping-title">
            <?php esc_html_e('Calcular frete e prazo', 'dandra'); ?>
        </h2>

        <p class="dandra-shipping-description">
            <?php esc_html_e('Informe seu CEP para consultar as opções de entrega deste produto.', 'dandra'); ?>
        </p>

        <form
            id="dandra-shipping-form"
            class="dandra-shipping-form"
            data-product-id="<?php echo esc_attr($product->get_id()); ?>"
            data-product-type="<?php echo esc_attr($product->get_type()); ?>"
            novalidate
        >
            <label for="dandra-shipping-cep" class="screen-reader-text">
                <?php esc_html_e('CEP de entrega', 'dandra'); ?>
            </label>

            <input
                id="dandra-shipping-cep"
                name="cep"
                type="text"
                inputmode="numeric"
                autocomplete="postal-code"
                maxlength="9"
                placeholder="00000-000"
                required
            >

            <button type="submit">
                <?php esc_html_e('Calcular', 'dandra'); ?>
            </button>
        </form>

        <div
            id="dandra-shipping-result"
            class="dandra-shipping-result"
            role="status"
            aria-live="polite"
        ></div>
    </section>
<?php endif; ?>
                <!-- Meta -->
                <div class="dandra-product-meta">
                    <?php if (wc_product_sku_enabled() && $product->get_sku()) : ?>
                        <span class="sku_wrapper"><?php esc_html_e('SKU:', 'dandra'); ?> <span class="sku"><?php echo esc_html($product->get_sku()); ?></span></span>
                    <?php endif; ?>
                    <span class="posted_in"><?php echo wc_get_product_category_list($product->get_id(), ', ', '<span class="cat-label">' . _n('Categoria:', 'Categorias:', count($product->get_category_ids()), 'dandra') . '</span> ', ''); ?></span>
                </div>
            </div>
        </div>

        <!-- Descrição -->
        <section class="dandra-product-section dandra-product-description">
            <h2 class="dandra-product-section-title"><?php esc_html_e('Descrição do Produto', 'dandra'); ?></h2>
            <div class="entry-content">
                <?php the_content(); ?>
            </div>
        </section>

        <!-- Características técnicas -->
        <?php
        $attributes = $product->get_attributes();
        if (!empty($attributes)) :
        ?>
            <section class="dandra-product-section dandra-product-attributes">
                <h2 class="dandra-product-section-title"><?php esc_html_e('Características Técnicas', 'dandra'); ?></h2>
                <table class="woocommerce-product-attributes shop_attributes">
                    <tbody>
                        <?php foreach ($attributes as $attribute) : ?>
                            <tr>
                                <th><?php echo esc_html(wc_attribute_label($attribute->get_name())); ?></th>
                                <td>
                                    <?php
                                    $values = array();
                                    if ($attribute->is_taxonomy()) {
                                        $terms = $attribute->get_terms();
                                        if (!is_wp_error($terms) && is_array($terms)) {
                                            foreach ($terms as $term) {
                                                $values[] = esc_html($term->name);
                                            }
                                        }
                                    } else {
                                        $options = (array) $attribute->get_options();
                                        $values  = array_map('esc_html', array_map('trim', $options));
                                    }
                                    echo implode(', ', $values);
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>

        <!-- Avaliações -->
        <?php if (comments_open() || get_comments_number()) : ?>
            <section class="dandra-product-section dandra-product-reviews">
                <h2 class="dandra-product-section-title"><?php esc_html_e('Avaliações', 'dandra'); ?></h2>
                <?php
                try {
                    comments_template();
                } catch (\Throwable $e) {
                    error_log('Dandra [avaliacoes]: ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine());
                    if (current_user_can('manage_options')) {
                        echo '<p class="woocommerce-noreviews">Erro ao carregar avaliações: ' . esc_html($e->getMessage()) . '</p>';
                    }
                }
                ?>
            </section>
        <?php endif; ?>

        <!-- Produtos Relacionados -->
        <?php woocommerce_output_related_products(); ?>

    </div>
</div>



<?php /* Comprar Agora: inline para nao depender de cache de JS */ ?>
<script>
(function () {
    'use strict';
    var btn = document.getElementById('dandra-buy-now');
    if (!btn || btn.dataset.bound) return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', function () {
        var qtyEl = document.querySelector('form.cart input.qty');
        var qty = qtyEl ? parseInt(qtyEl.value, 10) : 1;
        if (!qty || qty < 1) qty = 1;

        var ajaxUrl = btn.getAttribute('data-ajax-url') || ((window.dandra && dandra.ajaxUrl) || '/wp-admin/admin-ajax.php');
        var checkoutUrl = btn.getAttribute('data-checkout-url');
        var productId = btn.getAttribute('data-product-id');
        var nonce = (window.dandra && dandra.nonce) || '';

        var oldText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Processando...';

        var fd = new FormData();
        fd.append('action', 'dandra_add_to_cart');
        fd.append('product_id', productId);
        fd.append('qty', qty);
        fd.append('nonce', nonce);

        fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.success) {
                    if (document.body) {
                        document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));
                    }
                    window.location.href = checkoutUrl;
                } else {
                    alert((d && d.data) ? d.data : 'Erro ao processar. Tente novamente.');
                    btn.disabled = false;
                    btn.textContent = oldText;
                }
            })
            .catch(function () {
                /* fallback: o proprio WooCommerce adiciona e leva ao checkout */
                window.location.href = checkoutUrl + '?add-to-cart=' + productId;
            });
    });
})();
</script>

<?php do_action('woocommerce_after_single_product'); ?>
