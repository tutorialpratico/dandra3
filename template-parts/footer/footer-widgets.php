<?php
/**
 * Template Part: Footer Widgets (administrável via Dandra > Footer)
 */
$footer_logo = dandra_opt('footer_logo');
$footer_text = dandra_opt('footer_text', __('Uma loja acolhedora e discreta para você explorar prazer, autocuidado e bem-estar no seu tempo.', 'dandra'));

/**
 * Renderiza uma coluna de links do footer
 */
function dandra_footer_column($col_key, $label, $menu_location) {
    $links = array();
    for ($i = 1; $i <= 4; $i++) {
        $text = dandra_opt("footer_{$col_key}_{$i}_text");
        $url  = dandra_opt("footer_{$col_key}_{$i}_url");
        if ($text && $url) {
            $links[] = array('text' => $text, 'url' => $url);
        }
    }
    ?>
    <div>
        <h3><?php echo esc_html($label); ?></h3>
        <?php if ($links) : ?>
            <nav class="footer-links">
                <?php foreach ($links as $link) : ?>
                    <a href="<?php echo esc_url($link['url']); ?>"><?php echo esc_html($link['text']); ?></a>
                <?php endforeach; ?>
            </nav>
        <?php elseif (has_nav_menu($menu_location)) : ?>
            <?php
            wp_nav_menu(array(
                'theme_location' => $menu_location,
                'container'      => false,
                'menu_class'     => 'footer-links',
                'depth'          => 1,
            ));
            ?>
        <?php endif; ?>
    </div>
    <?php
}
?>
<footer id="colophon" class="site-footer">
    <div class="container footer-grid">

        <div class="footer-brand">
            <?php if ($footer_logo) : ?>
                <a href="<?php echo esc_url(home_url('/')); ?>" class="footer-logo-link">
                    <?php echo wp_kses_post(wp_get_attachment_image($footer_logo, 'full', false, array('class' => 'dandra-footer-logo'))); ?>
                </a>
            <?php else : ?>
                <a class="brand" href="<?php echo esc_url(home_url('/')); ?>">
                    <span class="brand-mark">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                            <path d="M5 8h14l-1 12H6L5 8Z"/>
                            <path d="M9 9V6a3 3 0 0 1 6 0v3"/>
                        </svg>
                    </span>
                    dan<em>dra</em>
                </a>
            <?php endif; ?>

            <?php if ($footer_text) : ?>
                <p><?php echo esc_html($footer_text); ?></p>
            <?php endif; ?>

            <!-- Redes sociais com SVG (URLs em Dandra > Footer > Footer - Marca) -->
            <?php get_template_part('template-parts/components/social-icons'); ?>
        </div>

        <?php dandra_footer_column('inst', __('Institucional', 'dandra'), 'footer-1'); ?>
        <?php dandra_footer_column('atend', __('Atendimento', 'dandra'), 'footer-2'); ?>
        <?php dandra_footer_column('account', __('Minha conta', 'dandra'), 'footer-3'); ?>

    </div>
</footer>
