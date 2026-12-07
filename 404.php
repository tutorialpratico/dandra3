<?php
/**
 * Template 404
 */

get_header();
?>

<main id="primary" class="site-main">
    <div class="container text-center" style="padding: 90px 0;">
        <h1 style="font-size: clamp(3rem, 8vw, 6rem); margin: 0; color: var(--primary);">404</h1>
        <p style="font-size: 1.15rem; color: var(--muted);"><?php esc_html_e('A página que você procura não foi encontrada.', 'dandra'); ?></p>
        <a class="btn btn-primary" href="<?php echo esc_url(home_url('/')); ?>">
            <?php esc_html_e('Voltar para a página inicial', 'dandra'); ?> &rarr;
        </a>
    </div>
</main>

<?php
get_footer();
