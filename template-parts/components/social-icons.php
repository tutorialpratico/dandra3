<?php
/**
 * Template Part: Social Icons (SVG)
 * Lê as URLs de Dandra > Footer > "Footer - Marca" (dandra_options),
 * com fallback para o Customizer (theme_mod dandra_*).
 * Só exibe os ícones cujo URL estiver preenchido.
 */
$icons = array(
    'instagram' => array(
        'label' => __('Instagram', 'dandra'),
        'svg'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.2c3.2 0 3.6 0 4.9.1 1.2.1 1.8.2 2.2.4.6.2 1 .5 1.4.9.4.4.7.8.9 1.4.2.4.4 1 .4 2.2.1 1.3.1 1.7.1 4.9s0 3.6-.1 4.9c-.1 1.2-.2 1.8-.4 2.2-.2.6-.5 1-.9 1.4-.4.4-.8.7-1.4.9-.4.2-1 .4-2.2.4-1.3.1-1.7.1-4.9.1s-3.6 0-4.9-.1c-1.2-.1-1.8-.2-2.2-.4-.6-.2-1-.5-1.4-.9-.4-.4-.7-.8-.9-1.4-.2-.4-.4-1-.4-2.2C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.9c.1-1.2.2-1.8.4-2.2.2-.6.5-1 .9-1.4.4-.4.8-.7 1.4-.9.4-.2 1-.4 2.2-.4C8.4 2.2 8.8 2.2 12 2.2Zm0 3.7a6.1 6.1 0 1 0 0 12.2 6.1 6.1 0 0 0 0-12.2Zm0 10a4 4 0 1 1 0-7.9 4 4 0 0 1 0 7.9Zm6.4-10.3a1.4 1.4 0 1 1-2.9 0 1.4 1.4 0 0 1 2.9 0Z"/></svg>',
    ),
    'facebook' => array(
        'label' => __('Facebook', 'dandra'),
        'svg'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7h2.6l.4-3h-3V9.1c0-.9.3-1.6 1.7-1.6h1.4V4.8c-.3 0-1.2-.1-2.2-.1-2.2 0-3.7 1.3-3.7 3.8V11H8v3h2.7v7h2.8Z"/></svg>',
    ),
    'x' => array(
        'label' => __('X (Twitter)', 'dandra'),
        'svg'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23 22h-6.3l-4.9-6.4L6.2 22H3l7.3-8.4L2 2h6.4l4.4 5.9L18.9 2Zm-1.1 18h1.7L7.6 3.9H5.7L17.8 20Z"/></svg>',
    ),
    'youtube' => array(
        'label' => __('YouTube', 'dandra'),
        'svg'   => '<svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23 7.2s-.2-1.6-.9-2.3c-.9-.9-1.9-.9-2.3-1C16.6 3.6 12 3.6 12 3.6s-4.6 0-7.8.3c-.4.1-1.4.1-2.3 1-.7.7-.9 2.3-.9 2.3S.8 9 .8 11v1.8c0 2 .2 3.8.2 3.8s.2 1.6.9 2.3c.9.9 2 .9 2.5 1 1.8.2 7.6.3 7.6.3s4.6 0 7.8-.3c.4-.1 1.4-.1 2.3-1 .7-.7.9-2.3.9-2.3s.2-1.8.2-3.8V11c0-2-.2-3.8-.2-3.8ZM9.8 15V8.4l6.1 3.3L9.8 15Z"/></svg>',
    ),
    'whatsapp' => array(
        'label' => __('WhatsApp', 'dandra'),
        'svg'   => '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.6-6.1c-.3-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1-.2.3-.7.8-.8 1-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.6-1.2.1-.2 0-.4 0-.5l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.2.3-.9.9-.9 2.2s.9 2.5 1.1 2.7c.1.2 1.8 2.8 4.5 3.9 1.7.7 2.3.8 3.1.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2 0-.2-.2-.2-.5-.4Z"/></svg>',
    ),
);

$links = array();
foreach ($icons as $network => $data) {
    $url = trim((string) dandra_opt("footer_{$network}", get_theme_mod("dandra_{$network}", '')));
    if ($url) {
        $links[$network] = array(
            'url'   => $url,
            'label' => $data['label'],
            'svg'   => $data['svg'],
        );
    }
}
?>
<?php if ($links) : ?>
    <div class="socials">
        <?php foreach ($links as $network => $data) : ?>
            <a href="<?php echo esc_url($data['url']); ?>" aria-label="<?php echo esc_attr($data['label']); ?>" target="_blank" rel="noopener">
                <?php echo $data['svg']; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG estático do tema ?>
                <span class="screen-reader-text"><?php echo esc_html($data['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
