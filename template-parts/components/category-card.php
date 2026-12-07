<?php
/**
 * Template Part: Category Card - icone 48px + nome abaixo
 */
$category = get_query_var('category');
if (!$category instanceof WP_Term) {
    return;
}

$thumbnail_id = get_term_meta($category->term_id, 'thumbnail_id', true);
$image        = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'thumbnail') : '';
?>
<a class="category-tile" href="<?php echo esc_url(get_term_link($category)); ?>" aria-label="<?php echo esc_attr(sprintf(__('Ver produtos da categoria %s', 'dandra'), $category->name)); ?>">
    <span class="category-tile-icon" aria-hidden="true">
        <?php if ($image) : ?>
            <img src="<?php echo esc_url($image); ?>" alt="" width="48" height="48" loading="lazy" decoding="async">
        <?php else : ?>
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M6 8h12l-1 12H7L6 8Z"/>
                <path d="M9 8V6a3 3 0 0 1 6 0v2"/>
            </svg>
        <?php endif; ?>
    </span>
    <h3 class="category-tile-name"><?php echo esc_html($category->name); ?></h3>
</a>
