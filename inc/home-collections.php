<?php
/**
 * Links das coleções da página inicial (Dandra)
 * ---------------------------------------------
 * Cria/resolve páginas públicas próprias para:
 *   /categorias/       -> todas as categorias + catálogo
 *   /mais-desejados/   -> seleção "Mais desejados"
 *   /recentes/         -> últimos produtos adicionados
 *
 * Assim os botões "Ver todas / Ver todos" não dependem da página da loja do
 * WooCommerce. Se o WooCommerce estiver com a loja apontando para a home (ou
 * sem página configurada), os links continuam funcionando.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Definições das páginas de coleção. Filtrável para temas filhos.
 */
if (!function_exists('dandra_collection_definitions')) {
    function dandra_collection_definitions() {
        return apply_filters('dandra_collection_definitions', array(
            'categories'  => array(
                'slug'     => 'categorias',
                'title'    => __('Categorias', 'dandra'),
                'template' => 'page-categorias.php',
            ),
            'most_wanted' => array(
                'slug'     => 'mais-desejados',
                'title'    => __('Mais desejados', 'dandra'),
                'template' => 'page-mais-desejados.php',
            ),
            'latest'      => array(
                'slug'     => 'recentes',
                'title'    => __('Recém-chegados', 'dandra'),
                'template' => 'page-recentes.php',
            ),
        ));
    }
}

/**
 * Cria as páginas uma única vez, se ainda não existirem.
 *
 * A criação acontece no primeiro request normal (front/admin) depois de
 * instalar o tema. Não roda em AJAX/REST/CRON e usa uma opção para guardar os
 * IDs, então páginas renomeadas continuam sendo encontradas.
 */
if (!function_exists('dandra_ensure_collection_pages')) {
    function dandra_ensure_collection_pages($force = false) {
        static $done = false;

        $stored = get_option('dandra_collection_page_ids', array());
        $ids    = is_array($stored) ? $stored : array();

        if ($done && !$force) {
            return $ids;
        }
        $done = true;

        if (
            !function_exists('wp_insert_post')
            || (function_exists('wp_doing_ajax') && wp_doing_ajax())
            || (function_exists('wp_doing_cron') && wp_doing_cron())
            || (defined('REST_REQUEST') && REST_REQUEST)
            || (function_exists('wp_installing') && wp_installing())
        ) {
            return $ids;
        }

        // Evita tentar gravar no banco em loop caso o wp_insert_post falhe.
        $last_attempt = (int) get_option('dandra_collection_pages_attempt', 0);
        if (!$force && $last_attempt > 0 && (time() - $last_attempt) < 300 && empty($ids)) {
            return $ids;
        }
        update_option('dandra_collection_pages_attempt', time());

        $definitions = dandra_collection_definitions();
        $changed     = false;

        foreach ($definitions as $key => $definition) {
            $id   = isset($ids[$key]) ? absint($ids[$key]) : 0;
            $post = $id ? get_post($id) : null;

            if (!$post || $post->post_type !== 'page' || $post->post_status !== 'publish') {
                $id = 0;

                // 1) Página que já usa o template da coleção.
                if (function_exists('get_posts')) {
                    $found = get_posts(array(
                        'post_type'      => 'page',
                        'post_status'    => 'publish',
                        'meta_key'       => '_wp_page_template',
                        'meta_value'     => $definition['template'],
                        'posts_per_page' => 1,
                        'fields'         => 'ids',
                        'no_found_rows'  => true,
                    ));
                    if (!empty($found)) {
                        $id = (int) $found[0];
                    }
                }

                // 2) Página já existente com o slug esperado.
                if (!$id && function_exists('get_page_by_path')) {
                    $page = get_page_by_path($definition['slug'], OBJECT, 'page');
                    if ($page && $page->post_status === 'publish') {
                        $id = (int) $page->ID;
                    }
                }

                if ($id) {
                    $ids[$key] = $id;
                    $changed   = true;
                }
            }

            if ($id) {
                // Respeita template customizado; só preenche quando vazio/default.
                $current_template = get_post_meta($id, '_wp_page_template', true);
                if (!$current_template || 'default' === $current_template) {
                    update_post_meta($id, '_wp_page_template', $definition['template']);
                }
                continue;
            }

            // 3) Cria a página. Se o slug já estiver ocupado por outro post
            //    (produto, post etc.), usa um sufixo e guarda o ID real.
            $slug = $definition['slug'];
            if (function_exists('get_page_by_path') && get_page_by_path($slug, OBJECT, 'any')) {
                $slug .= '-colecao';
            }

            $author_id = 1;
            if (function_exists('get_users')) {
                $admins = get_users(array(
                    'role'    => 'administrator',
                    'number'  => 1,
                    'fields'  => 'ID',
                    'orderby' => 'ID',
                    'order'   => 'ASC',
                ));
                if (!empty($admins)) {
                    $author_id = (int) $admins[0];
                }
            }

            $new_id = wp_insert_post(array(
                'post_author'    => $author_id,
                'post_title'     => $definition['title'],
                'post_name'      => $slug,
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'post_content'   => '',
                'post_excerpt'   => '',
                'comment_status' => 'closed',
                'ping_status'    => 'closed',
                'meta_input'     => array(
                    '_wp_page_template' => $definition['template'],
                ),
            ), true);

            if (!is_wp_error($new_id) && $new_id > 0) {
                $ids[$key] = (int) $new_id;
                $changed   = true;
            }
        }

        if ($changed) {
            update_option('dandra_collection_page_ids', $ids);
            if (function_exists('flush_rewrite_rules')) {
                flush_rewrite_rules(false);
            }
        }

        return $ids;
    }
}
add_action('init', 'dandra_ensure_collection_pages', 20);

