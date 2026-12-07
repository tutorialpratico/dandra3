<?php
/**
 * Template Part: Navegação principal
 * Suporta submenus (1 nível). Configurar em Aparência > Menus > "Menu Principal".
 * Fallback: 10 links configuráveis em Dandra > Navegação e Hero.
 */
?>
<nav class="nav" aria-label="<?php esc_attr_e('Navegação principal', 'dandra'); ?>">
    <div class="container nav-row">
        <?php
        if (has_nav_menu('primary')) {
            wp_nav_menu(array(
                'theme_location' => 'primary',
                'container'      => false,
                'items_wrap'     => '%3$s',
                'depth'          => 2,
                'walker'         => new Dandra_Nav_Walker(),
            ));
        } else {
            $nav_links = array();
            for ($i = 1; $i <= 10; $i++) {
                // Nome e URL vêm da categoria selecionada
                $text    = '';
                $url     = '';
                $cat_id  = absint(dandra_opt("nav_link{$i}_cat"));
                if ($cat_id) {
                    $cat_term  = get_term($cat_id, 'product_cat');
                    $term_link = get_term_link($cat_id, 'product_cat');
                    if ($cat_term && !is_wp_error($cat_term) && !is_wp_error($term_link)) {
                        $text = $cat_term->name;
                        $url  = $term_link;
                    }
                }

                if (!$text || !$url) {
                    continue;
                }

                // Subcategorias (até 15)
                $subs    = array();
                $sub_ids = dandra_opt("nav_link{$i}_subs");
                if (is_array($sub_ids)) {
                    foreach (array_slice(array_map('absint', $sub_ids), 0, 15) as $sub_id) {
                        if (!$sub_id) {
                            continue;
                        }
                        $sub_term  = get_term($sub_id, 'product_cat');
                        $sub_link  = get_term_link($sub_id, 'product_cat');
                        if ($sub_term && !is_wp_error($sub_term) && !is_wp_error($sub_link)) {
                            $subs[] = array('title' => $sub_term->name, 'url' => $sub_link);
                        }
                    }
                }

                $nav_links[] = array('text' => $text, 'url' => $url, 'subs' => $subs);
            }

            if ($nav_links) {
                foreach ($nav_links as $link) {
                    echo '<div class="nav-item">';
                    if ($link['subs']) {
                        printf(
                            '<a href="%s" class="nav-link has-children" aria-haspopup="true" aria-expanded="false">%s <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></a>',
                            esc_url($link['url']),
                            esc_html($link['text'])
                        );
                        echo '<div class="submenu" aria-hidden="true"><div class="submenu-inner">';
                        foreach ($link['subs'] as $sub) {
                            printf(
                                '<a href="%s" class="submenu-link">%s</a>',
                                esc_url($sub['url']),
                                esc_html($sub['title'])
                            );
                        }
                        echo '</div></div>';
                    } else {
                        printf(
                            '<a href="%s" class="nav-link">%s</a>',
                            esc_url($link['url']),
                            esc_html($link['text'])
                        );
                    }
                    echo '</div>';
                }
            } else {
                $fallback_links = array(
                    array('#lancamentos', __('Lançamentos', 'dandra')),
                    array('#vibradores', __('Vibradores', 'dandra')),
                    array('#prazer', __('Prazer e bem-estar', 'dandra')),
                    array('#intimos', __('Íntimos', 'dandra')),
                    array('#kits', __('Kits e presentes', 'dandra')),
                );
                foreach ($fallback_links as $link) {
                    echo '<div class="nav-item">';
                    printf('<a class="nav-link" href="%s">%s</a>', esc_url($link[0]), esc_html($link[1]));
                    echo '</div>';
                }
            }
        }
        ?>
    </div>
</nav>
