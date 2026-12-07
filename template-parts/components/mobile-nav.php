<?php
/**
 * Template Part: Menu Mobile Fixo
 *
 * Ordem: Início | Categorias | Carrinho (com badge) | Minha conta
 */
$cart_count = dandra_get_cart_count();

// "Categorias" usa a mesma página pública da seção da home.
$categorias_url = function_exists('dandra_get_collection_url')
    ? dandra_get_collection_url('categories')
    : home_url('/categorias/');
?>
<nav class="mobile-nav" aria-label="<?php esc_attr_e('Menu mobile', 'dandra'); ?>">
    <a class="active" href="<?php echo esc_url(home_url('/')); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>
        </svg>
        <?php esc_html_e('Início', 'dandra'); ?>
    </a>
    <a href="<?php echo esc_url($categorias_url); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="4" y="4" width="6" height="6" rx="1"/>
            <rect x="14" y="4" width="6" height="6" rx="1"/>
            <rect x="4" y="14" width="6" height="6" rx="1"/>
            <rect x="14" y="14" width="6" height="6" rx="1"/>
        </svg>
        <?php esc_html_e('Categorias', 'dandra'); ?>
    </a>
    <a class="mobile-cart-link" href="<?php echo esc_url(dandra_get_cart_url()); ?>">
        <span class="mobile-cart-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 4h2l2.3 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.5L21 8H6"/>
                <circle cx="10" cy="20" r="1"/>
                <circle cx="18" cy="20" r="1"/>
            </svg>
            <span class="badge mobile-cart-badge<?php echo $cart_count > 0 ? '' : ' badge-hidden'; ?>"><?php echo esc_html($cart_count); ?></span>
        </span>
        <?php esc_html_e('Carrinho', 'dandra'); ?>
    </a>
    <a href="<?php echo esc_url(dandra_get_account_url()); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="8" r="3.5"/>
            <path d="M4 21c.8-4 3.4-6 8-6s7.2 2 8 6"/>
        </svg>
        <?php echo is_user_logged_in() ? esc_html__('Minha conta', 'dandra') : esc_html__('Entrar/Cadastrar', 'dandra'); ?>
    </a>
</nav>
