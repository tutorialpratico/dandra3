<?php
/**
 * Header do tema
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?php echo esc_attr(get_bloginfo('description')); ?>">
    <link rel="profile" href="https://gmpg.org/xfn/1.1">

    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php
/**
 * Troca o título da página "Minha conta" para "Entrar na Dandra"
 * quando o visitante não está logado.
 */
if (!function_exists('dandra_account_page_title')) {
    function dandra_account_page_title($title, $id) {
        if (is_admin() || is_user_logged_in() || !function_exists('wc_get_page_id')) {
            return $title;
        }
        if ((int) $id === (int) wc_get_page_id('myaccount')) {
            return __('Entrar na Dandra', 'dandra');
        }
        return $title;
    }
}
add_filter('the_title', 'dandra_account_page_title', 10, 2);
?>

<div id="page" class="site">
    <a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e('Pular para o conteúdo', 'dandra'); ?></a>

    <!-- Barra de Topo -->
    <?php get_template_part('template-parts/header/top-bar'); ?>

    <!-- Header Principal -->
    <?php get_template_part('template-parts/header/main-header'); ?>

    <!-- Navegação -->
    <?php get_template_part('template-parts/header/navigation'); ?>

    <div id="content" class="site-content">
