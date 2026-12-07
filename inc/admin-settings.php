<?php
/**
 * Painel de Administração "Dandra"
 *
 * Adiciona um menu no WordPress com todas as opções do tema:
 * Barra de Topo, Header, Navegação, Hero Slider, Home, Footer, Extras.
 *
 * @package Dandra
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Helper: retorna uma opção do tema
 */
if (!function_exists('dandra_opt')) {
    function dandra_opt($key, $default = '') {
        $options = get_option('dandra_options', array());
        return isset($options[$key]) && $options[$key] !== '' ? $options[$key] : $default;
    }
}

/**
 * Registra o menu no admin
 */
function dandra_admin_menu() {
    add_menu_page(
        __('Opções do Tema Dandra', 'dandra'),
        __('Dandra', 'dandra'),
        'manage_options',
        'dandra-settings',
        'dandra_settings_page',
        'dashicons-admin-appearance',
        60
    );
}
add_action('admin_menu', 'dandra_admin_menu');

/**
 * Enqueue de scripts/styles do admin
 */
function dandra_admin_enqueue($hook) {
    if ('toplevel_page_dandra-settings' !== $hook) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style('dandra-admin', DANDRA_URI . '/assets/css/admin-settings.css', array(), DANDRA_VERSION);
    wp_enqueue_script('dandra-admin', DANDRA_URI . '/assets/js/admin-settings.js', array('jquery'), DANDRA_VERSION, true);
}
add_action('admin_enqueue_scripts', 'dandra_admin_enqueue');

/**
 * Configuração das abas e campos
 */
function dandra_settings_tabs() {
    return array(
        'header'  => __('Topo e Header', 'dandra'),
        'nav'     => __('Navegação e Hero', 'dandra'),
        'home'    => __('Página Inicial', 'dandra'),
        'footer'  => __('Footer', 'dandra'),
        'extras'  => __('Extras', 'dandra'),
    );
}

/**
 * Definição de todos os campos
 */