/**
 * URL de uma coleção da home. Nunca devolve a URL pura da página inicial.
 */
if (!function_exists('dandra_get_collection_url')) {
    function dandra_get_collection_url($key) {
        $definitions = dandra_collection_definitions();
        if (!isset($definitions[$key])) {
            return home_url('/');
        }

        $ids     = dandra_ensure_collection_pages();
        $page_id = isset($ids[$key]) ? absint($ids[$key]) : 0;
        $url     = '';

        if ($page_id) {
            $post = get_post($page_id);
            if ($post && $post->post_type === 'page' && $post->post_status === 'publish') {
                $url = get_permalink($page_id);
            }
        }

        $home = home_url('/');
        if (!$url || untrailingslashit($url) === untrailingslashit($home)) {
            // Fallback explícito: nunca cai na home. Funciona também com links
            // permanentes simples (?pagename=...).
            $url = '' === get_option('permalink_structure')
                ? home_url('/?pagename=' . rawurlencode($definitions[$key]['slug']))
                : home_url('/' . trim($definitions[$key]['slug'], '/') . '/');
        }

        return apply_filters('dandra_collection_url', $url, $key, $page_id, $definitions[$key]);
    }
}

/**
 * Número da página nas páginas de coleção (?paged=N ou /page/N/).
 */
if (!function_exists('dandra_get_collection_paged')) {
    function dandra_get_collection_paged() {
        return max(1, (int) get_query_var('paged'), (int) get_query_var('page'));
    }
}
/**
 * Query padrão de produtos para as páginas de coleção.
 */
if (!function_exists('dandra_collection_product_query')) {
    function dandra_collection_product_query($args = array()) {
        $defaults = array(
            'post_type'           => 'product',
            'post_status'         => 'publish',
            'posts_per_page'      => 24,
            'paged'               => 1,
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
        );

        $query_args = wp_parse_args($args, $defaults);

        return new WP_Query($query_args);
    }
}

/**
 * Renderiza o grid de produtos de uma página de coleção.
 * Retorna a quantidade de produtos efetivamente renderizados.
 */
if (!function_exists('dandra_render_collection_products')) {
    function dandra_render_collection_products($query) {
        if (!$query || !($query instanceof WP_Query) || !$query->have_posts()) {
            return 0;
        }

        $rendered = 0;
        ob_start();

        while ($query->have_posts()) {
            $query->the_post();
            if (dandra_set_loop_product()) {
                get_template_part('template-parts/components/product-card');
                $rendered++;
            }
        }

        wp_reset_postdata();
        $html = ob_get_clean();

        if ($rendered > 0) {
            echo '<div class="product-grid">' . $html . '</div>';
        }

        return $rendered;
    }
}

/**
 * Mensagem padrão quando nenhum produto é encontrado na coleção.
 */
if (!function_exists('dandra_collection_empty_message')) {
    function dandra_collection_empty_message() {
        echo '<p class="dandra-collection-empty">' . esc_html__('Nenhum produto encontrado.', 'dandra') . '</p>';
    }
}


/**
 * Paginação simples das páginas de coleção.
 */
if (!function_exists('dandra_render_collection_pagination')) {
    function dandra_render_collection_pagination($query, $paged, $collection_key = '') {
        if (!$query || !isset($query->max_num_pages) || (int) $query->max_num_pages <= 1) {
            return;
        }

        $base = get_permalink();
        if (!$base && $collection_key) {
            $base = dandra_get_collection_url($collection_key);
        }
        $base .= (false === strpos($base, '?') ? '?' : '&') . 'paged=%#%';

        $links = paginate_links(array(
            'base'      => $base,
            'format'    => '',
            'current'   => max(1, (int) $paged),
            'total'     => (int) $query->max_num_pages,
            'add_args'  => false,
            'prev_text' => '&larr; ' . esc_html__('Anterior', 'dandra'),
            'next_text' => esc_html__('Próxima', 'dandra') . ' &rarr;',
            'type'      => 'plain',
        ));

        if ($links) {
            echo '<nav class="dandra-pagination" aria-label="' . esc_attr__('Paginação de produtos', 'dandra') . '">';
            echo $links; // paginate_links() já escapa as URLs.
            echo '</nav>';
        }
    }
}

/**
 * Garante que $product está definido antes de incluir o card de produto.
 */
if (!function_exists('dandra_set_loop_product')) {
    function dandra_set_loop_product() {
        if (!function_exists('wc_get_product') || !class_exists('WC_Product')) {
            return false;
        }

        $product = wc_get_product(get_the_ID());
        if (!is_object($product) || !is_a($product, 'WC_Product')) {
            return false;
        }

        $GLOBALS['product'] = $product;
        return true;
    }
}
