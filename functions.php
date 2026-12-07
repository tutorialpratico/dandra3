<?php
/**
 * Dandra Theme Functions
 */

if (!defined('ABSPATH')) {
    exit;
}

define('DANDRA_VERSION', '1.2.1');
define('DANDRA_DIR', get_template_directory());
define('DANDRA_URI', get_template_directory_uri());

function dandra_setup() {
    load_theme_textdomain('dandra', DANDRA_DIR . '/languages');
    add_theme_support('title-tag');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('custom-logo', array('height' => 100, 'width' => 400, 'flex-height' => true, 'flex-width' => true));
    add_theme_support('custom-background');
    add_theme_support('post-thumbnails');
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');
    add_theme_support('editor-styles');
    add_editor_style('assets/css/editor-style.css');

    register_nav_menus(array(
        'primary'  => __('Menu Principal', 'dandra'),
        'mobile'   => __('Menu Mobile', 'dandra'),
        'footer-1' => __('Footer - Institucional', 'dandra'),
        'footer-2' => __('Footer - Atendimento', 'dandra'),
        'footer-3' => __('Footer - Minha Conta', 'dandra'),
    ));

    add_image_size('dandra-product', 600, 650, true);
    add_image_size('dandra-category', 400, 290, true);
    add_image_size('dandra-hero', 1920, 800, true);
}
add_action('after_setup_theme', 'dandra_setup');

function dandra_content_width() {
    $GLOBALS['content_width'] = 1200;
}
add_action('after_setup_theme', 'dandra_content_width');

function dandra_widgets_init() {
    register_sidebar(array(
        'name'          => __('Sidebar Blog', 'dandra'),
        'id'            => 'sidebar-blog',
        'description'   => __('Sidebar para páginas de blog', 'dandra'),
        'before_widget' => '<div class="widget %2$s">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title">',
        'after_title'   => '</h3>',
    ));

    for ($i = 1; $i <= 3; $i++) {
        register_sidebar(array(
            'name'          => sprintf(__('Footer Widget %d', 'dandra'), $i),
            'id'            => 'footer-' . $i,
            'description'   => __('Coluna do footer', 'dandra'),
            'before_widget' => '<div class="footer-widget %2$s">',
            'after_widget'  => '</div>',
            'before_title'  => '<h3 class="footer-widget-title">',
            'after_title'   => '</h3>',
        ));
    }
}
add_action('widgets_init', 'dandra_widgets_init');