function dandra_settings_fields() {

    $fields = array();

    // ========================================
    // ABA: Topo e Header
    // ========================================

    // Barra de Topo
    $fields[] = array('tab' => 'header', 'type' => 'title', 'label' => __('Barra de Topo', 'dandra'));
    $fields[] = array('tab' => 'header', 'type' => 'text', 'key' => 'topbar_text', 'label' => __('Texto da barra de topo', 'dandra'), 'default' => __('Entrega discreta e frete grátis para compras acima de R$ 199', 'dandra'));

    for ($i = 1; $i <= 3; $i++) {
        $fields[] = array('tab' => 'header', 'type' => 'text', 'key' => "topbar_link{$i}_text", 'label' => sprintf(__('Link rápido %d - Texto', 'dandra'), $i));
        $fields[] = array('tab' => 'header', 'type' => 'url',   'key' => "topbar_link{$i}_url",  'label' => sprintf(__('Link rápido %d - URL', 'dandra'), $i));
    }

    // Header Principal
    $fields[] = array('tab' => 'header', 'type' => 'title', 'label' => __('Header Principal', 'dandra'));
    $fields[] = array('tab' => 'header', 'type' => 'image', 'key' => 'header_logo', 'label' => __('Logo do header', 'dandra'), 'description' => __('Faça upload do logo da loja.', 'dandra'));
    $fields[] = array('tab' => 'header', 'type' => 'textarea', 'key' => 'header_logo_svg', 'label' => __('Logo em SVG (codigo)', 'dandra'), 'description' => __('Cole aqui o codigo SVG do logo. Se preenchido, substitui a imagem acima.', 'dandra'));
    $fields[] = array('tab' => 'header', 'type' => 'url',   'key' => 'header_account_url', 'label' => __('URL da Minha conta', 'dandra'), 'default' => '');
    $fields[] = array('tab' => 'header', 'type' => 'url',   'key' => 'header_support_url', 'label' => __('URL da Atendimento', 'dandra'), 'default' => '');
    $fields[] = array('tab' => 'header', 'type' => 'url',   'key' => 'header_cart_url',    'label' => __('URL da Carrinho', 'dandra'), 'default' => '');

    // ========================================
    // ABA: Navegação e Hero
    // ========================================

    $fields[] = array('tab' => 'nav', 'type' => 'title', 'label' => __('Navegação Principal', 'dandra'), 'description' => __('Estes links são usados quando nenhum menu está atribuído ao "Menu Principal". Cada item aponta para uma categoria e pode ter um submenu com até 15 categorias.', 'dandra'));

    for ($i = 1; $i <= 10; $i++) {
        $fields[] = array('tab' => 'nav', 'type' => 'category', 'key' => "nav_link{$i}_cat", 'label' => sprintf(__('Link %d do menu', 'dandra'), $i), 'description' => __('Pesquise e selecione a categoria deste item do menu. O nome e a URL vêm da categoria.', 'dandra'));
        $fields[] = array('tab' => 'nav', 'type' => 'categories', 'key' => "nav_link{$i}_subs", 'label' => sprintf(__('Subcategorias %d do menu', 'dandra'), $i), 'description' => __('Pesquise e selecione até 15 categorias que aparecem como submenu ao passar o mouse.', 'dandra'));
    }

    // Hero Slider (somente imagem)
    $fields[] = array('tab' => 'nav', 'type' => 'title', 'label' => __('Hero Slider (somente imagem)', 'dandra'), 'description' => __('Três slides em formato de imagem. Tamanho recomendado: 1920 x 700 px.', 'dandra'));

    for ($i = 1; $i <= 3; $i++) {
        $fields[] = array('tab' => 'nav', 'type' => 'image', 'key' => "hero_slide{$i}_img", 'label' => sprintf(__('Slide %d - Imagem', 'dandra'), $i));
        $fields[] = array('tab' => 'nav', 'type' => 'url',   'key' => "hero_slide{$i}_url", 'label' => sprintf(__('Slide %d - Link (opcional)', 'dandra'), $i));
    }

    // ========================================
    // ABA: Página Inicial
    // ========================================

    $fields[] = array('tab' => 'home', 'type' => 'title', 'label' => __('Mais Desejados', 'dandra'), 'description' => __('Selecione os produtos que aparecerão na seção "Mais desejados". Se nenhum for selecionado, serão exibidos os produtos em destaque.', 'dandra'));
    $fields[] = array('tab' => 'home', 'type' => 'products', 'key' => 'mais_desejados', 'label' => __('Produtos selecionados', 'dandra'));

    $fields[] = array('tab' => 'home', 'type' => 'title', 'label' => __('Últimos Produtos', 'dandra'), 'description' => __('Substitui a antiga promoção "Até 50% OFF". Exibe os 20 produtos mais recentes da loja.', 'dandra'));
    $fields[] = array('tab' => 'home', 'type' => 'text', 'key' => 'latest_title', 'label' => __('Título da seção', 'dandra'), 'default' => __('Recém-chegados', 'dandra'));
    $fields[] = array('tab' => 'home', 'type' => 'text', 'key' => 'latest_subtitle', 'label' => __('Subtítulo da seção', 'dandra'), 'default' => __('Os últimos produtos adicionados na loja.', 'dandra'));

    // ========================================
    // ABA: Footer
    // ========================================

    $fields[] = array('tab' => 'footer', 'type' => 'title', 'label' => __('Footer - Marca', 'dandra'));
    $fields[] = array('tab' => 'footer', 'type' => 'image',  'key' => 'footer_logo',     'label' => __('Logo do footer', 'dandra'));
    $fields[] = array('tab' => 'footer', 'type' => 'textarea', 'key' => 'footer_text',   'label' => __('Texto da marca', 'dandra'), 'default' => __('Uma loja acolhedora e discreta para você explorar prazer, autocuidado e bem-estar no seu tempo.', 'dandra'));
    $fields[] = array('tab' => 'footer', 'type' => 'url',    'key' => 'footer_instagram', 'label' => __('Instagram (URL)', 'dandra'));
    $fields[] = array('tab' => 'footer', 'type' => 'url',    'key' => 'footer_facebook',  'label' => __('Facebook (URL)', 'dandra'));
    $fields[] = array('tab' => 'footer', 'type' => 'url',    'key' => 'footer_x',         'label' => __('X / Twitter (URL)', 'dandra'));
    $fields[] = array('tab' => 'footer', 'type' => 'url',    'key' => 'footer_youtube',   'label' => __('YouTube (URL)', 'dandra'));
    $fields[] = array('tab' => 'footer', 'type' => 'url',    'key' => 'footer_whatsapp',  'label' => __('WhatsApp (URL)', 'dandra'), 'description' => __('Ex.: https://wa.me/5511999999999', 'dandra'));

    $columns = array(
        'inst'    => __('Institucional', 'dandra'),
        'atend'   => __('Atendimento', 'dandra'),
        'account' => __('Minha conta', 'dandra'),
    );

    foreach ($columns as $col_key => $col_label) {
        $fields[] = array('tab' => 'footer', 'type' => 'title', 'label' => sprintf(__('Footer - %s', 'dandra'), $col_label));
        for ($i = 1; $i <= 4; $i++) {
            $fields[] = array('tab' => 'footer', 'type' => 'text', 'key' => "footer_{$col_key}_{$i}_text", 'label' => sprintf(__('%s %d - Texto', 'dandra'), $col_label, $i));
            $fields[] = array('tab' => 'footer', 'type' => 'url',  'key' => "footer_{$col_key}_{$i}_url",  'label' => sprintf(__('%s %d - URL', 'dandra'), $col_label, $i));
        }
    }

    $fields[] = array('tab' => 'footer', 'type' => 'title', 'label' => __('Footer Bottom', 'dandra'));
    $fields[] = array('tab' => 'footer', 'type' => 'text', 'key' => 'footer_payments', 'label' => __('Texto de pagamentos (footer bottom)', 'dandra'), 'default' => __('Compra segura · Pix · Cartões · Boleto', 'dandra'));

    // ========================================
    // ABA: Extras
    // ========================================

    $fields[] = array('tab' => 'extras', 'type' => 'title', 'label' => __('Botão Flutuante do WhatsApp', 'dandra'));
    $fields[] = array('tab' => 'extras', 'type' => 'checkbox', 'key' => 'whatsapp_enable', 'label' => __('Ativar botão do WhatsApp', 'dandra'), 'default' => '1');
    $fields[] = array('tab' => 'extras', 'type' => 'text', 'key' => 'whatsapp_number', 'label' => __('Número do WhatsApp (somente números com DDD)', 'dandra'), 'placeholder' => '11999999999', 'description' => __('Exemplo: 11999999999. O botão só aparece quando o número estiver preenchido.', 'dandra'));

    $fields[] = array('tab' => 'extras', 'type' => 'title', 'label' => __('Balão de Conteúdo +18', 'dandra'));
    $fields[] = array('tab' => 'extras', 'type' => 'checkbox', 'key' => 'adult_enable', 'label' => __('Ativar balão de conteúdo +18', 'dandra'), 'default' => '1');
    $fields[] = array('tab' => 'extras', 'type' => 'text', 'key' => 'adult_text', 'label' => __('Texto do balão', 'dandra'), 'default' => __('Conteúdo adulto +18', 'dandra'));

    $fields[] = array('tab' => 'extras', 'type' => 'title', 'label' => __('Banner de Consentimento de Cookies', 'dandra'));
    $fields[] = array('tab' => 'extras', 'type' => 'checkbox', 'key' => 'cookie_enable', 'label' => __('Ativar banner de cookies', 'dandra'), 'default' => '1');
    $fields[] = array('tab' => 'extras', 'type' => 'textarea', 'key' => 'cookie_text', 'label' => __('Texto do banner', 'dandra'), 'default' => __('Utilizamos cookies para melhorar sua experiência, analisar o tráfego e personalizar conteúdo. Ao continuar navegando, você concorda com o uso de cookies.', 'dandra'));
    $fields[] = array('tab' => 'extras', 'type' => 'text', 'key' => 'cookie_button', 'label' => __('Texto do botão de aceite', 'dandra'), 'default' => __('Aceitar', 'dandra'));
    $fields[] = array('tab' => 'extras', 'type' => 'url', 'key' => 'cookie_policy_url', 'label' => __('URL da Política de Privacidade (opcional)', 'dandra'));

    return $fields;
}

