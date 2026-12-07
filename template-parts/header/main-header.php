<?php
/**
 * Template Part: Main Header (administrável via Dandra > Topo e Header)
 * Mobile (modelo 6): [logo] [ícone de lupa -> expande barra abaixo] [hambúrguer]
 */
$header_logo      = dandra_opt('header_logo');
$header_logo_svg = trim((string) dandra_opt('header_logo_svg'));
$account_url  = dandra_opt('header_account_url', dandra_get_account_url());
$support_url  = dandra_opt('header_support_url', get_permalink(get_page_by_path('atendimento')));
$cart_url     = dandra_opt('header_cart_url', dandra_get_cart_url());

// Formulário de busca reutilizado (desktop na barra / mobile no painel expansível)
ob_start();
?>
<form role="search" method="get" class="search woocommerce-product-search" action="<?php echo esc_url(home_url('/')); ?>">
    <label class="screen-reader-text" for="dandra-search-field-<?php echo esc_attr($dandra_search_index); ?>"><?php esc_html_e('Buscar produtos:', 'dandra'); ?></label>
    <input type="search"
           id="dandra-search-field-<?php echo esc_attr($dandra_search_index); ?>"
           class="search-field"
           placeholder="<?php echo esc_attr__('Buscar produtos…', 'dandra'); ?>"
           value="<?php echo get_search_query(); ?>"
           name="s"
           autocomplete="off" />
    <?php if (dandra_woo_active()) : ?>
        <input type="hidden" name="post_type" value="product" />
    <?php endif; ?>
    <button type="submit" class="search-submit" aria-label="<?php esc_attr_e('Buscar', 'dandra'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
            <circle cx="11" cy="11" r="7"/>
            <path d="m20 20-3.5-3.5"/>
        </svg>
    </button>
