<?php
/**
 * Footer do tema
 * Inclui: Footer Widgets, Footer Bottom, Menu Mobile, WhatsApp, +18 e Cookies
 */
?>
    </div><!-- #content -->

    <!-- Footer Widgets -->
    <?php get_template_part('template-parts/footer/footer-widgets'); ?>

    <!-- Footer Bottom -->
    <?php get_template_part('template-parts/footer/footer-bottom'); ?>

    <!-- Menu Mobile Fixo -->
    <?php get_template_part('template-parts/components/mobile-nav'); ?>

    <!-- Botão Flutuante WhatsApp -->
    <?php
    $whatsapp_number = preg_replace('/\D/', '', dandra_opt('whatsapp_number'));
    if (dandra_opt('whatsapp_enable', '1') && $whatsapp_number) :
        $whatsapp_url = 'https://wa.me/55' . $whatsapp_number;
    ?>
        <a class="dandra-whatsapp" href="<?php echo esc_url($whatsapp_url); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e('Falar no WhatsApp', 'dandra'); ?>">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        </a>
    <?php endif; ?>

    <!-- Balão de Conteúdo +18 -->
    <?php if (dandra_opt('adult_enable', '1')) : ?>
        <div class="dandra-adult-badge" id="dandra-adult-badge" role="note">
            <strong>+18</strong>
            <span><?php echo esc_html(dandra_opt('adult_text', __('Conteúdo adulto +18', 'dandra'))); ?></span>
            <button type="button" id="dandra-adult-close" aria-label="<?php esc_attr_e('Fechar aviso', 'dandra'); ?>">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Banner de Consentimento de Cookies -->
    <?php if (dandra_opt('cookie_enable', '1')) :
        $cookie_text   = dandra_opt('cookie_text', __('Utilizamos cookies para melhorar sua experiência, analisar o tráfego e personalizar conteúdo. Ao continuar navegando, você concorda com o uso de cookies.', 'dandra'));
        $cookie_button = dandra_opt('cookie_button', __('Aceitar', 'dandra'));
        $policy_url    = dandra_opt('cookie_policy_url');
    ?>
        <div class="dandra-cookie" id="dandra-cookie" role="dialog" aria-label="<?php esc_attr_e('Consentimento de cookies', 'dandra'); ?>" hidden>
            <div class="dandra-cookie-inner">
                <p class="dandra-cookie-text">
                    <?php echo esc_html($cookie_text); ?>
                    <?php if ($policy_url) : ?>
                        <a href="<?php echo esc_url($policy_url); ?>"><?php esc_html_e('Saiba mais', 'dandra'); ?></a>
                    <?php endif; ?>
                </p>
                <div class="dandra-cookie-actions">
                    <button type="button" class="dandra-cookie-accept" id="dandra-cookie-accept"><?php echo esc_html($cookie_button); ?></button>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div><!-- #page -->

<?php wp_footer(); ?>

</body>
</html>