/**
 * Registra a configuração
 */
function dandra_settings_init() {
    register_setting('dandra_settings_group', 'dandra_options', 'dandra_sanitize_options');
}
add_action('admin_init', 'dandra_settings_init');

/**
 * Sanitização das opções
 */
function dandra_sanitize_options($input) {
    // Faz merge com as opções existentes para NÃO apagar as configurações
    // das outras abas ao salvar uma aba específica.
    $output = (array) get_option('dandra_options', array());

    if (!is_array($input)) {
        return $output;
    }

    foreach ($input as $key => $value) {
        if (is_array($value)) {
            // Lista de IDs de produtos
            if ('mais_desejados' === $key) {
                $output[$key] = array_map('absint', $value);
            } elseif (false !== strpos($key, '_subs')) {
                // Subcategorias do menu: IDs de termo, máximo 15
                $output[$key] = array_slice(array_filter(array_map('absint', $value)), 0, 15);
            } else {
                $output[$key] = array_map('sanitize_text_field', $value);
            }
        } elseif (0 === strpos($key, 'nav_') && false !== strpos($key, '_cat')) {
            // Categoria selecionada do menu (ID de termo)
            $output[$key] = absint($value);
        } elseif (false !== strpos($key, '_svg')) {
            // CORREÇÃO: código SVG NÃO pode passar por absint (virava "0").
            // Salva bruto; a saída no template é sempre filtrada com wp_kses().
            $output[$key] = current_user_can('unfiltered_html') ? $value : wp_kses_post($value);
        } elseif (false !== strpos($key, 'logo') || false !== strpos($key, '_img')) {
            $output[$key] = absint($value);
        } elseif (false !== strpos($key, '_url')) {
            $output[$key] = esc_url_raw(trim($value));
        } elseif (in_array($key, array('footer_instagram', 'footer_facebook', 'footer_x', 'footer_youtube', 'footer_whatsapp'), true)) {
            $output[$key] = esc_url_raw(trim($value));
        } else {
            $output[$key] = sanitize_text_field($value);
        }
    }

    return $output;
}