</form>
<?php
$dandra_search_form = ob_get_clean();
?>
<header class="header" id="masthead">
    <div class="container header-row">

        <!-- Logo -->
        <div class="header-logo">
            <?php if ($header_logo_svg) : ?>
                <?php
                // Permite SVG completo: gradientes, sombras e filtros incluídos.
                $svg_allowed = array(
                    'svg'             => array('xmlns' => 1, 'viewbox' => 1, 'width' => 1, 'height' => 1, 'fill' => 1, 'stroke' => 1, 'stroke-width' => 1, 'stroke-linecap' => 1, 'stroke-linejoin' => 1, 'aria-hidden' => 1, 'focusable' => 1, 'class' => 1, 'style' => 1, 'preserveaspectratio' => 1),
                    'defs'            => array(),
                    'lineargradient'  => array('id' => 1, 'x1' => 1, 'y1' => 1, 'x2' => 1, 'y2' => 1, 'gradientunits' => 1, 'gradienttransform' => 1),
                    'radialgradient'  => array('id' => 1, 'cx' => 1, 'cy' => 1, 'r' => 1, 'gradientunits' => 1),
                    'stop'            => array('offset' => 1, 'style' => 1, 'stop-color' => 1, 'stop-opacity' => 1),
                    'filter'          => array('id' => 1, 'x' => 1, 'y' => 1, 'width' => 1, 'height' => 1, 'filterunits' => 1),
                    'fedropshadow'    => array('dx' => 1, 'dy' => 1, 'stddeviation' => 1, 'flood-color' => 1, 'flood-opacity' => 1),
                    'fegaussianblur'  => array('stddeviation' => 1),
                    'path'            => array('d' => 1, 'fill' => 1, 'stroke' => 1, 'stroke-width' => 1, 'stroke-linecap' => 1, 'stroke-linejoin' => 1, 'fill-rule' => 1, 'clip-rule' => 1, 'class' => 1, 'style' => 1, 'transform' => 1, 'opacity' => 1),
                    'circle'          => array('cx' => 1, 'cy' => 1, 'r' => 1, 'fill' => 1, 'stroke' => 1, 'class' => 1, 'style' => 1),
                    'rect'            => array('x' => 1, 'y' => 1, 'width' => 1, 'height' => 1, 'rx' => 1, 'fill' => 1, 'class' => 1, 'style' => 1),
                    'g'               => array('fill' => 1, 'stroke' => 1, 'class' => 1, 'style' => 1, 'transform' => 1, 'filter' => 1, 'opacity' => 1),
                    'text'            => array('x' => 1, 'y' => 1, 'fill' => 1, 'font-size' => 1, 'font-family' => 1, 'font-weight' => 1, 'text-anchor' => 1, 'letter-spacing' => 1, 'filter' => 1, 'class' => 1, 'style' => 1, 'transform' => 1),
                    'tspan'           => array('x' => 1, 'y' => 1, 'fill' => 1, 'class' => 1, 'style' => 1),
                );
                ?>
                <a class="dandra-logo-svg" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name') . ' - pagina inicial'); ?>">
                    <?php echo wp_kses($header_logo_svg, $svg_allowed); ?>
                </a>
            <?php elseif ($header_logo) : ?>
                <a href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name') . ' - pagina inicial'); ?>">
                    <?php echo wp_get_attachment_image($header_logo, 'full', false, array('class' => 'dandra-header-logo', 'alt' => get_bloginfo('name'), 'decoding' => 'async', 'fetchpriority' => 'high')); ?>
                </a>
            <?php elseif (has_custom_logo()) : ?>
                <?php the_custom_logo(); ?>
            <?php else : ?>
                <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name') . ' - pagina inicial'); ?>">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                            <path d="M5 8h14l-1 12H6L5 8Z"/>
                            <path d="M9 9V6a3 3 0 0 1 6 0v3"/>
                        </svg>
                    </span>
                    dan<em>dra</em>
                </a>
            <?php endif; ?>
        </div>

        <!-- Barra de Busca (somente desktop) -->
        <div class="header-search">
            <?php
            $dandra_search_index = 0;
            echo $dandra_search_form; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML próprio do tema
            ?>
        </div>

        <!-- Ações -->
        <div class="header-actions">
            <a class="action action-account" href="<?php echo esc_url($account_url); ?>" aria-label="<?php esc_attr_e('Minha conta', 'dandra'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="8" r="3.5"/>
                    <path d="M4 21c.8-4 3.4-6 8-6s7.2 2 8 6"/>
                </svg>
                <span class="action-label"><?php echo is_user_logged_in() ? esc_html__('Minha conta', 'dandra') : esc_html__('Entrar/Cadastrar', 'dandra'); ?></span>
            </a>

            <a class="action" href="<?php echo esc_url($support_url ? $support_url : '#'); ?>" aria-label="<?php esc_attr_e('Atendimento', 'dandra'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 13a8 8 0 0 1 16 0v4a2 2 0 0 1-2 2h-2v-6h4M4 13v6h2a2 2 0 0 0 2-2v-4H4"/>
                    <path d="M12 21h3"/>
                </svg>
                <span class="action-label"><?php esc_html_e('Atendimento', 'dandra'); ?></span>
            </a>

            <a class="action" href="<?php echo esc_url($cart_url); ?>" aria-label="<?php esc_attr_e('Carrinho', 'dandra'); ?>">
                <?php $cart_count = dandra_get_cart_count(); ?>
                <?php if ($cart_count > 0) : ?>
                    <span class="badge"><?php echo esc_html($cart_count); ?></span>
                <?php endif; ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 4h2l2.3 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.5L21 8H6"/>
                    <circle cx="10" cy="20" r="1"/>
                    <circle cx="18" cy="20" r="1"/>
                </svg>
                <span class="action-label"><?php esc_html_e('Carrinho', 'dandra'); ?></span>
            </a>

            <!-- Busca Mobile (modelo 6): ícone de lupa -> expande barra abaixo do header -->
            <button class="action mobile-search-toggle" type="button" aria-label="<?php esc_attr_e('Buscar', 'dandra'); ?>" aria-expanded="false" aria-controls="mobile-search-panel">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m20 20-3.5-3.5"/>
                </svg>
            </button>

            <button class="action menu-toggle" type="button" aria-label="<?php esc_attr_e('Abrir menu', 'dandra'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
            </button>
        </div>

    </div>

    <!-- Painel de busca mobile: aparece abaixo do header ao clicar na lupa -->
    <div class="mobile-search-panel" id="mobile-search-panel">
        <div class="container">
            <?php
            $dandra_search_index = 1;
            echo $dandra_search_form; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML próprio do tema
            ?>
        </div>
    </div>
</header>
