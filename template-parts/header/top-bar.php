<?php
/**
 * Template Part: Top Bar (administrável via Dandra > Topo e Header)
 */
$topbar_text = dandra_opt('topbar_text', __('Entrega discreta e frete grátis para compras acima de R$ 199', 'dandra'));

$links = array();
for ($i = 1; $i <= 3; $i++) {
    $text = dandra_opt("topbar_link{$i}_text");
    $url  = dandra_opt("topbar_link{$i}_url");
    if ($text && $url) {
        $links[] = array('text' => $text, 'url' => $url);
    }
}
?>
<div class="topbar">
    <div class="container">
        <?php if ($topbar_text) : ?>
            <span class="topbar-message"><?php echo esc_html($topbar_text); ?></span>
        <?php endif; ?>

        <?php if ($links) : ?>
            <nav class="toplinks" aria-label="<?php esc_attr_e('Links rápidos', 'dandra'); ?>">
                <?php foreach ($links as $link) : ?>
                    <a href="<?php echo esc_url($link['url']); ?>"><?php echo esc_html($link['text']); ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
