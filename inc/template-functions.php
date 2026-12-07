<?php
/**
 * Template Functions - Dandra
 */

/**
 * Retorna o HTML do logo/brand
 */
if (!defined('ABSPATH')) {
    exit;
}
function dandra_brand() {
    if (has_custom_logo()) {
        the_custom_logo();
        return;
    }
    ?>
    <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php esc_attr_e('dandra, página inicial', 'dandra'); ?>">
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                <path d="M5 8h14l-1 12H6L5 8Z"/>
                <path d="M9 9V6a3 3 0 0 1 6 0v3"/>
            </svg>
        </span>
        dan<em>dra</em>
    </a>
    <?php
}

/**
 * Retorna as categorias de produto mais populares
 */
function dandra_get_product_categories($number = 6) {
    return get_terms(array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'number'     => $number,
        'parent'     => 0,
        'orderby'    => 'count',
        'order'      => 'DESC',
    ));
}

/**
 * Verifica se estamos na página inicial estática
 */
function dandra_is_front_page() {
    return is_front_page() && !is_home();
}

/**
 * Fallback do searchform
 */
function dandra_search_form($form) {
    $form = '<form role="search" method="get" class="search-form search" action="' . esc_url(home_url('/')) . '">
        <span class="sr-only">' . esc_html__('Buscar por:', 'dandra') . '</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/></svg>
        <input type="search" class="search-field" placeholder="' . esc_attr__('Busque por produtos, marcas ou categorias', 'dandra') . '" value="' . get_search_query() . '" name="s" />
    </form>';
    return $form;
}
add_filter('get_search_form', 'dandra_search_form');


/**
 * ========================================
 * HELPERS SEGUROS PARA WOOCOMMERCE
 * Evitam fatal error quando o plugin está inativo
 * ========================================
 */

/**
 * Verifica se o WooCommerce está ativo
 */
function dandra_woo_active() {
    return class_exists('WooCommerce');
}

/**
 * URL do carrinho com fallback
 */
function dandra_get_cart_url() {
    if (dandra_woo_active() && function_exists('wc_get_cart_url')) {
        return wc_get_cart_url();
    }
    return home_url('/carrinho/');
}

/**
 * URL da página da loja. Nunca devolve a home.
 *
 * Se a página da loja estiver vazia ou apontando para a própria página inicial
 * (configuração comum em localhost), usa o arquivo de produtos e, por fim, a
 * página pública "Recém-chegados" criada pelo tema.
 */

function dandra_get_shop_url() {
    $home    = untrailingslashit(home_url('/'));
    $is_home = function ($url) use ($home) {
        return !$url || untrailingslashit($url) === $home;
    };

    if (dandra_woo_active() && function_exists('wc_get_page_id')) {
        $shop_id  = (int) wc_get_page_id('shop');
        $front_id = (int) get_option('page_on_front');

        if ($shop_id > 0 && $shop_id !== $front_id) {
            $url = get_permalink($shop_id);
            if (!$is_home($url)) {
                return $url;
            }
        }

        if (function_exists('get_post_type_archive_link')) {
            $url = get_post_type_archive_link('product');
            if (!$is_home($url)) {
                return $url;
            }
        }
    }

    if (function_exists('dandra_get_collection_url')) {
        $url = dandra_get_collection_url('latest');
        if (!$is_home($url)) {
            return $url;
        }
    }

    return add_query_arg('post_type', 'product', home_url('/'));
}

/**

/**
 * URL da minha conta com fallback
 */
function dandra_get_account_url() {
    if (dandra_woo_active()) {
        $account_id = get_option('woocommerce_myaccount_page_id');
        if ($account_id > 0) {
            return get_permalink($account_id);
        }
    }
    return home_url('/minha-conta/');
}

/**
 * Contagem de itens do carrinho com fallback
 */
function dandra_get_cart_count() {
    if (dandra_woo_active() && WC() && WC()->cart) {
        return WC()->cart->get_cart_contents_count();
    }
    return 0;
}
