<?php
/**
 * Template Part: Hero Slider (somente imagem)
 * Configurável em Dandra > Navegação e Hero
 */

$slides = array();
for ($i = 1; $i <= 3; $i++) {
    $img = dandra_opt("hero_slide{$i}_img");
    if ($img) {
        $slides[] = array(
            'img' => $img,
            'url' => dandra_opt("hero_slide{$i}_url"),
        );
    }
}
?>

<?php if ($slides) : ?>
<section class="hero" aria-label="<?php esc_attr_e('Destaques da loja', 'dandra'); ?>">
    <div class="container">
        <div class="slider dandra-hero-slider" id="slider">
            <div class="slides" id="slides">
                <?php foreach ($slides as $slide) : ?>
                    <article class="slide">
                        <?php if ($slide['url']) : ?>
                            <a href="<?php echo esc_url($slide['url']); ?>">
                                <?php echo wp_kses_post(wp_get_attachment_image($slide['img'], 'dandra-hero')); ?>
                            </a>
                        <?php else : ?>
                            <?php echo wp_kses_post(wp_get_attachment_image($slide['img'], 'dandra-hero')); ?>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if (count($slides) > 1) : ?>
                <div class="slider-controls">
                    <button class="slider-arrow" id="prev" aria-label="<?php esc_attr_e('Slide anterior', 'dandra'); ?>">&lsaquo;</button>
                    <?php foreach ($slides as $i => $slide) : ?>
                        <button class="slider-dot<?php echo 0 === $i ? ' active' : ''; ?>" aria-label="<?php echo esc_attr(sprintf(__('Ir ao slide %d', 'dandra'), $i + 1)); ?>"></button>
                    <?php endforeach; ?>
                    <button class="slider-arrow" id="next" aria-label="<?php esc_attr_e('Próximo slide', 'dandra'); ?>">&rsaquo;</button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>
