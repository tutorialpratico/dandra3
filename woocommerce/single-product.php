<?php
/**
 * Template override: Single Product
 *
 * @package Dandra
 * @version 1.6.4
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()) :
    the_post();

    wc_get_template_part('content', 'single-product');

endwhile;

get_footer();
