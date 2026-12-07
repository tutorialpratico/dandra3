<?php
/**
 * Template override: Dashboard
 *
 * @package Dandra
 * @version 4.4.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$allowed_html = array(
    'a' => array(
        'href' => array(),
    ),
);
?>

<p>
    <?php
    printf(
        /* translators: 1: user display name 2: logout url */
        wp_kses(__('Olá %1$s (não é %1$s? <a href="%2$s">Sair</a>)', 'dandra'), $allowed_html),
        '<strong>' . esc_html($current_user->display_name) . '</strong>',
        esc_url(wc_logout_url())
    );
    ?>
</p>

<p>
    <?php
    printf(
        wp_kses(__('A partir do painel da sua conta você pode ver seus <a href="%1$s">pedidos recentes</a>, gerenciar seus <a href="%2$s">endereços de entrega e cobrança</a> e <a href="%3$s">editar sua senha e detalhes da conta</a>.', 'dandra'), $allowed_html),
        esc_url(wc_get_endpoint_url('orders')),
        esc_url(wc_get_endpoint_url('edit-address')),
        esc_url(wc_get_endpoint_url('edit-account'))
    );
    ?>
</p>

<?php
/**
 * My Account dashboard.
 *
 * @since 2.6.0
 */
do_action('woocommerce_account_dashboard');

/**
 * Deprecated woocommerce_before_my_account action.
 *
 * @deprecated 2.6.0
 */
do_action('woocommerce_before_my_account');

/**
 * Deprecated woocommerce_after_my_account action.
 *
 * @deprecated 2.6.0
 */
do_action('woocommerce_after_my_account');

/* Omit closing PHP tag at the end of PHP files to avoid "headers already sent" issues. */
