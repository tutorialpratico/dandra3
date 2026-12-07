<?php
/**
 * Product Schema (JSON-LD) - Dandra
 *
 * Gera schema.org/Product automático em toda página de produto:
 * - Desativa o schema nativo do WooCommerce (evita duplicação)
 * - Cede para Yoast SEO / Rank Math se ativos
 * - Inclui: nome, galeria completa de imagens, descrição, SKU, marca,
 *   oferta (preço BRL, disponibilidade, validade +30 dias) e
 *   aggregateRating quando o produto tem avaliações
 *
 * @package Dandra
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Verifica se o schema do tema deve ser emitido nesta página
 */
function dandra_schema_product_active() {
    if (!function_exists('is_product') || !is_product()) {
        return false;
    }

    // Cede para plugins SEO que já geram Product schema
    if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION')) {
        return false;
    }

    return true;
}

/**
 * Desativa o schema nativo do WooCommerce nas páginas de produto
 */
add_action('template_redirect', 'dandra_disable_wc_product_schema', 0);
function dandra_disable_wc_product_schema() {
    if (!dandra_schema_product_active()) {
        return;
    }
    if (class_exists('WooCommerce') && WC()->structured_data) {
        remove_action('wp_footer', array(WC()->structured_data, 'output_structured_data'), 10);
    }
}

/**
 * Mapeia o status de estoque do WC para schema.org
 */
function dandra_schema_availability($product) {
    if ($product->is_on_backorder()) {
        return 'https://schema.org/BackOrder';
    }
    return $product->is_in_stock()
        ? 'https://schema.org/InStock'
        : 'https://schema.org/OutOfStock';
}

/**
 * Emite o JSON-LD do produto
 */
add_action('wp_head', 'dandra_output_product_schema', 5);
function dandra_output_product_schema() {
    if (!dandra_schema_product_active()) {
        return;
    }

    $product = wc_get_product(get_the_ID());
    if (!$product) {
        return;
    }

    // ========================================
    // Imagens (galeria completa + principal)
    // ========================================
    $image_ids   = $product->get_gallery_image_ids();
    $main_img_id = $product->get_image_id();
    if ($main_img_id) {
        array_unshift($image_ids, $main_img_id);
    }
    $images = array();
    foreach ($image_ids as $img_id) {
        $img_url = wp_get_attachment_image_url($img_id, 'full');
        if ($img_url) {
            $images[] = esc_url_raw($img_url);
        }
    }

    // ========================================
    // Descrição (sem HTML, sem shortcodes)
    // ========================================
    $raw_desc    = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
    $description = wp_strip_all_tags(strip_shortcodes($raw_desc));

    // ========================================
    // Oferta
    // ========================================
    $offer = array(
        '@type'           => 'Offer',
        'url'             => esc_url_raw(get_permalink($product->get_id())),
        'priceCurrency'   => 'BRL',
        'availability'    => dandra_schema_availability($product),
        'itemCondition'   => 'https://schema.org/NewCondition',
        'priceValidUntil' => gmdate('Y-m-d', strtotime('+30 days')),
    );

    if ($product->is_type('variable')) {
        // Produto variável: AggregateOffer com faixa de preço
        $offer['@type']      = 'AggregateOffer';
        $offer['lowPrice']   = wc_format_decimal($product->get_variation_price('min'), wc_get_price_decimals());
        $offer['highPrice']  = wc_format_decimal($product->get_variation_price('max'), wc_get_price_decimals());
        $offer['offerCount'] = count($product->get_children());
    } else {
        $offer['price'] = wc_format_decimal($product->get_price(), wc_get_price_decimals());
    }

    // ========================================
    // Monta o schema
    // ========================================
    $schema = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => wp_strip_all_tags($product->get_name()),
        'description' => $description,
        'offers'      => $offer,
        'brand'       => array(
            '@type' => 'Brand',
            'name'  => sanitize_text_field(get_bloginfo('name')),
        ),
    );

    if ($images) {
        $schema['image'] = count($images) === 1 ? $images[0] : $images;
    }

    $sku = $product->get_sku();
    if ($sku) {
        $schema['sku'] = sanitize_text_field($sku);
    }

    // ========================================
    // Avaliações (somente se houver reviews)
    // ========================================
    $review_count = $product->get_review_count();
    if ($review_count > 0) {
        $schema['aggregateRating'] = array(
            '@type'       => 'AggregateRating',
            'ratingValue' => wc_format_decimal($product->get_average_rating(), 2),
            'reviewCount' => absint($review_count),
        );
    }

    // Remove campos vazios antes de emitir
    $schema = array_filter($schema, function ($value) {
        return $value !== '' && $value !== null;
    });

    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}
