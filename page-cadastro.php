<?php
/**
 * Página de Cadastro da loja Dandra
 *
 * URL: /cadastro/  (criar página com o slug "cadastro"; este template é
 * carregado automaticamente pelo nome page-cadastro.php)
 *
 * Cria a conta do cliente no WooCommerce, salva o endereço de cobrança
 * (campos do plugin Brazilian Market / Correios do Cláudio Sanches),
 * faz login automático e redireciona para "Minha conta".
 */

if (!defined('ABSPATH')) {
    exit;
}

// Se já está logado, manda para a conta
if (is_user_logged_in()) {
    wp_safe_redirect(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/'));
    exit;
}

if (!function_exists('dandra_valida_cpf')) :
/**
 * Valida CPF (algoritmo dos dígitos verificadores)
 */
function dandra_valida_cpf($cpf) {
    $cpf = preg_replace('/\D/', '', (string) $cpf);
    if (strlen($cpf) !== 11 || preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $cpf[$i] * (($t + 1) - $i);
        }
        $digito = ((10 * $soma) % 11) % 10;
        if ((int) $cpf[$t] !== $digito) {
            return false;
        }
    }
    return true;
}
endif;

$labels = array(
    'nome'        => __('Nome completo', 'dandra'),
    'cpf'         => __('CPF', 'dandra'),
    'cep'         => __('CEP', 'dandra'),
    'endereco'    => __('Endereço', 'dandra'),
    'numero'      => __('Número', 'dandra'),
    'bairro'      => __('Bairro', 'dandra'),
    'cidade'      => __('Cidade', 'dandra'),
    'estado'      => __('Estado', 'dandra'),
    'telefone'    => __('Telefone/celular', 'dandra'),
    'nascimento'  => __('Data de nascimento', 'dandra'),
    'sexo'        => __('Sexo', 'dandra'),
    'email'       => __('E-mail', 'dandra'),
);

$errors = array();
$old = array(
    'nome' => '', 'cpf' => '', 'cep' => '', 'endereco' => '', 'numero' => '',
    'complemento' => '', 'bairro' => '', 'cidade' => '', 'estado' => '',
    'telefone' => '', 'nascimento' => '', 'sexo' => '', 'email' => '', 'promo' => '',
);

