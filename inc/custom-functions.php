<?php
/**
 * Custom Functions - Dandra
 */

/**
 * Fallback do form de busca de produtos caso WooCommerce não esteja ativo
 */
if (!defined('ABSPATH')) {
    exit;
}
if (!function_exists('get_product_search_form')) {
    function get_product_search_form() {
        get_search_form();
    }
}

/**
 * Sanitiza e retorna o texto da top bar do Customizer
 */
function dandra_get_topbar_message() {
    return get_theme_mod('dandra_topbar_message', __('Entrega discreta e frete grátis para compras acima de R$ 199', 'dandra'));
}

/**
 * Adiciona classes ao body
 */
function dandra_body_classes($classes) {
    // Classe para dispositivos móveis
    if (wp_is_mobile()) {
        $classes[] = 'is-mobile';
    }

    return $classes;
}
add_filter('body_class', 'dandra_body_classes');

/**
 * Schema.org JSON-LD para a organização (SEO)
 */
function dandra_schema_org() {
    if (!is_front_page()) {
        return;
    }

    $schema = array(
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        'name'     => get_bloginfo('name'),
        'url'      => home_url('/'),
        'logo'     => array(
            '@type' => 'ImageObject',
            'url'   => get_theme_mod('custom_logo') ? wp_get_attachment_image_url(get_theme_mod('custom_logo'), 'full') : '',
        ),
    );

    echo '<script type="application/ld+json">' . wp_json_encode($schema) . '</script>' . "
";
}
add_action('wp_head', 'dandra_schema_org');

/**
 * Remove emoji scripts para performance
 */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_styles', 'print_emoji_styles');

/**
 * Defer non-critical JS
 */
function dandra_defer_scripts($tag, $handle) {
    $defer_handles = array('dandra-slider', 'dandra-mobile-menu', 'dandra-ajax-cart');

    if (in_array($handle, $defer_handles, true)) {
        return str_replace(' src', ' defer src', $tag);
    }

    return $tag;
}
add_filter('script_loader_tag', 'dandra_defer_scripts', 10, 2);

/**
 * Adiciona preload da fonte Inter
 */
function dandra_resource_hints($hints, $relation_type) {
    if ('preconnect' === $relation_type) {
        $hints[] = array(
            'href'        => 'https://fonts.gstatic.com',
            'crossorigin' => 'anonymous',
        );
        $hints[] = 'https://fonts.googleapis.com';
    }
    return $hints;
}
add_filter('wp_resource_hints', 'dandra_resource_hints', 10, 2);

/**
 * Adiciona loading="lazy" às imagens do conteúdo
 */
function dandra_lazy_load_images($content) {
    if (is_admin()) {
        return $content;
    }

    return preg_replace('/<img(?!.*loading=)([^>]+)>/', '<img loading="lazy"\1>', $content);
}
add_filter('the_content', 'dandra_lazy_load_images');