function dandra_scripts() {
    wp_enqueue_style('dandra-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;900&display=swap', array(), null);
    wp_enqueue_style('dandra-style', get_stylesheet_uri(), array(), DANDRA_VERSION);
    wp_enqueue_style('dandra-main', DANDRA_URI . '/assets/css/main.css', array('dandra-style'), DANDRA_VERSION);
    wp_enqueue_style('dandra-header', DANDRA_URI . '/assets/css/header.css', array('dandra-main'), DANDRA_VERSION);
    wp_enqueue_style('dandra-footer', DANDRA_URI . '/assets/css/footer.css', array('dandra-main'), DANDRA_VERSION);
    wp_enqueue_style('dandra-home', DANDRA_URI . '/assets/css/home.css', array('dandra-main'), DANDRA_VERSION);

    if (class_exists('WooCommerce')) {
        wp_enqueue_style('dandra-woocommerce', DANDRA_URI . '/assets/css/woocommerce.css', array('dandra-style'), DANDRA_VERSION);
    }

    wp_enqueue_style('dandra-responsive', DANDRA_URI . '/assets/css/responsive.css', array('dandra-main'), DANDRA_VERSION);
    wp_enqueue_style('dandra-extras', DANDRA_URI . '/assets/css/extras.css', array('dandra-responsive'), DANDRA_VERSION);

    if (class_exists('WooCommerce')) {
        wp_enqueue_style('dandra-price-display', DANDRA_URI . '/assets/css/price-display.css', array('dandra-extras'), DANDRA_VERSION);
    }

    // Visual do Asaas no checkout, usando as variaveis do tema.
    // Nao dependemos do handle `woo-asaas-store`: a especificidade dos seletores
    // garante a sobrescrita mesmo se a ordem dos enqueues mudar.
    if (class_exists('WooCommerce') && function_exists('dandra_pd_asaas_active') && dandra_pd_asaas_active()) {
        $dandra_asaas_pages = (function_exists('is_checkout') && is_checkout())
            || (function_exists('is_order_received_page') && is_order_received_page())
            || (function_exists('is_wc_endpoint_url') && (is_wc_endpoint_url('order-pay') || is_wc_endpoint_url('view-order')));

        if ($dandra_asaas_pages) {
            wp_enqueue_style(
                'dandra-asaas-checkout',
                DANDRA_URI . '/assets/css/asaas-checkout.css',
                array('dandra-woocommerce', 'dandra-extras'),
                DANDRA_VERSION
            );
        }
    }


    wp_enqueue_script('dandra-main', DANDRA_URI . '/assets/js/main.js', array('jquery'), DANDRA_VERSION, true);

    if (is_front_page()) {

        wp_enqueue_script('dandra-slider', DANDRA_URI . '/assets/js/slider.js', array(), DANDRA_VERSION, true);
    }

    wp_enqueue_script('dandra-mobile-menu', DANDRA_URI . '/assets/js/mobile-menu.js', array(), DANDRA_VERSION, true);

    if (class_exists('WooCommerce')) {
        wp_enqueue_script('dandra-ajax-cart', DANDRA_URI . '/assets/js/ajax-cart.js', array('dandra-main'), DANDRA_VERSION, true);
    }

    wp_enqueue_script('dandra-extras', DANDRA_URI . '/assets/js/extras.js', array('dandra-main'), DANDRA_VERSION, true);

    if (class_exists('WooCommerce') && function_exists('is_product') && is_product()) {
        wp_enqueue_script('dandra-price-display', DANDRA_URI . '/assets/js/price-display.js', array('dandra-main', 'jquery'), DANDRA_VERSION, true);
    }


    wp_localize_script('dandra-main', 'dandra', array(
        'ajaxUrl'   => admin_url('admin-ajax.php'),
        'nonce'     => wp_create_nonce('dandra_nonce'),
        'homeUrl'   => home_url('/'),
        'ajaxText'  => __('Adicionando...', 'dandra'),
        'addedText' => __('Adicionado!', 'dandra'),
        'cartText'  => __('Adicionar ao carrinho', 'dandra'),
        'errorText' => __('Erro', 'dandra'),
    ));
}
add_action('wp_enqueue_scripts', 'dandra_scripts');

require_once DANDRA_DIR . '/inc/customizer.php';
require_once DANDRA_DIR . '/inc/woocommerce-setup.php';
require_once DANDRA_DIR . '/inc/custom-functions.php';
require_once DANDRA_DIR . '/inc/template-functions.php';
require_once DANDRA_DIR . '/inc/admin-settings.php';
require_once DANDRA_DIR . '/inc/schema-product.php';
require_once DANDRA_DIR . '/inc/class-dandra-nav-walker.php';
require_once DANDRA_DIR . '/inc/price-display.php'; // Preço no Pix + parcelamento Asaas
require_once DANDRA_DIR . '/inc/home-collections.php'; // Páginas de coleção (/categorias/, /mais-desejados/, /recentes/)

function dandra_woocommerce_support() {
    add_theme_support('woocommerce', array(
        'thumbnail_image_width' => 400,
        'single_image_width'    => 600,
        'product_grid'          => array(
            'default_rows'    => 3,
            'min_rows'        => 1,
            'default_columns' => 4,
            'min_columns'     => 1,
            'max_columns'     => 6,
        ),
    ));

    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
}
add_action('after_setup_theme', 'dandra_woocommerce_support');

/**
 * Busca exibe apenas produtos
 */
add_action('pre_get_posts', function ($query) {
    if (!is_admin() && $query->is_main_query() && $query->is_search()) {
        $query->set('post_type', 'product');
        $query->set('posts_per_page', 24);
    }
});

/* ========================================
   HARDENING DE SEGURANÇA
   ======================================== */

/**
 * Headers de segurança HTTP (front-end apenas)
 */
add_action('send_headers', function () {
    if (is_admin() || defined('DOING_AJAX')) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
});

/**
 * Remove a versão do WordPress do cabeçalho (reconhecimento de versão)
 */
remove_action('wp_head', 'wp_generator');

/**
 * Remove versões de scripts/styles no front (previne enumeração de versões)
 */
add_filter('style_loader_src', 'dandra_remove_ver_param', 999);
add_filter('script_loader_src', 'dandra_remove_ver_param', 999);
function dandra_remove_ver_param($src) {
    if (is_admin() || strpos($src, 'ver=') === false) {
        return $src;
    }
    return remove_query_arg('ver', $src);
}