/**
 * Renderiza a página de opções
 */
function dandra_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $tabs   = dandra_settings_tabs();
    $fields = dandra_settings_fields();
    $active = isset($_GET['tab']) && isset($tabs[wp_unslash($_GET['tab'])]) ? sanitize_key(wp_unslash($_GET['tab'])) : 'header';
    $options = get_option('dandra_options', array());
    ?>
    <div class="wrap dandra-admin">
        <h1 class="dandra-admin-title">
            <span class="dashicons dashicons-admin-appearance"></span>
            <?php esc_html_e('Opções do Tema Dandra', 'dandra'); ?>
        </h1>

        <nav class="dandra-tabs">
            <?php foreach ($tabs as $tab_key => $tab_label) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=dandra-settings&tab=' . $tab_key)); ?>"
                   class="dandra-tab<?php echo $tab_key === $active ? ' active' : ''; ?>">
                    <?php echo esc_html($tab_label); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <form method="post" action="options.php" class="dandra-form">
            <?php settings_fields('dandra_settings_group'); ?>

            <?php foreach ($fields as $field) : ?>
                <?php if ($field['tab'] !== $active) continue; ?>

                <?php if ('title' === $field['type']) : ?>
                    <h2 class="dandra-section-title"><?php echo esc_html($field['label']); ?></h2>
                    <?php if (!empty($field['description'])) : ?>
                        <p class="description"><?php echo esc_html($field['description']); ?></p>
                    <?php endif; ?>
                    <?php continue; ?>
                <?php endif; ?>

                <?php
                $key     = $field['key'];
                $value   = isset($options[$key]) ? $options[$key] : (isset($field['default']) ? $field['default'] : '');
                $name    = 'dandra_options[' . $key . ']';
                ?>
                <div class="dandra-field dandra-field-<?php echo esc_attr($field['type']); ?>">
                    <label class="dandra-field-label" for="dandra_<?php echo esc_attr($key); ?>">
                        <?php echo esc_html($field['label']); ?>
                    </label>

                    <div class="dandra-field-input">
                        <?php dandra_render_field($field, $name, $value, $options); ?>

                        <?php if (!empty($field['description'])) : ?>
                            <p class="description"><?php echo esc_html($field['description']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php submit_button(__('Salvar Opções', 'dandra')); ?>
        </form>
    </div>
    <?php
}

/**
 * Retorna todas as categorias de produto para os pickers do admin
 */
function dandra_get_product_cats() {
    $terms = get_terms(array(
        'taxonomy'   => 'product_cat',
        'hide_empty' => false,
        'orderby'    => 'name',
        'order'      => 'ASC',
    ));
    return is_wp_error($terms) ? array() : $terms;
}

/**
 * Renderiza um campo individual
 */
