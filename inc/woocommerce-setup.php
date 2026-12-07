<?php
/**
 * WooCommerce Setup and Customizations - Dandra
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!class_exists('WooCommerce')) {
    return;
}

remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);

add_action('woocommerce_before_main_content', 'dandra_woocommerce_wrapper_start', 10);
add_action('woocommerce_after_main_content', 'dandra_woocommerce_wrapper_end', 10);

function dandra_woocommerce_wrapper_start() {
    echo '<main id="primary" class="site-main woocommerce-main"><div class="container">';
}

function dandra_woocommerce_wrapper_end() {
    echo '</div></main>';
}

add_filter('loop_shop_columns', function() { return 4; });
add_filter('loop_shop_per_page', function() { return 12; });

remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);

add_filter('woocommerce_breadcrumb_defaults', function($defaults) {
    $defaults['delimiter']   = ' &rsaquo; ';
    $defaults['wrap_before'] = '<nav class="breadcrumb" aria-label="' . __('Breadcrumb', 'dandra') . '">';
    $defaults['wrap_after']  = '</nav>';
    return $defaults;
});

/**
 * AJAX Add to Cart
 */
add_action('wp_ajax_dandra_add_to_cart', 'dandra_ajax_add_to_cart');
add_action('wp_ajax_nopriv_dandra_add_to_cart', 'dandra_ajax_add_to_cart');

function dandra_ajax_add_to_cart() {
    check_ajax_referer('dandra_nonce', 'nonce');

    if (!WC()->cart) {
        wp_send_json_error(__('WooCommerce não está ativo.', 'dandra'), 400);
    }

    $product_id = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;
    $qty        = isset($_POST['qty']) ? absint(wp_unslash($_POST['qty'])) : 1;
    $qty        = max(1, min(99, $qty)); // Limite anti-abuso

    // Validação real do produto: existe, é comprável e tem estoque
    $product = wc_get_product($product_id);
    if (!$product || !$product->is_purchasable() || !$product->is_in_stock()) {
        wp_send_json_error(__('Produto indisponível.', 'dandra'), 400);
    }

    if (!$product->has_enough_stock($qty)) {
        wp_send_json_error(__('Quantidade indisponível em estoque.', 'dandra'), 400);
    }

    $added = WC()->cart->add_to_cart($product_id, $qty);

    if (!$added) {
        wp_send_json_error(__('Não foi possível adicionar o produto.', 'dandra'), 400);
    }

    wp_send_json_success(array(
        'cart_count' => WC()->cart->get_cart_contents_count(),
        'message'    => __('Produto adicionado ao carrinho!', 'dandra'),
    ));
}

add_filter('woocommerce_add_to_cart_fragments', function($fragments) {
    $count = dandra_get_cart_count();

    // Badge do header (desktop)
    ob_start();
    ?>
    <span class="badge"><?php echo esc_html($count); ?></span>
    <?php
    $fragments['a.action[href*="cart"] .badge'] = ob_get_clean();

    // Badge do menu mobile fixo
    $fragments['.mobile-cart-link .mobile-cart-badge'] = '<span class="badge mobile-cart-badge' . ($count > 0 ? '' : ' badge-hidden') . '">' . esc_html($count) . '</span>';

    return $fragments;
});

/**
 * Redirect: "Comprar Agora" vai direto para o checkout
 */
add_filter('woocommerce_add_to_cart_redirect', 'dandra_add_to_cart_redirect', 999);
function dandra_add_to_cart_redirect($url) {
    if (wp_doing_ajax()) {
        return false;
    }
if (isset($_REQUEST['dandra_buy_now']) && '1' === sanitize_text_field(wp_unslash($_REQUEST['dandra_buy_now']))) {
    return wc_get_checkout_url();
}
    return $url;
}

/**
 * Botão "Comprar Agora" no formulário de variações
 * (produtos simples já recebem o botão direto no template)
 */
add_action('woocommerce_after_add_to_cart_button', function() {
    echo '<button type="submit" name="dandra_buy_now" value="1" class="buy-now-button button">' . esc_html__('Comprar Agora', 'dandra') . '</button>';
});

add_filter('woocommerce_output_related_products_args', function($args) {
    $args['posts_per_page'] = 4;
    $args['columns']        = 4;
    return $args;
});

add_filter('woocommerce_product_thumbnails_columns', function() { return 4; });

/**
 * ========================================
 * CÁLCULO DE FRETE NA PÁGINA DO PRODUTO
 * ========================================
 */

/**
 * Mapeia CEP para UF (faixas de CEP brasileiras)
 */
