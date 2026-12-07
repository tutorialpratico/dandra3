<?php
/**
 * Walker do Menu Principal com suporte a submenus (1 nível)
 *
 * @package Dandra
 */

if (!defined('ABSPATH')) {
    exit;
}

class Dandra_Nav_Walker extends Walker_Nav_Menu {

    public function start_lvl(&$output, $depth = 0, $args = null) {
        if ($depth >= 1) {
            return; // Apenas 1 nível de submenu
        }
        $output .= '<div class="submenu" aria-hidden="true"><div class="submenu-inner">';
    }

    public function end_lvl(&$output, $depth = 0, $args = null) {
        if ($depth >= 1) {
            return;
        }
        $output .= '</div></div>';
    }

    public function start_el(&$output, $item, $depth = 0, $args = null, $id = 0) {
        $atts = $this->build_attributes($item);

        if (0 === $depth) {
            $has_children = in_array('menu-item-has-children', (array) $item->classes, true);
            $class = 'nav-link' . ($has_children ? ' has-children' : '');
            $output .= '<div class="nav-item">';
            $output .= '<a' . $atts . ' class="' . esc_attr($class) . '"' . ($has_children ? ' aria-haspopup="true" aria-expanded="false"' : '') . '>';
            $output .= esc_html($item->title);
            if ($has_children) {
                $output .= ' <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="12" height="12" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
            }
            $output .= '</a>';
        } else {
            $output .= '<a' . $atts . ' class="submenu-link">';
            $output .= esc_html($item->title);
            $output .= '</a>';
        }
    }

    public function end_el(&$output, $item, $depth = 0, $args = null) {
        if (0 === $depth) {
            $output .= '</div>';
        }
    }

    private function build_attributes($item) {
        $atts = array(
            'href' => !empty($item->url) ? $item->url : '#',
        );

        if ('_blank' === $item->target) {
            $atts['target'] = '_blank';
            $atts['rel']    = 'noopener noreferrer';
        }

        $attr_string = '';
        foreach ($atts as $attr => $value) {
            $attr_string .= ' ' . $attr . '="' . esc_url($value) . '"';
        }
        return $attr_string;
    }
}