function dandra_render_field($field, $name, $value, $options) {
    $key = $field['key'];
    $id  = 'dandra_' . $key;

    switch ($field['type']) {

        case 'text':
            printf(
                '<input type="text" id="%1$s" name="%2$s" value="%3$s" class="regular-text" placeholder="%4$s" />',
                esc_attr($id),
                esc_attr($name),
                esc_attr($value),
                isset($field['placeholder']) ? esc_attr($field['placeholder']) : ''
            );
            break;

        case 'url':
            printf(
                '<input type="url" id="%1$s" name="%2$s" value="%3$s" class="regular-text" placeholder="https://" />',
                esc_attr($id),
                esc_attr($name),
                esc_url($value)
            );
            break;

        case 'textarea':
            $is_svg = (false !== strpos($key, '_svg'));
            printf(
                '<textarea id="%1$s" name="%2$s" rows="%4$d" class="large-text%5$s">%3$s</textarea>',
                esc_attr($id),
                esc_attr($name),
                esc_textarea($value),
                $is_svg ? 12 : 3,
                $is_svg ? ' code' : ''
            );
            break;

        case 'checkbox':
            printf(
                '<input type="hidden" name="%1$s" value="" /><label><input type="checkbox" id="%2$s" name="%1$s" value="1" %3$s /> %4$s</label>',
                esc_attr($name),
                esc_attr($id),
                checked('1', $value, false),
                esc_html__('Ativado', 'dandra')
            );
            break;

        case 'image':
            $img_url = $value ? wp_get_attachment_image_url($value, 'medium') : '';
            ?>
            <div class="dandra-image-field" data-key="<?php echo esc_attr($key); ?>">
                <input type="hidden" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" class="dandra-image-id" />
                <div class="dandra-image-preview<?php echo $img_url ? '' : ' hidden'; ?>">
                    <img src="<?php echo esc_url($img_url); ?>" alt="" class="dandra-image-thumb" />
                </div>
                <button type="button" class="button dandra-image-upload"><?php esc_html_e('Fazer Upload', 'dandra'); ?></button>
                <button type="button" class="button dandra-image-remove<?php echo $img_url ? '' : ' hidden'; ?>"><?php esc_html_e('Remover', 'dandra'); ?></button>
            </div>
            <?php
            break;

        case 'category':
            $terms    = dandra_get_product_cats();
            $selected = absint($value);
            ?>
            <div class="dandra-products-picker dandra-cat-picker">
                <input type="text" class="dandra-product-search" placeholder="<?php esc_attr_e('Buscar categoria...', 'dandra'); ?>" />
                <div class="dandra-product-list">
                    <label class="dandra-product-item" data-title="">
                        <input type="radio" name="<?php echo esc_attr($name); ?>" value="" <?php checked(0, $selected); ?> />
                        <?php esc_html_e('Nenhuma (usar URL digitada)', 'dandra'); ?>
                    </label>
                    <?php foreach ($terms as $term) : ?>
                        <label class="dandra-product-item" data-title="<?php echo esc_attr(function_exists('mb_strtolower') ? mb_strtolower($term->name) : strtolower($term->name)); ?>">
                            <input type="radio" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($term->term_id); ?>" <?php checked($selected, $term->term_id); ?> />
                            <?php echo esc_html($term->name); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php
            break;

        case 'categories':
            $terms    = dandra_get_product_cats();
            $selected = is_array($value) ? array_map('absint', $value) : array();
            ?>
            <div class="dandra-products-picker dandra-cats-picker" data-max="15">
                <input type="text" class="dandra-product-search" placeholder="<?php esc_attr_e('Buscar categoria...', 'dandra'); ?>" />
                <p class="dandra-cats-counter description"></p>
                <div class="dandra-product-list">
                    <?php foreach ($terms as $term) : ?>
                        <label class="dandra-product-item" data-title="<?php echo esc_attr(function_exists('mb_strtolower') ? mb_strtolower($term->name) : strtolower($term->name)); ?>">
                            <input type="checkbox" name="<?php echo esc_attr($name); ?>[]" value="<?php echo esc_attr($term->term_id); ?>" <?php checked(in_array($term->term_id, $selected, true)); ?> />
                            <?php echo esc_html($term->name); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="description"><?php esc_html_e('Marque as categorias do submenu. Use a busca para filtrar. Máximo de 15.', 'dandra'); ?></p>
            </div>
            <?php
            break;

        case 'products':
            $products = get_posts(array(
                'post_type'      => 'product',
                'posts_per_page' => -1,
                'post_status'    => 'publish',
                'orderby'        => 'title',
                'order'          => 'ASC',
            ));
            $selected = is_array($value) ? array_map('absint', $value) : array();
            ?>
            <div class="dandra-products-picker">
                <input type="text" class="dandra-product-search" placeholder="<?php esc_attr_e('Buscar produto...', 'dandra'); ?>" />
                <div class="dandra-product-list">
                    <?php if ($products) : ?>
                        <?php foreach ($products as $product_post) : ?>
                            <label class="dandra-product-item" data-title="<?php echo esc_attr(strtolower($product_post->post_title)); ?>">
                                <input type="checkbox" name="<?php echo esc_attr($name); ?>[]" value="<?php echo esc_attr($product_post->ID); ?>" <?php checked(in_array($product_post->ID, $selected, true)); ?> />
                                <?php echo esc_html($product_post->post_title); ?>
                            </label>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p><?php esc_html_e('Nenhum produto encontrado.', 'dandra'); ?></p>
                    <?php endif; ?>
                </div>
                <p class="description"><?php esc_html_e('Marque os produtos que serão exibidos. Use a busca para filtrar.', 'dandra'); ?></p>
            </div>
            <?php
            break;
    }
}