function dandra_cep_to_state($cep) {
    $cep = preg_replace('/\D/', '', $cep);
    if (strlen($cep) !== 8) {
        return '';
    }
    $n = (int) substr($cep, 0, 5);

    $ranges = array(
        'SP' => array(array(1000, 19999)),
        'RJ' => array(array(20000, 28999)),
        'ES' => array(array(29000, 29999)),
        'MG' => array(array(30000, 39999)),
        'BA' => array(array(40000, 48999)),
        'SE' => array(array(49000, 49999)),
        'PE' => array(array(50000, 56999)),
        'AL' => array(array(57000, 57999)),
        'PB' => array(array(58000, 58999)),
        'RN' => array(array(59000, 59999)),
        'CE' => array(array(60000, 63999)),
        'PI' => array(array(64000, 64999)),
        'MA' => array(array(65000, 65999)),
        'PA' => array(array(66000, 68899)),
        'AP' => array(array(68900, 68999)),
        'AM' => array(array(69000, 69299), array(69400, 69899)),
        'RR' => array(array(69300, 69399)),
        'AC' => array(array(69900, 69999)),
        'DF' => array(array(70000, 72799), array(73000, 73699)),
        'GO' => array(array(72800, 72999), array(73700, 76799)),
        'TO' => array(array(77000, 77999)),
        'MT' => array(array(78000, 78899)),
        'MS' => array(array(79000, 79999)),
        'PR' => array(array(80000, 87999)),
        'SC' => array(array(88000, 89999)),
        'RS' => array(array(90000, 99999)),
    );

    foreach ($ranges as $uf => $faixas) {
        foreach ($faixas as $faixa) {
            if ($n >= $faixa[0] && $n <= $faixa[1]) {
                return $uf;
            }
        }
    }
    return '';
}

/**
 * AJAX: calcula frete para o produto na página
 */
add_action('wp_ajax_dandra_product_shipping', 'dandra_product_shipping');
add_action('wp_ajax_nopriv_dandra_product_shipping', 'dandra_product_shipping');

function dandra_product_shipping() {
    check_ajax_referer('dandra_nonce', 'nonce');

    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    $qty        = isset($_POST['qty']) ? max(1, absint($_POST['qty'])) : 1;
    $cep        = isset($_POST['cep']) ? preg_replace('/\D/', '', sanitize_text_field(wp_unslash($_POST['cep']))) : '';

    $product = wc_get_product($product_id);

    if (!$product) {
        wp_send_json_error(__('Produto inválido.', 'dandra'));
    }

    if (strlen($cep) !== 8) {
        wp_send_json_error(__('CEP inválido. Digite os 8 dígitos.', 'dandra'));
    }

    $state = dandra_cep_to_state($cep);
    if (!$state) {
        wp_send_json_error(__('Não foi possível identificar o estado pelo CEP informado.', 'dandra'));
    }

    // Define localização do cliente para cálculo
    WC()->customer->set_shipping_location('BR', $state, $cep);
    WC()->customer->set_billing_location('BR', $state, $cep);

    WC()->shipping()->reset_shipping();

    $contents_cost = (float) $product->get_price() * $qty;

    $package = array(
        'contents'        => array(
            array(
                'data'     => $product,
                'quantity' => $qty,
            ),
        ),
        'contents_cost'   => $contents_cost,
        'applied_coupons' => array(),
        'user'            => array('ID' => get_current_user_id()),
        'destination'     => array(
            'country'   => 'BR',
            'state'     => $state,
            'postcode'  => $cep,
            'city'      => '',
            'address'   => '',
            'address_2' => '',
        ),
        'cart_subtotal'   => $contents_cost,
    );

    $shipping = WC()->shipping()->calculate_shipping(array($package));
    $rates    = !empty($shipping[0]['rates']) ? $shipping[0]['rates'] : array();

    if (empty($rates)) {
        wp_send_json_error(__('Nenhuma transportadora disponível para este CEP.', 'dandra'));
    }

    ob_start();
    echo '<ul>';
foreach ($rates as $rate) {
    $cost = (float) $rate->get_cost();

    echo '<li>';
    echo '<div class="dandra-shipping-method">';
    echo '<span>' . esc_html($rate->get_label()) . '</span>';

    // Exibe o prazo fornecido pelo WooCommerce Correios.
    do_action('woocommerce_after_shipping_rate', $rate, 0);

    echo '</div>';

    if ($cost <= 0) {
        echo '<span class="dandra-shipping-cost dandra-shipping-free">' . esc_html__('Grátis', 'dandra') . '</span>';
    } else {
        echo '<span class="dandra-shipping-cost">' . wp_kses_post(wc_price($cost)) . '</span>';
    }

    echo '</li>';
}
    echo '</ul>';

    wp_send_json_success(ob_get_clean());
}

/**
 * Mensagem curta de "adicionado ao carrinho"
 */
add_filter('wc_add_to_cart_message', function($message, $product_id = 0, $show_qty = false) {
    return __('Adicionado ao carrinho.', 'dandra');
}, 10, 3);

/**
 * Nao imprime o aviso no topo da pagina de produto (impresso acima do botao no template).
 * Remocao feita em template_redirect porque o WooCommerce registra o hook
 * durante o plugins_loaded (depois do carregamento do tema).
 */
add_action('template_redirect', function() {
    if (!is_product()) {
        return;
    }
    remove_action('woocommerce_before_single_product', 'wc_print_notices', 10);
    remove_action('woocommerce_before_single_product', 'wc_print_notices', 20);
    remove_action('woocommerce_before_single_product', 'wc_print_notices', 5);
}, 0);
