<?php
/**
 * Template Part: Footer Bottom (texto na cor preta)
 */
$payments = dandra_opt('footer_payments', __('Compra segura · Pix · Cartões · Boleto', 'dandra'));
?>
<div class="footer-bottom">
    <div class="container footer-bottom-row">
        <span>&copy; <?php echo esc_html(date('Y')); ?> dandra. <?php esc_html_e('Todos os direitos reservados.', 'dandra'); ?></span>
        <?php if ($payments) : ?>
            <span><?php echo esc_html($payments); ?></span>
        <?php endif; ?>
    </div>
</div>