if ('POST' === $_SERVER['REQUEST_METHOD'] && isset($_POST['dandra_register'])) {

    check_admin_referer('dandra_register');

    foreach ($old as $k => $v) {
        $old[$k] = isset($_POST[$k]) ? sanitize_text_field(wp_unslash($_POST[$k])) : '';
    }
    $old['promo'] = isset($_POST['promo']) ? '1' : '';

    $senha  = isset($_POST['senha']) ? (string) wp_unslash($_POST['senha']) : '';
    $senha2 = isset($_POST['senha2']) ? (string) wp_unslash($_POST['senha2']) : '';

    // Obrigatórios
    foreach (array_keys($labels) as $campo) {
        if (trim($old[$campo]) === '') {
            $errors[] = sprintf(__('O campo "%s" é obrigatório.', 'dandra'), $labels[$campo]);
        }
    }

    // E-mail
    if (trim($old['email']) !== '') {
        if (!is_email($old['email'])) {
            $errors[] = __('Informe um e-mail válido.', 'dandra');
        } elseif (email_exists($old['email'])) {
            $errors[] = __('Este e-mail já está cadastrado. Faça login ou recupere sua senha.', 'dandra');
        }
    }

    // CPF
    if (trim($old['cpf']) !== '' && !dandra_valida_cpf($old['cpf'])) {
        $errors[] = __('CPF inválido. Confira os números digitados.', 'dandra');
    }

    // CEP
    if (trim($old['cep']) !== '' && !preg_match('/^\d{8}$/', preg_replace('/\D/', '', $old['cep']))) {
        $errors[] = __('CEP inválido. Use o formato 00000-000.', 'dandra');
    }

    // Data de nascimento (mínimo 18 anos)
    if (trim($old['nascimento']) !== '') {
        $nasc  = DateTime::createFromFormat('d/m/Y', $old['nascimento']);
        $hoje  = new DateTime('today');
        if (!$nasc || $nasc->format('d/m/Y') !== $old['nascimento']) {
            $errors[] = __('Data de nascimento inválida. Use o formato dia/mês/ano.', 'dandra');
        } elseif ($nasc > $hoje) {
            $errors[] = __('Data de nascimento inválida.', 'dandra');
        } else {
            $idade = $hoje->diff($nasc)->y;
            if ($idade < 18) {
                $errors[] = __('É necessário ter 18 anos ou mais para criar uma conta.', 'dandra');
            }
        }
    }

    // Senha
    if (strlen($senha) < 8) {
        $errors[] = __('A senha deve ter no mínimo 8 caracteres.', 'dandra');
    }
    if ($senha !== $senha2) {
        $errors[] = __('As senhas digitadas não coincidem.', 'dandra');
    }

    // Cria a conta
    if (empty($errors) && function_exists('wc_create_new_customer')) {
        $customer_id = wc_create_new_customer($old['email'], '', $senha);

        if (is_wp_error($customer_id)) {
            $errors[] = $customer_id->get_error_message();
        } else {
            $partes = explode(' ', trim(preg_replace('/\s+/', ' ', $old['nome'])), 2);
            $first  = $partes[0];
            $last   = isset($partes[1]) ? $partes[1] : '';

            wp_update_user(array(
                'ID'           => $customer_id,
                'first_name'   => $first,
                'last_name'    => $last,
                'display_name' => $old['nome'],
            ));

            // Endereço de cobrança (mesmos campos do plugin Brazilian Market do Cláudio Sanches)
            $metas = array(
                'billing_first_name'   => $first,
                'billing_last_name'    => $last,
                'billing_cpf'          => preg_replace('/\D/', '', $old['cpf']),
                'billing_postcode'     => preg_replace('/\D/', '', $old['cep']),
                'billing_address_1'    => $old['endereco'],
                'billing_number'       => $old['numero'],
                'billing_address_2'    => $old['complemento'],
                'billing_neighborhood' => $old['bairro'],
                'billing_city'         => $old['cidade'],
                'billing_state'        => strtoupper(substr($old['estado'], 0, 2)),
                'billing_country'      => 'BR',
                'billing_phone'        => $old['telefone'],
                'billing_email'        => $old['email'],
                'dandra_birthdate'     => $old['nascimento'],
                'dandra_sex'           => $old['sexo'],
                'dandra_promo'         => $old['promo'] ? '1' : '0',
            );
            foreach ($metas as $key => $value) {
                update_user_meta($customer_id, $key, $value);
            }

            // Login automático
            wp_set_current_user($customer_id);
            wp_set_auth_cookie($customer_id);
            $user = get_user_by('id', $customer_id);
            if ($user) {
                do_action('wp_login', $user->user_login, $user);
            }

            wc_add_notice(__('Conta criada com sucesso! Bem-vindo(a) à Dandra.', 'dandra'), 'success');
            wp_safe_redirect(function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/'));
            exit;
        }
    }
}

get_header();
?>

<style>
.dandra-register {
    max-width: 720px;
    margin: 0 auto;
    padding: 40px 0 70px;
}

.dandra-register-title {
    font-size: clamp(1.4rem, 3vw, 1.9rem);
    letter-spacing: -0.02em;
    margin: 0 0 6px;
}

.dandra-register-sub {
    color: var(--muted, #7a6a6d);
    font-size: 0.9rem;
    margin: 0 0 26px;
}

.dandra-register .dandra-errors {
    margin: 0 0 20px;
    padding: 16px 20px;
    border: 1px solid #F0BAC2;
    border-radius: 12px;
    background: #FDF3F4;
    color: var(--primary, #C7192D);
    font-size: 0.88rem;
}

.dandra-register .dandra-errors li {
    margin: 4px 0 4px 16px;
    list-style: disc;
}

.dandra-register-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.dandra-field {
    display: flex;
    flex-direction: column;
}

.dandra-field-full {
    grid-column: 1 / -1;
}

.dandra-field label {
    font-weight: 600;
    font-size: 0.84rem;
    margin-bottom: 6px;
    color: var(--ink, #2b2325);
}

.dandra-field .required {
    color: var(--primary, #C7192D);
}

.dandra-field input,
.dandra-field select {
    height: 48px;
    padding: 0 14px;
    border: 1px solid var(--line, #eadfe1);
    border-radius: 12px;
    font-size: 0.95rem;
    background: #fff;
    transition: 0.2s;
}

.dandra-field input:focus,
.dandra-field select:focus {
    border-color: var(--primary, #C7192D);
    outline: none;
    box-shadow: 0 0 0 3px rgba(199, 25, 45, 0.12);
}

.dandra-field input[readonly] {
    background: #faf7f7;
}

.dandra-field-hint {
    font-size: 0.75rem;
    color: var(--muted, #7a6a6d);
    margin-top: 4px;
}

.dandra-cep-row {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 10px;
    align-items: end;
}

.dandra-cep-link {
    height: 48px;
    display: inline-flex;
    align-items: center;
    padding: 0 16px;
    border: 1px solid #F0BAC2;
    border-radius: 12px;
    color: var(--primary, #C7192D);
    font-size: 0.82rem;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}

.dandra-cep-link:hover {
    background: var(--primary, #C7192D);
    color: #fff;
}

.dandra-register legend {
    grid-column: 1 / -1;
    font-weight: 800;
    font-size: 1.02rem;
    margin-top: 14px;
    padding-top: 20px;
    border-top: 1px solid var(--line, #eadfe1);
}

.dandra-check {
    grid-column: 1 / -1;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.88rem;
}

.dandra-check input {
    width: 18px;
    height: 18px;
    accent-color: var(--primary, #C7192D);
}

.dandra-submit {
    grid-column: 1 / -1;
    margin-top: 10px;
    width: 100%;
    min-height: 52px;
    border: 0;
    border-radius: 12px;
    background: var(--primary, #C7192D);
    color: #fff;
    font-weight: 800;
    font-size: 1rem;
    cursor: pointer;
    transition: 0.2s;
}

.dandra-submit:hover {
    background: var(--primary-dark, #7D0D1B);
}

@media (max-width: 640px) {
    .dandra-register-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<main id="primary" class="site-main">
    <div class="container">
        <div class="dandra-register">

            <h1 class="dandra-register-title"><?php esc_html_e('Complete os dados para criar sua conta', 'dandra'); ?></h1>
            <p class="dandra-register-sub"><?php esc_html_e('Todos os dados abaixo são obrigatórios.', 'dandra'); ?></p>

            <?php if (!empty($errors)) : ?>
                <ul class="dandra-errors">
                    <?php foreach ($errors as $erro) : ?>
                        <li><?php echo esc_html($erro); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(home_url('/cadastro/')); ?>" class="dandra-register-grid" novalidate>
                <?php wp_nonce_field('dandra_register'); ?>
                <input type="hidden" name="dandra_register" value="1">

                <!-- Dados pessoais -->
                <p class="dandra-field dandra-field-full">
                    <label for="reg-nome"><?php esc_html_e('Nome completo', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-nome" name="nome" value="<?php echo esc_attr($old['nome']); ?>" required>
                </p>

                <p class="dandra-field">
                    <label for="reg-cpf"><?php esc_html_e('CPF', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-cpf" name="cpf" inputmode="numeric" value="<?php echo esc_attr($old['cpf']); ?>" maxlength="14" required>
                </p>

                <p class="dandra-field">
                    <label for="reg-cep"><?php esc_html_e('CEP', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <span class="dandra-cep-row">
                        <input type="text" id="reg-cep" name="cep" inputmode="numeric" value="<?php echo esc_attr($old['cep']); ?>" maxlength="9" required>
                        <a class="dandra-cep-link" href="https://buscacepinter.correios.com.br/app/localidade_logradouro/index.php" target="_blank" rel="noopener">
                            <?php esc_html_e('Clique aqui se não souber o CEP.', 'dandra'); ?>
                        </a>
                    </span>
                </p>

                <p class="dandra-field dandra-field-full">
                    <label for="reg-endereco"><?php esc_html_e('Endereço', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-endereco" name="endereco" value="<?php echo esc_attr($old['endereco']); ?>" required readonly>
                </p>

                <p class="dandra-field">
                    <label for="reg-numero"><?php esc_html_e('Número', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-numero" name="numero" inputmode="numeric" value="<?php echo esc_attr($old['numero']); ?>" required>
                </p>

                <p class="dandra-field">
                    <label for="reg-complemento"><?php esc_html_e('Complemento', 'dandra'); ?></label>
                    <input type="text" id="reg-complemento" name="complemento" value="<?php echo esc_attr($old['complemento']); ?>">
                </p>

                <p class="dandra-field">
                    <label for="reg-bairro"><?php esc_html_e('Bairro', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-bairro" name="bairro" value="<?php echo esc_attr($old['bairro']); ?>" required readonly>
                </p>

                <p class="dandra-field">
                    <label for="reg-cidade"><?php esc_html_e('Cidade', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-cidade" name="cidade" value="<?php echo esc_attr($old['cidade']); ?>" required readonly>
                </p>

                <p class="dandra-field">
                    <label for="reg-estado"><?php esc_html_e('Estado', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-estado" name="estado" value="<?php echo esc_attr($old['estado']); ?>" maxlength="2" required readonly>
                </p>

                <p class="dandra-field">
                    <label for="reg-telefone"><?php esc_html_e('Telefone/celular', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-telefone" name="telefone" inputmode="numeric" value="<?php echo esc_attr($old['telefone']); ?>" maxlength="15" required>
                </p>

                <p class="dandra-field">
                    <label for="reg-nascimento"><?php esc_html_e('Data de nascimento', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="text" id="reg-nascimento" name="nascimento" inputmode="numeric" placeholder="<?php esc_attr_e('dia/mês/ano', 'dandra'); ?>" value="<?php echo esc_attr($old['nascimento']); ?>" maxlength="10" required>
                </p>

                <p class="dandra-field">
                    <label for="reg-sexo"><?php esc_html_e('Sexo', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <select id="reg-sexo" name="sexo" required>
                        <option value=""><?php esc_html_e('Selecione…', 'dandra'); ?></option>
                        <option value="feminino" <?php selected($old['sexo'], 'feminino'); ?>><?php esc_html_e('Feminino', 'dandra'); ?></option>
                        <option value="masculino" <?php selected($old['sexo'], 'masculino'); ?>><?php esc_html_e('Masculino', 'dandra'); ?></option>
                        <option value="outro" <?php selected($old['sexo'], 'outro'); ?>><?php esc_html_e('Outro', 'dandra'); ?></option>
                        <option value="prefiro-nao-informar" <?php selected($old['sexo'], 'prefiro-nao-informar'); ?>><?php esc_html_e('Prefiro não informar', 'dandra'); ?></option>
                    </select>
                </p>

                <p class="dandra-check">
                    <input type="checkbox" id="reg-promo" name="promo" value="1" <?php checked($old['promo'], '1'); ?>>
                    <label for="reg-promo"><?php esc_html_e('Desejo receber mensagens promocionais da loja.', 'dandra'); ?></label>
                </p>

                <legend><?php esc_html_e('E-mail e senha para iniciar sessão:', 'dandra'); ?></legend>

                <p class="dandra-field dandra-field-full">
                    <label for="reg-email"><?php esc_html_e('E-mail', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="email" id="reg-email" name="email" autocomplete="email" value="<?php echo esc_attr($old['email']); ?>" required>
                </p>

                <p class="dandra-field">
                    <label for="reg-senha"><?php esc_html_e('Senha', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="password" id="reg-senha" name="senha" autocomplete="new-password" minlength="8" required>
                    <span class="dandra-field-hint"><?php esc_html_e('Mínimo de 8 caracteres', 'dandra'); ?></span>
                </p>

                <p class="dandra-field">
                    <label for="reg-senha2"><?php esc_html_e('Redigite a senha', 'dandra'); ?>&nbsp;<span class="required">*</span></label>
                    <input type="password" id="reg-senha2" name="senha2" autocomplete="new-password" minlength="8" required>
                </p>

                <button type="submit" class="dandra-submit"><?php esc_html_e('Enviar', 'dandra'); ?></button>
            </form>
        </div>
    </div>
</main>

<script>
(function () {
    'use strict';

    /* Máscaras */
    function mask(el, fn) {
        if (!el) return;
        el.addEventListener('input', function () {
            el.value = fn(el.value.replace(/\D/g, ''));
        });
    }

    mask(document.getElementById('reg-cpf'), function (v) {
        if (v.length > 9) return v.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
        if (v.length > 6) return v.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
        if (v.length > 3) return v.replace(/(\d{3})(\d{1,3})/, '$1.$2');
        return v;
    });

    mask(document.getElementById('reg-cep'), function (v) {
        if (v.length > 5) return v.replace(/(\d{5})(\d{1,3})/, '$1-$2');
        return v;
    });

    mask(document.getElementById('reg-telefone'), function (v) {
        if (v.length > 10) return v.replace(/(\d{2})(\d{5})(\d{1,4})/, '($1) $2-$3');
        if (v.length > 6) return v.replace(/(\d{2})(\d{4})(\d{1,4})/, '($1) $2-$3');
        if (v.length > 2) return v.replace(/(\d{2})(\d{1,5})/, '($1) $2');
        return v;
    });

    mask(document.getElementById('reg-nascimento'), function (v) {
        if (v.length > 4) return v.replace(/(\d{2})(\d{2})(\d{1,4})/, '$1/$2/$3');
        if (v.length > 2) return v.replace(/(\d{2})(\d{1,2})/, '$1/$2');
        return v;
    });

    /* Auto-preenchimento do CEP (ViaCEP - mesma base dos Correios) */
    function setCepField(id, value, editable) {
        var f = document.getElementById(id);
        if (!f) return;
        f.value = value || '';
        f.readOnly = !editable;
    }

    var cepInput = document.getElementById('reg-cep');
    if (cepInput) {
        cepInput.addEventListener('blur', function () {
            var cep = cepInput.value.replace(/\D/g, '');
            if (cep.length !== 8) return;

            fetch('https://viacep.com.br/ws/' + cep + '/json/')
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.erro) {
                        window.alert('<?php echo esc_js(__('CEP não encontrado. Confira os números digitados.', 'dandra')); ?>');
                        setCepField('reg-endereco', '', true);
                        setCepField('reg-bairro', '', true);
                        setCepField('reg-cidade', '', true);
                        setCepField('reg-estado', '', true);
                        return;
                    }
                    // CEP "geral/único" (sem logradouro): libera edição de endereço e bairro
                    setCepField('reg-endereco', d.logradouro, !d.logradouro);
                    setCepField('reg-bairro', d.bairro, !d.bairro);
                    setCepField('reg-cidade', d.localidade, false);
                    setCepField('reg-estado', d.uf, false);
                    document.getElementById('reg-numero').focus();
                })
                .catch(function () {
                    /* sem rede: libera edição manual */
                    setCepField('reg-endereco', '', true);
                    setCepField('reg-bairro', '', true);
                    setCepField('reg-cidade', '', true);
                    setCepField('reg-estado', '', true);
                });
        });
    }
})();
</script>

<?php
get_footer();
