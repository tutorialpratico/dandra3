<?php
/**
 * Template override: busca de produtos (lupa a direita, fundo branco)
 */
if (!defined('ABSPATH')) {
    exit;
}

$index = isset($index) ? absint($index) : 0;
?>
<form role="search" method="get" class="search woocommerce-product-search" action="<?php echo esc_url(home_url('/')); ?>">
    <label class="screen-reader-text" for="woocommerce-product-search-field-<?php echo $index; ?>">
        <?php esc_html_e('Buscar produtos:', 'dandra'); ?>
    </label>
    <input type="search"
           id="woocommerce-product-search-field-<?php echo $index; ?>"
           class="search-field"
           placeholder="<?php echo esc_attr__('Buscar produtos…', 'dandra'); ?>"
           value="<?php echo get_search_query(); ?>"
           name="s"
           autocomplete="off" />
    <input type="hidden" name="post_type" value="product" />
    <button type="submit" class="search-submit" aria-label="<?php esc_attr_e('Buscar', 'dandra'); ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
            <circle cx="11" cy="11" r="7"/>
            <path d="m20 20-3.5-3.5"/>
        </svg>
    </button>
</form>
