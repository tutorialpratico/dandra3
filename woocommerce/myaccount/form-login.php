<?php
/**
 * Template override: Formulário de login da "Minha conta" (layout Dandra)
 *
 * - Título da página vira "Entrar na Dandra" (ver header.php)
 * - Sem o título "Entrar" e sem o checkbox "Lembre-me"
 * - Botões: Entrar | Google/FB (Nextend) | Esqueceu a senha | Criar nova conta
 *
 * @package Dandra
 */

if (!defined('ABSPATH')) {
    exit;
}

wc_print_notices();
?>

<style>
.dandra-login-wrap {
    max-width: 460px;
    margin: 0 auto;
}

.dandra-login-form .form-row {
    margin-bottom: 16px;
}

.dandra-login-form label {
    display: block;
    font-weight: 600;
    font-size: 0.85rem;
    margin-bottom: 6px;
    color: var(--ink, #2b2325);
}

.dandra-login-form .required {
    color: var(--primary, #C7192D);
}

.dandra-login-form input.input-text,
.dandra-login-form input[type="text"],
.dandra-login-form input[type="password"] {
    width: 100%;
    height: 48px;
    padding: 0 14px;
    border: 1px solid var(--line, #eadfe1);
    border-radius: 12px;
    font-size: 0.95rem;
    transition: 0.2s;
}

.dandra-login-form input:focus {
    border-color: var(--primary, #C7192D);
    outline: none;
    box-shadow: 0 0 0 3px rgba(199, 25, 45, 0.12);
}

.dandra-btn,
.dandra-login-form .button,
.dandra-login-links .button {
    display: flex !important;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 50px;
    padding: 0 20px !important;
    margin: 8px 0 !important;
    border-radius: 12px !important;
    font-weight: 800 !important;
    font-size: 0.95rem !important;
    text-decoration: none;
    cursor: pointer;
}

.dandra-login-form .button.alt {
    background: var(--primary, #C7192D) !important;
    color: #fff !important;
    border: 0 !important;
}

.dandra-login-form .button.alt:hover {
    background: var(--primary-dark, #7D0D1B) !important;
}

/* Botões secundários (Esqueceu a senha / Criar nova conta) */
.dandra-btn-outline {
    background: #fff !important;
    color: var(--primary, #C7192D) !important;
    border: 1px solid #F0BAC2 !important;
}

.dandra-btn-outline:hover {
    background: var(--primary, #C7192D) !important;
    color: #fff !important;
}

.dandra-login-links {
    margin-top: 10px;
}

/* Botões sociais (Nextend) como botão em bloco */
.dandra-login-wrap .nsl-container {
    margin: 8px 0;
}

.dandra-login-wrap .nsl-button {
    border-radius: 12px !important;
}
</style>

<div class="dandra-login-wrap">
    <form class="dandra-login-form" method="post">

        <p class="form-row">
            <label for="dandra-username"><?php esc_html_e('Nome de usuário ou e-mail', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
            <input type="text" class="input-text" name="username" id="dandra-username" autocomplete="username"
                   value="<?php echo isset($_POST['username']) ? esc_attr(wp_unslash($_POST['username'])) : ''; ?>" required />
        </p>

        <p class="form-row">
            <label for="dandra-password"><?php esc_html_e('Senha', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
            <input type="password" class="input-text" name="password" id="dandra-password" autocomplete="current-password" required />
        </p>

        <?php do_action('woocommerce_login_form'); ?>

        <button type="submit" class="button alt dandra-btn" name="login" value="<?php esc_attr_e('Entrar', 'dandra'); ?>">
            <?php esc_html_e('Entrar', 'dandra'); ?>
        </button>

        <?php wp_nonce_field('woocommerce-login', 'woocommerce-login-nonce'); ?>

        <?php
        // Botões sociais (Nextend Social Login) - configurar posição "após o formulário"
        do_action('woocommerce_login_form_end');
        ?>
    </form>

    <div class="dandra-login-links">
        <a class="button dandra-btn-outline" href="<?php echo esc_url(wc_get_endpoint_url('lost-password', '', wc_get_page_permalink('myaccount'))); ?>">
            <?php esc_html_e('Esqueceu sua senha?', 'dandra'); ?>
        </a>
        <a class="button dandra-btn-outline" href="<?php echo esc_url(home_url('/cadastro/')); ?>">
            <?php esc_html_e('Criar nova conta', 'dandra'); ?>
        </a>
    </div>
</div>
