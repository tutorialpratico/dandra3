<?php
/**
 * Template Part: Newsletter Section
 */
?>
<section class="newsletter">
    <div class="container">
        <div class="newsletter-box">
            <div class="newsletter-copy">
                <h2><?php esc_html_e('Receba novidades e 10% OFF', 'dandra'); ?></h2>
                <p><?php esc_html_e('Cadastre-se e receba seu cupom para a primeira compra.', 'dandra'); ?></p>
            </div>
            <form class="newsletter-form" action="#" method="post" onsubmit="event.preventDefault(); alert('<?php echo esc_js(__('Cadastro realizado!', 'dandra')); ?>');">
                <label class="sr-only" for="dandra-newsletter-email"><?php esc_html_e('Seu melhor e-mail', 'dandra'); ?></label>
                <input id="dandra-newsletter-email" type="email" placeholder="<?php esc_attr_e('Seu melhor e-mail', 'dandra'); ?>" required>
                <button class="btn btn-primary" type="submit"><?php esc_html_e('Quero meu cupom', 'dandra'); ?></button>
            </form>
        </div>
    </div>
</section>
