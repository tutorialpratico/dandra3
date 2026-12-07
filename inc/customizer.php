<?php
/**
 * Customizer Settings - Dandra
 */
if (!defined('ABSPATH')) {
    exit;
}
function dandra_customize_register($wp_customize) {

    // ========================================
    // Seção: Cores
    // ========================================
    $wp_customize->add_section('dandra_colors', array(
        'title'    => __('Cores do Tema', 'dandra'),
        'priority' => 30,
    ));

    // Cor Primária
    $wp_customize->add_setting('dandra_primary_color', array(
        'default'           => '#1A1A1A',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'refresh',
    ));

    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'dandra_primary_color', array(
        'label'    => __('Cor Primária', 'dandra'),
        'section'  => 'dandra_colors',
        'settings' => 'dandra_primary_color',
    )));

    // Cor de Destaque
    $wp_customize->add_setting('dandra_accent_color', array(
        'default'           => '#C5A059',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'refresh',
    ));

    $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, 'dandra_accent_color', array(
        'label'    => __('Cor de Destaque', 'dandra'),
        'section'  => 'dandra_colors',
        'settings' => 'dandra_accent_color',
    )));

    // ========================================
    // Seção: Hero Slider
    // ========================================
    $wp_customize->add_section('dandra_hero', array(
        'title'    => __('Hero Slider', 'dandra'),
        'priority' => 35,
    ));

    // Slides 1 a 3
    for ($i = 1; $i <= 3; $i++) {
        $wp_customize->add_setting("dandra_slide_{$i}_eyebrow", array(
            'default'           => '',
            'sanitize_callback' => 'sanitize_text_field',
            'transport'         => 'refresh',
        ));

        $wp_customize->add_control("dandra_slide_{$i}_eyebrow", array(
            'label'   => sprintf(__('Slide %d - Subtítulo', 'dandra'), $i),
            'section' => 'dandra_hero',
            'type'    => 'text',
        ));

        $wp_customize->add_setting("dandra_slide_{$i}_title", array(
            'default'           => '',
            'sanitize_callback' => 'sanitize_text_field',
            'transport'         => 'refresh',
        ));

        $wp_customize->add_control("dandra_slide_{$i}_title", array(
            'label'   => sprintf(__('Slide %d - Título', 'dandra'), $i),
            'section' => 'dandra_hero',
            'type'    => 'text',
        ));

        $wp_customize->add_setting("dandra_slide_{$i}_text", array(
            'default'           => '',
            'sanitize_callback' => 'sanitize_textarea_field',
            'transport'         => 'refresh',
        ));

        $wp_customize->add_control("dandra_slide_{$i}_text", array(
            'label'   => sprintf(__('Slide %d - Texto', 'dandra'), $i),
            'section' => 'dandra_hero',
            'type'    => 'textarea',
        ));
    }

    // ========================================
    // Seção: Redes Sociais
    // ========================================
    $wp_customize->add_section('dandra_social', array(
        'title'    => __('Redes Sociais', 'dandra'),
        'priority' => 40,
    ));

    $socials = array(
        'instagram' => __('Instagram URL', 'dandra'),
        'facebook'  => __('Facebook URL', 'dandra'),
        'x'         => __('X (Twitter) URL', 'dandra'),
        'youtube'   => __('YouTube URL', 'dandra'),
        'whatsapp'  => __('WhatsApp URL (ex.: https://wa.me/5511999999999)', 'dandra'),
        'tiktok'    => __('TikTok URL', 'dandra'),
    );

    foreach ($socials as $social => $label) {
        $wp_customize->add_setting("dandra_{$social}", array(
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
            'transport'         => 'refresh',
        ));

        $wp_customize->add_control("dandra_{$social}", array(
            'label'   => $label,
            'section' => 'dandra_social',
            'type'    => 'url',
        ));
    }

    // ========================================
    // Seção: Texto da Top Bar
    // ========================================
    $wp_customize->add_section('dandra_topbar', array(
        'title'    => __('Barra Superior', 'dandra'),
        'priority' => 45,
    ));

    $wp_customize->add_setting('dandra_topbar_message', array(
        'default'           => __('Entrega discreta e frete grátis para compras acima de R$ 199', 'dandra'),
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'refresh',
    ));

    $wp_customize->add_control('dandra_topbar_message', array(
        'label'   => __('Mensagem da barra superior', 'dandra'),
        'section' => 'dandra_topbar',
        'type'    => 'text',
    ));
}
add_action('customize_register', 'dandra_customize_register');

/**
 * Escurece uma cor hexadecimal em X%
 */
if (!function_exists('dandra_darken_hex')) :
function dandra_darken_hex($hex, $percent = 40) {
    $hex = ltrim((string) $hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6) {
        return '#0A0A0A';
    }
    $r = max(0, min(255, round(hexdec(substr($hex, 0, 2)) * (1 - $percent / 100))));
    $g = max(0, min(255, round(hexdec(substr($hex, 2, 2)) * (1 - $percent / 100))));
    $b = max(0, min(255, round(hexdec(substr($hex, 4, 2)) * (1 - $percent / 100))));
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}
endif;

/**
 * CSS dinâmico do Customizer
 */
function dandra_customizer_css() {
    $primary = get_theme_mod('dandra_primary_color', '#1A1A1A');
    $accent  = get_theme_mod('dandra_accent_color', '#C5A059');

    // Cor escura derivada da primária
    $primary_dark = dandra_darken_hex($primary, 40);

    $css = "
        :root {
            --primary: {$primary};
            --primary-dark: {$primary_dark};
            --accent: {$accent};
        }
    ";

    wp_add_inline_style('dandra-main', $css);
}
add_action('wp_enqueue_scripts', 'dandra_customizer_css', 20);
