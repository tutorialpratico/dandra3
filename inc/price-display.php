<?php
/**
 * Dandra - Preco no Pix + parcelamento do Asaas na pagina de produto e nos cards.
 *
 * Este arquivo NAO altera o checkout, NAO cria taxas e NAO mexe no carrinho.
 * Ele apenas LE as configuracoes dos plugins e mostra, no catalogo, o mesmo
 * valor que o checkout tende a cobrar para um carrinho contendo apenas aquele
 * produto (sem frete/cupom, salvo overrides via filtros).
 *
 * Plugins suportados:
 *  - Pay for Payment for WooCommerce 2.x (opcoes pay4pay_* no gateway)
 *  - Pay for Payment for WooCommerce 3.x (pay4pay_general + pay4pay_payment_method_*)
 *  - Asaas Gateway for WooCommerce 2.6+ (max_installments, interest_installment,
 *    min_installment_value, min_total)
 *
 * @package Dandra
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('WooCommerce')) {
    return;
}

/* ========================================================================
   1. Helpers gerais
   ======================================================================== */

/**
 * Converte yes/no/1/true/on em booleano.
 *
 * @param mixed $value Valor.
 * @return bool
 */
function dandra_pd_is_true($value) {
    if (is_bool($value)) {
        return $value;
    }
    if (is_int($value) || is_float($value)) {
        return (float) $value > 0;
    }
    if (!is_string($value)) {
        return (bool) $value;
    }
    return in_array(strtolower(trim($value)), array('yes', '1', 'true', 'on'), true);
}

/**
 * Converte valores monetarios/percentuais brasileiros ou americanos em float.
 * Aceita "10", "10,5", "10.5", "1.234,56", "1,234.56" e "-5".
 *
 * @param mixed $value Valor bruto.
 * @return float
 */
function dandra_pd_number($value) {
    if (is_array($value) || is_object($value) || null === $value) {
        return 0.0;
    }

    $value = trim((string) $value);
    $value = preg_replace('/[^\d,.\-]/', '', $value);
    if ('' === $value || '-' === $value) {
        return 0.0;
    }

    $last_comma = strrpos($value, ',');
    $last_dot   = strrpos($value, '.');

    if (false !== $last_comma && false !== $last_dot) {
        if ($last_comma > $last_dot) {
            // 1.234,56 -> 1234.56
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        } else {
            // 1,234.56 -> 1234.56
            $value = str_replace(',', '', $value);
        }
    } elseif (false !== $last_comma) {
        // 10,5 -> 10.5 (e 1.234 como milhar vira 1234)
        $decimals = strlen($value) - $last_comma - 1;
        $value    = 3 === $decimals
            ? str_replace(',', '', $value)
            : str_replace(',', '.', $value);
    }

    return (float) $value;
}

/**
 * Arredonda para cima, igual ao Installments_Calculator_Helper do Asaas.
 *
 * @param float $value     Valor.
 * @param int   $precision Casas decimais.
 * @return float
 */
function dandra_pd_round_up($value, $precision = 2) {
    $pow = pow(10, (int) $precision);
    return ceil((float) $value * $pow) / $pow;
}

/**
 * Numero formatado para exibicao.
 *
 * @param float $number   Numero.
 * @param int   $decimals Decimais.
 * @return string
 */
function dandra_pd_number_i18n($number, $decimals = 2) {
    if (function_exists('number_format_i18n')) {
        return number_format_i18n((float) $number, (int) $decimals);
    }
    return number_format((float) $number, (int) $decimals, ',', '.');
}

/**
 * Preco em HTML, com a moeda configurada no WooCommerce.
 *
 * @param float $amount Valor.
 * @return string
 */
function dandra_pd_price_html($amount) {
    if (!function_exists('wc_price')) {
        return esc_html(dandra_pd_number_i18n($amount, 2));
    }
    return wp_kses_post(wc_price((float) $amount));
}

/**
 * Gateways registrados no WooCommerce (inclusive desativados).
 *
 * @return array
 */
function dandra_pd_registered_gateways() {
    static $gateways = null;

    if (is_array($gateways)) {
        return $gateways;
    }

    $gateways = array();

    if (function_exists('WC') && WC() && method_exists(WC(), 'payment_gateways')) {
        $manager = WC()->payment_gateways();
        if ($manager && method_exists($manager, 'payment_gateways')) {
            $all = $manager->payment_gateways();
            if (is_array($all)) {
                $gateways = $all;
            }
        }
    }

    return $gateways;
}

/**
 * Objeto de um gateway pelo ID.
 *
 * @param string $id ID do gateway.
 * @return object|null
 */
function dandra_pd_gateway_object($id) {
    $gateways = dandra_pd_registered_gateways();
    return isset($gateways[$id]) ? $gateways[$id] : null;
}

/**
 * Opcoes salvas de um gateway.
 *
 * @param string      $id      ID do gateway.
 * @param object|null $gateway Objeto do gateway.
 * @return array
 */
function dandra_pd_gateway_settings($id, $gateway = null) {
    $stored = get_option('woocommerce_' . $id . '_settings', array());
    if (!is_array($stored)) {
        $stored = array();
    }

    if ($gateway && isset($gateway->settings) && is_array($gateway->settings)) {
        // O banco de dados prevalece; o objeto completa defaults quando a option nao existe.
        $stored = array_merge($gateway->settings, $stored);
    }

    return $stored;
}

/**
 * Verifica se o gateway esta habilitado.
 *
 * @param string      $id        ID.
 * @param array       $settings  Opcoes.
 * @param object|null $gateway   Objeto.
 * @return bool
 */
function dandra_pd_gateway_enabled($id, $settings, $gateway) {
    if (array_key_exists('enabled', $settings)) {
        return dandra_pd_is_true($settings['enabled']);
    }
    if ($gateway && isset($gateway->enabled)) {
        return dandra_pd_is_true($gateway->enabled);
    }
    return true;
}

/**
 * Plugin Pay for Payment esta ativo?
 *
 * @return bool
 */
function dandra_pd_pay4pay_active() {
    $active = defined('PAY4PAYMENT_VERSION')
        || class_exists('Pay4Pay', false)
        || class_exists('Pay4Payment\\Plugin', false);

    return (bool) apply_filters('dandra_price_display_pay4pay_active', $active);
}

/**
 * Plugin Asaas esta ativo?
 *
 * @return bool
 */
function dandra_pd_asaas_active() {
    $active = function_exists('woo_asaas_check_dependencies')
        || class_exists('WC_Asaas\\WC_Asaas', false);

    return (bool) apply_filters('dandra_price_display_asaas_active', $active);
}

/**
 * IDs candidatos de gateway, com deteccao automatica dos IDs do Asaas.
 *
 * Filtros:
 *  - dandra_price_display_pix_gateway_ids
 *  - dandra_price_display_installments_gateway_ids
 *
 * @param string $type 'pix' ou 'installments'.
 * @return array
 */
function dandra_pd_gateway_candidates($type) {
    if ('pix' === $type) {
        $defaults = array(
            'asaas-pix',
            'asaas_pix',
            'woo-asaas-pix',
            'asaas-pix-gateway',
            'pix',
        );
    } else {
        $defaults = array(
            'asaas-credit-card',
            'asaas_credit_card',
            'woo-asaas-credit-card',
            'asaas-cc',
            'asaas-ticket',
            'asaas_ticket',
        );
    }

    $ids = apply_filters('dandra_price_display_' . $type . '_gateway_ids', $defaults, $type);
    if (!is_array($ids)) {
        $ids = $defaults;
    }

    foreach (dandra_pd_registered_gateways() as $id => $gateway) {
        $haystack = strtolower(
            (string) $id . ' ' .
            (isset($gateway->method_title) ? (string) $gateway->method_title : '') . ' ' .
            (isset($gateway->title) ? (string) $gateway->title : '')
        );

        // Evita confundir gateways de outros plugins (Stripe, Mercado Pago, etc.).
        $is_asaas = false !== strpos((string) $id, 'asaas') || false !== strpos($haystack, 'asaas');
        if (!$is_asaas) {
            continue;
        }

        if ('pix' === $type && false !== strpos($haystack, 'pix')) {
            $ids[] = $id;
        }

        if ('installments' === $type && (
            false !== strpos($haystack, 'credit') ||
            false !== strpos($haystack, 'card') ||
            false !== strpos($haystack, 'cart') ||
            false !== strpos($haystack, 'ticket') ||
            false !== strpos($haystack, 'boleto')
        )) {
            $ids[] = $id;
        }
    }

    return array_values(array_unique(array_filter(array_map('strval', $ids))));
}

/* ========================================================================
   2. Pay for Payment - leitura das configuracoes (2.x e 3.x)
   ======================================================================== */

/**
 * Defaults do Pay for Payment 2.x (class-pay4pay.php::get_default_settings()).
 *
 * @return array
 */
function dandra_pd_pay4pay_v2_defaults() {
    return array(
        'pay4pay_item_title'               => __('Extra Charge', 'dandra'),
        'pay4pay_charges_fixed'            => 0,
        'pay4pay_charges_percentage'       => 0,
        'pay4pay_charges_minimum'          => 0,
        'pay4pay_charges_maximum'          => 0,
        'pay4pay_disable_on_free_shipping' => 'no',
        'pay4pay_disable_on_zero_shipping' => 'no',
        'pay4pay_taxes'                    => 'no',
        'pay4pay_includes_taxes'           => 'yes',
        'pay4pay_tax_class'                => '',
        'pay4pay_enable_extra_fees'        => 'no',
        'pay4pay_include_shipping'         => 'no',
        'pay4pay_include_coupons'          => 'no',
        'pay4pay_include_cart_taxes'       => 'yes',
    );
}

/**
 * Defaults canonicos do Pay for Payment 3.x (Admin\Settings::DEFAULTS_METHODS).
 *
 * @return array
 */
function dandra_pd_pay4pay_v3_default_tier() {
    return array(
        'item_title'                  => '',
        'charges_fixed'               => 0,
        'charges_percentage_value'    => 0,
        'charges_percentage_minimum'  => 0,
        'charges_percentage_maximum'  => 0,
        'charges_percentage_include'  => array('taxes'),
        'conditions'                  => array(),
    );
}

/**
 * Dispara o filtro publico v2/v3 com o formato antigo e reabsorve overrides.
 * Assim snippets do lojista (woocommerce_pay4pay_get_current_gateway_settings)
 * tambem valem para a vitrine.
 *
 * @param array $settings Configuracao normalizada.
 * @return array|null Null quando um snippet desligou a taxa.
 */
function dandra_pd_apply_legacy_settings_filter($settings) {
    if (!has_filter('woocommerce_pay4pay_get_current_gateway_settings')) {
        return $settings;
    }

    $gateway = $settings['gateway'];
    if (!is_object($gateway)) {
        $gateway              = new stdClass();
        $gateway->id          = $settings['gateway_id'];
        $gateway->title       = $settings['title'] ? $settings['title'] : __('Pix', 'dandra');
        $gateway->settings    = $settings['gateway_settings'];
    }

    $include    = (array) $settings['include'];
    $disable_on = (array) $settings['disable_on'];
    $yes_no     = function ($value) { return $value ? 'yes' : 'no'; };

    $shaped = array_merge($settings['gateway_settings'], array(
        'pay4pay_item_title'               => (string) $settings['title'],
        'pay4pay_charges_fixed'            => $settings['fixed'],
        'pay4pay_charges_percentage'       => $settings['percentage'],
        'pay4pay_charges_minimum'          => $settings['minimum'],
        'pay4pay_charges_maximum'          => $settings['maximum'],
        'pay4pay_disable_on_free_shipping' => $yes_no(in_array('free_shipping', $disable_on, true)),
        'pay4pay_disable_on_zero_shipping' => $yes_no(in_array('zero_shipping', $disable_on, true)),
        'pay4pay_taxes'                    => $yes_no($settings['taxes']),
        'pay4pay_includes_taxes'           => $yes_no($settings['includes_taxes']),
        'pay4pay_tax_class'                => (string) $settings['tax_class'],
        'pay4pay_enable_extra_fees'        => $yes_no(in_array('fees', $include, true)),
        'pay4pay_include_shipping'         => $yes_no(in_array('shipping', $include, true)),
        'pay4pay_include_coupons'          => $yes_no(in_array('coupons', $include, true)),
        'pay4pay_include_cart_taxes'       => $yes_no(in_array('taxes', $include, true)),
    ));

    $filtered = apply_filters('woocommerce_pay4pay_get_current_gateway_settings', $shaped, $gateway);

    if (!$filtered) {
        return null;
    }
    if (!is_array($filtered)) {
        return $settings;
    }

    $amounts = array(
        'pay4pay_charges_fixed'      => 'fixed',
        'pay4pay_charges_percentage' => 'percentage',
        'pay4pay_charges_minimum'    => 'minimum',
        'pay4pay_charges_maximum'    => 'maximum',
    );
    foreach ($amounts as $v2_key => $key) {
        if (array_key_exists($v2_key, $filtered)) {
            $settings[$key] = dandra_pd_number($filtered[$v2_key]);
        }
    }

    if (array_key_exists('pay4pay_item_title', $filtered)) {
        $settings['title'] = (string) $filtered['pay4pay_item_title'];
    }
    if (array_key_exists('pay4pay_taxes', $filtered)) {
        $settings['taxes'] = dandra_pd_is_true($filtered['pay4pay_taxes']);
    }
    if (array_key_exists('pay4pay_includes_taxes', $filtered)) {
        $settings['includes_taxes'] = dandra_pd_is_true($filtered['pay4pay_includes_taxes']);
    }
    if (array_key_exists('pay4pay_tax_class', $filtered)) {
        $settings['tax_class'] = (string) $filtered['pay4pay_tax_class'];
    }

    $checkboxes = array(
        'pay4pay_enable_extra_fees'  => 'fees',
        'pay4pay_include_coupons'    => 'coupons',
        'pay4pay_include_shipping'   => 'shipping',
        'pay4pay_include_cart_taxes' => 'taxes',
    );
    $include = array();
    foreach ($checkboxes as $v2_key => $value) {
        $on = array_key_exists($v2_key, $filtered)
            ? dandra_pd_is_true($filtered[$v2_key])
            : in_array($value, (array) $settings['include'], true);
        if ($on) {
            $include[] = $value;
        }
    }
    $settings['include'] = $include;

    $disable_checkboxes = array(
        'pay4pay_disable_on_free_shipping' => 'free_shipping',
        'pay4pay_disable_on_zero_shipping' => 'zero_shipping',
    );
    $disable_on = array();
    foreach ($disable_checkboxes as $v2_key => $value) {
        $on = array_key_exists($v2_key, $filtered)
            ? dandra_pd_is_true($filtered[$v2_key])
            : in_array($value, (array) $settings['disable_on'], true);
        if ($on) {
            $disable_on[] = $value;
        }
    }
    $settings['disable_on'] = $disable_on;

    return $settings;
}

/**
 * Le configuracao do Pay for Payment 3.x.
 *
 * @param string      $id               Gateway ID.
 * @param array       $gateway_settings Opcoes do gateway.
 * @param object|null $gateway          Objeto do gateway.
 * @return array|null
 */
function dandra_pd_pay4pay_v3_settings($id, $gateway_settings, $gateway) {
    $general = get_option('pay4pay_general', array());
    if (!is_array($general) || empty($general['methods'])) {
        return null;
    }

    $methods = (array) $general['methods'];
    if (!in_array($id, $methods, true)) {
        return null;
    }

    $method = get_option('pay4pay_payment_method_' . $id, array());
    if (!is_array($method) || empty($method['extra_charge']) || !is_array($method['extra_charge'])) {
        return null;
    }

    $tiers = array_values($method['extra_charge']);
    $tier  = isset($tiers[0]) && is_array($tiers[0]) ? $tiers[0] : array();
    $tier  = array_merge(dandra_pd_pay4pay_v3_default_tier(), $tier);

    // Tier condicional e recurso Pro: na vitrine nao ha carrinho para avaliar.
    if (!empty($tier['conditions']) && !apply_filters('dandra_price_display_allow_conditional_tiers', false, $id, $tier)) {
        return null;
    }

    $settings = array(
        'version'           => '3',
        'gateway_id'        => $id,
        'gateway'           => $gateway,
        'gateway_settings'  => $gateway_settings,
        'title'             => (string) $tier['item_title'],
        'fixed'             => dandra_pd_number($tier['charges_fixed']),
        'percentage'        => dandra_pd_number($tier['charges_percentage_value']),
        'minimum'           => dandra_pd_number($tier['charges_percentage_minimum']),
        'maximum'           => dandra_pd_number($tier['charges_percentage_maximum']),
        'include'           => array_values(array_intersect(
            array('fees', 'coupons', 'shipping', 'taxes'),
            (array) $tier['charges_percentage_include']
        )),
        'taxes'             => isset($method['taxes']) ? dandra_pd_is_true($method['taxes']) : false,
        'includes_taxes'    => array_key_exists('includes_taxes', $method) ? dandra_pd_is_true($method['includes_taxes']) : true,
        'tax_class'         => isset($method['tax_class']) ? (string) $method['tax_class'] : '',
        'disable_on'        => array_values(array_intersect(
            array('free_shipping', 'zero_shipping'),
            isset($method['disable_on']) ? (array) $method['disable_on'] : array()
        )),
    );

    return dandra_pd_apply_legacy_settings_filter($settings);
}

/**
 * Le configuracao do Pay for Payment 2.x.
 *
 * @param string      $id               Gateway ID.
 * @param array       $gateway_settings Opcoes do gateway.
 * @param object|null $gateway          Objeto do gateway.
 * @return array|null
 */
function dandra_pd_pay4pay_v2_settings($id, $gateway_settings, $gateway) {
    $defaults = dandra_pd_pay4pay_v2_defaults();
    $keys     = array_keys($defaults);
    $raw      = array_merge($defaults, array_intersect_key($gateway_settings, $defaults));
    $found    = false;

    foreach ($keys as $key) {
        if (array_key_exists($key, $gateway_settings)) {
            $found = true;
        }

        // 2.2.x tambem grava cada campo em uma option separada.
        $individual = get_option('woocommerce_' . $id . '_' . $key, null);
        if (null !== $individual) {
            $found = true;
            if (!array_key_exists($key, $gateway_settings) || '' === $gateway_settings[$key]) {
                $raw[$key] = $individual;
            }
        }
    }

    if (!$found) {
        return null;
    }

    $include = array();
    if (dandra_pd_is_true($raw['pay4pay_enable_extra_fees'])) {
        $include[] = 'fees';
    }
    if (dandra_pd_is_true($raw['pay4pay_include_coupons'])) {
        $include[] = 'coupons';
    }
    if (dandra_pd_is_true($raw['pay4pay_include_shipping'])) {
        $include[] = 'shipping';
    }
    if (dandra_pd_is_true($raw['pay4pay_include_cart_taxes'])) {
        $include[] = 'taxes';
    }

    $disable_on = array();
    if (dandra_pd_is_true($raw['pay4pay_disable_on_free_shipping'])) {
        $disable_on[] = 'free_shipping';
    }
    if (dandra_pd_is_true($raw['pay4pay_disable_on_zero_shipping'])) {
        $disable_on[] = 'zero_shipping';
    }

    $settings = array(
        'version'          => '2',
        'gateway_id'       => $id,
        'gateway'          => $gateway,
        'gateway_settings' => $gateway_settings,
        'title'            => (string) $raw['pay4pay_item_title'],
        'fixed'            => dandra_pd_number($raw['pay4pay_charges_fixed']),
        'percentage'       => dandra_pd_number($raw['pay4pay_charges_percentage']),
        'minimum'          => dandra_pd_number($raw['pay4pay_charges_minimum']),
        'maximum'          => dandra_pd_number($raw['pay4pay_charges_maximum']),
        'include'          => $include,
        'taxes'            => dandra_pd_is_true($raw['pay4pay_taxes']),
        'includes_taxes'   => dandra_pd_is_true($raw['pay4pay_includes_taxes']),
        'tax_class'        => (string) $raw['pay4pay_tax_class'],
        'disable_on'       => $disable_on,
    );

    return dandra_pd_apply_legacy_settings_filter($settings);
}

/**
 * Configuracao efetiva do Pay for Payment para um gateway.
 *
 * @param string      $id               Gateway ID.
 * @param array       $gateway_settings Opcoes.
 * @param object|null $gateway          Objeto.
 * @return array|null
 */
function dandra_pd_pay4pay_settings($id, $gateway_settings, $gateway) {
    // 3.x migra sem apagar as chaves 2.x. Quando o 3.x esta ativo, a lista
    // "methods" e autoritativa: NAO fazemos fallback para chaves 2.x antigas
    // (senao um fee desligado no 3.x voltaria a aparecer na vitrine).
    $v3_active = (defined('PAY4PAYMENT_VERSION') && version_compare(PAY4PAYMENT_VERSION, '3.0.0', '>='))
        || is_array(get_option('pay4pay_general', null));

    if ($v3_active) {
        $settings = dandra_pd_pay4pay_v3_settings($id, $gateway_settings, $gateway);
    } else {
        $settings = dandra_pd_pay4pay_v2_settings($id, $gateway_settings, $gateway);
    }

    if ($settings) {
        $settings = apply_filters('dandra_price_display_pay4pay_settings', $settings, $id);
    }

    return $settings;
}

/**
 * Localiza o gateway Pix com desconto/taxa configurada.
 *
 * @return array|false|null
 */
function dandra_pd_find_pix_gateway() {
    static $cache = null;

    if (null !== $cache) {
        return $cache;
    }

    $cache = false;

    if (!dandra_pd_pay4pay_active()) {
        return $cache;
    }

    foreach (dandra_pd_gateway_candidates('pix') as $id) {
        $gateway  = dandra_pd_gateway_object($id);
        $settings = dandra_pd_gateway_settings($id, $gateway);

        if (!dandra_pd_gateway_enabled($id, $settings, $gateway)) {
            continue;
        }

        $pay4pay = dandra_pd_pay4pay_settings($id, $settings, $gateway);
        if (!$pay4pay) {
            continue;
        }
        if (0.0 === (float) $pay4pay['fixed'] && 0.0 === (float) $pay4pay['percentage']) {
            continue;
        }

        $cache = array(
            'id'              => $id,
            'gateway'         => $gateway,
            'gateway_settings'=> $settings,
            'pay4pay'         => $pay4pay,
        );
        break;
    }

    $cache = apply_filters('dandra_price_display_pix_gateway', $cache);
    return $cache;
}

/* ========================================================================
   3. Calculo espelho do fee do Pay for Payment
   ======================================================================== */

/**
 * Preco bruto do produto (minimo para variaveis).
 *
 * @param WC_Product $product Produto.
 * @return float
 */
function dandra_pd_raw_price($product) {
    if (method_exists($product, 'is_type') && $product->is_type('variable') && method_exists($product, 'get_variation_price')) {
        return (float) $product->get_variation_price('min');
    }
    return (float) $product->get_price();
}

/**
 * Snapshot tipo-carrinho usado no calculo.
 *
 * Por padrao considera UM produto, sem frete, sem cupom e sem outras taxas.
 * Use dandra_price_display_cart_snapshot para informar frete/cupons reais.
 *
 * @param WC_Product $product Produto.
 * @param int        $qty     Quantidade.
 * @return array
 */
function dandra_pd_cart_snapshot($product, $qty) {
    $raw = dandra_pd_raw_price($product);
    $qty = max(1, (int) $qty);

    $excl = function_exists('wc_get_price_excluding_tax')
        ? (float) wc_get_price_excluding_tax($product, array('price' => $raw, 'qty' => $qty))
        : $raw * $qty;

    $incl = function_exists('wc_get_price_including_tax')
        ? (float) wc_get_price_including_tax($product, array('price' => $raw, 'qty' => $qty))
        : $raw * $qty;

    $display = function_exists('wc_get_price_to_display')
        ? (float) wc_get_price_to_display($product, array('price' => $raw, 'qty' => $qty))
        : $raw * $qty;

    $snapshot = array(
        'display_total'       => $display,
        'subtotal_ex_tax'     => $excl,
        'tax_total'           => max(0.0, $incl - $excl),
        'shipping_total'      => 0.0,
        'shipping_tax_total'  => 0.0,
        'fee_total'           => 0.0,
        'discount'            => 0.0,
        'shipping_known'      => false,
    );

    return apply_filters('dandra_price_display_cart_snapshot', $snapshot, $product, $qty);
}

/**
 * Cliente isento de impostos?
 *
 * @return bool
 */
function dandra_pd_vat_exempt() {
    if (function_exists('WC') && WC() && isset(WC()->customer) && is_object(WC()->customer)
        && method_exists(WC()->customer, 'is_vat_exempt')) {
        return (bool) WC()->customer->is_vat_exempt();
    }
    return false;
}

/**
 * Resolve a classe fiscal "inherit" como o FeeEngine 3.x do Pay for Payment.
 *
 * Com um unico produto na vitrine, a classe do item e a classe do produto.
 * A classe padrao ('') continua sendo a resposta quando nao ha classe.
 *
 * @param string     $tax_class Classe configurada.
 * @param WC_Product $product   Produto.
 * @return string
 */
function dandra_pd_resolve_tax_class($tax_class, $product) {
    if ('inherit' === $tax_class && method_exists($product, 'get_tax_class')) {
        return (string) $product->get_tax_class();
    }
    return (string) $tax_class;
}

/**
 * Tax rates para a taxa do plugin.
 *
 * @param string     $tax_class Classe fiscal.
 * @param WC_Product $product   Produto.
 * @return array
 */
function dandra_pd_tax_rates($tax_class, $product) {
    $rates = array();

    if (function_exists('wc_tax_enabled') && wc_tax_enabled() && class_exists('WC_Tax')) {
        if ('inherit' === $tax_class && method_exists($product, 'get_tax_class')) {
            $tax_class = (string) $product->get_tax_class();
        }
        $rates = WC_Tax::get_rates($tax_class);
    }

    if (!is_array($rates)) {
        $rates = array();
    }

    return apply_filters('dandra_price_display_tax_rates', $rates, $tax_class, $product);
}

/**
 * Ha frete gratis provavel para este produto? (aproximacao conservadora)
 *
 * @param WC_Product $product  Produto.
 * @param array      $snapshot Snapshot.
 * @return bool
 */
function dandra_pd_free_shipping_likely($product, $snapshot) {
    if (method_exists($product, 'needs_shipping') && !$product->needs_shipping()) {
        return false;
    }

    $likely = false;
    $config = get_option('woocommerce_free_shipping_settings', array());

    if (is_array($config) && !empty($config)) {
        $enabled  = !isset($config['enabled']) || dandra_pd_is_true($config['enabled']);
        $requires = isset($config['requires']) ? (string) $config['requires'] : '';
        $min      = isset($config['min_amount']) ? dandra_pd_number($config['min_amount']) : 0.0;

        if ($enabled && ('' === $requires || ('min_amount' === $requires && $min > 0 && $snapshot['display_total'] >= $min))) {
            $likely = true;
        }
    }

    return (bool) apply_filters('dandra_price_display_free_shipping_likely', $likely, $product, $snapshot);
}

/**
 * Frete tende a zero? (produto virtual, frete gratis, ou informado via filtro)
 *
 * @param WC_Product $product  Produto.
 * @param array      $snapshot Snapshot.
 * @return bool
 */
function dandra_pd_shipping_likely_zero($product, $snapshot) {
    if (method_exists($product, 'needs_shipping') && !$product->needs_shipping()) {
        return true;
    }
    if (!empty($snapshot['shipping_known']) && (float) $snapshot['shipping_total'] <= 0) {
        return true;
    }
    if (dandra_pd_free_shipping_likely($product, $snapshot)) {
        return true;
    }
    return (bool) apply_filters('dandra_price_display_shipping_likely_zero', false, $product, $snapshot);
}

/**
 * Calcula a fee exatamente como o plugin (base, min/max, filtros, impostos).
 *
 * @param array      $pay4pay Configuracao normalizada.
 * @param WC_Product $product Produto.
 * @param int        $qty     Quantidade.
 * @return array|null
 */
function dandra_pd_calculate_pay4pay_fee($pay4pay, $product, $qty) {
    $snapshot = dandra_pd_cart_snapshot($product, $qty);
    $total    = (float) $snapshot['display_total'];

    if ($total <= 0) {
        return null; // Guards::is_nothing_to_pay()
    }

    $disable_on = (array) $pay4pay['disable_on'];
    if (in_array('zero_shipping', $disable_on, true) && dandra_pd_shipping_likely_zero($product, $snapshot)) {
        return null;
    }
    if (in_array('free_shipping', $disable_on, true) && dandra_pd_free_shipping_likely($product, $snapshot)) {
        return null;
    }

    $gateway    = $pay4pay['gateway'] ? $pay4pay['gateway'] : (object) array('id' => $pay4pay['gateway_id']);
    $gateway_id = (string) $pay4pay['gateway_id'];
    $include    = (array) $pay4pay['include'];

    $fixed      = (float) apply_filters('woocommerce_pay4pay_charges_fixed', $pay4pay['fixed'], $gateway, 0);
    $percentage = (float) apply_filters('woocommerce_pay4pay_charges_percentage', $pay4pay['percentage'], $gateway, 0);
    $cost       = $fixed;
    $base       = 0.0;

    if ($percentage) {
        $base = (float) $snapshot['subtotal_ex_tax'];

        if (in_array('shipping', $include, true)) {
            $base += (float) $snapshot['shipping_total'];
        }
        if (in_array('fees', $include, true)) {
            $base += (float) $snapshot['fee_total'];
        }
        if (in_array('coupons', $include, true)) {
            $base -= (float) $snapshot['discount'];
        }
        if (in_array('taxes', $include, true)) {
            $base += (float) $snapshot['tax_total'];
            if (in_array('shipping', $include, true)) {
                $base += (float) $snapshot['shipping_tax_total'];
            }
        }

        $cost += $base * ($percentage / 100);
    }

    $apply = (0.0 !== (float) $cost);
    $apply = apply_filters('woocommerce_pay4pay_apply', $apply, $cost, $base, $gateway, 0);
    $apply = apply_filters('woocommerce_pay4pay_applyfor_' . $gateway_id, $apply, $cost, $base, $gateway, 0);
    if (!$apply) {
        return null;
    }

    // Min/max so existem quando ha percentual configurado (paridade com o plugin).
    if ($pay4pay['percentage']) {
        $min_cost = !empty($pay4pay['minimum'])
            ? (float) apply_filters('woocommerce_pay4pay_charges_minimum', $pay4pay['minimum'], $gateway, 0)
            : -INF;
        $max_cost = !empty($pay4pay['maximum'])
            ? (float) apply_filters('woocommerce_pay4pay_charges_maximum', $pay4pay['maximum'], $gateway, 0)
            : INF;

        $cost = max($min_cost, $cost);
        $cost = min($max_cost, $cost);
    }

    $taxable       = (bool) $pay4pay['taxes'];
    $includes_tax  = (bool) $pay4pay['includes_taxes'];
    $tax_class     = dandra_pd_resolve_tax_class((string) $pay4pay['tax_class'], $product);

    $tax_rates = dandra_pd_tax_rates($tax_class, $product);
    $factor    = 1.0;
    foreach ($tax_rates as $rate) {
        if (is_array($rate) && isset($rate['rate'])) {
            $factor += (float) $rate['rate'] / 100;
        }
    }
    if ($factor <= 0) {
        $factor = 1.0;
    }

    // WC_Cart::add_fee() recebe valor liquido; o plugin deflaciona quando o
    // valor digitado ja inclui imposto. No 3.x a deflacao acontece ANTES da
    // isencao de impostos: um cliente isento recebe o liquido, nao o bruto.
    if ($taxable && $includes_tax) {
        $cost /= $factor;
    }

    // FeeEngine 3.x aplica a isencao depois da deflacao e antes do filtro
    // woocommerce_pay4pay_{id}_amount.
    if (dandra_pd_vat_exempt()) {
        $taxable = false;
    }

    $cost = apply_filters(
        'woocommerce_pay4pay_' . $gateway_id . '_amount',
        $cost,
        $base,
        $gateway,
        $taxable,
        $includes_tax,
        $tax_class,
        0
    );
    $precision = function_exists('wc_get_rounding_precision') ? wc_get_rounding_precision() : 2;
    $cost      = round((float) $cost, $precision);

    // Efeito final no total do carrinho (devolve o imposto que o WC adiciona).
    $effective_fee = $cost;
    if ($taxable) {
        $effective_fee = $cost * $factor;
    }

    $effective_fee = (float) apply_filters(
        'dandra_price_display_pix_fee',
        $effective_fee,
        $cost,
        $pay4pay,
        $product,
        $snapshot
    );

    $final_total = max(0.0, $total + $effective_fee);

    // So exibimos quando ha DESCONTO (fee negativa). Taxa positiva nao e "desconto no Pix".
    if ($final_total <= 0 || $final_total >= $total) {
        return null;
    }

    return array(
        'fee'           => $cost,
        'effective_fee' => $effective_fee,
        'base'          => $base,
        'display_total' => $total,
        'total'         => $final_total,
        'percent'       => (int) round((1 - ($final_total / $total)) * 100),
        'snapshot'      => $snapshot,
    );
}

/**
 * Dados do bloco Pix.
 *
 * @param WC_Product $product Produto.
 * @param int        $qty     Quantidade.
 * @param string     $context Contexto.
 * @return array|null
 */
function dandra_pd_get_pix_data($product, $qty, $context) {
    $found = dandra_pd_find_pix_gateway();
    if (!$found) {
        return null;
    }

    $fee = dandra_pd_calculate_pay4pay_fee($found['pay4pay'], $product, $qty);
    if (!$fee) {
        return null;
    }

    $data = array(
        'gateway_id'    => $found['id'],
        'title'         => $found['pay4pay']['title'],
        'version'       => $found['pay4pay']['version'],
        'total'         => $fee['total'],
        'original'      => $fee['display_total'],
        'fee'           => $fee['fee'],
        'effective_fee' => $fee['effective_fee'],
        'percent'       => $fee['percent'],
    );

    return apply_filters('dandra_price_display_pix_data', $data, $product, $qty, $context, $found, $fee);
}

/* ========================================================================
   4. Asaas - parcelamento
   ======================================================================== */

/**
 * Produto e assinatura? O Asaas desliga parcelamento nesse caso.
 *
 * @param WC_Product $product Produto.
 * @return bool
 */
function dandra_pd_is_subscription($product) {
    if (class_exists('WC_Subscriptions_Product') && method_exists('WC_Subscriptions_Product', 'is_subscription')) {
        return (bool) WC_Subscriptions_Product::is_subscription($product);
    }
    $type = method_exists($product, 'get_type') ? (string) $product->get_type() : '';
    return in_array($type, array('subscription', 'variable-subscription', 'subscription_variation'), true);
}

/**
 * Localiza o gateway Asaas com parcelamento habilitado.
 *
 * @return array|false|null
 */
function dandra_pd_find_installments_gateway() {
    static $cache = null;

    if (null !== $cache) {
        return $cache;
    }

    $cache = false;

    if (!dandra_pd_asaas_active()) {
        return $cache;
    }

    foreach (dandra_pd_gateway_candidates('installments') as $id) {
        $gateway  = dandra_pd_gateway_object($id);
        $settings = dandra_pd_gateway_settings($id, $gateway);

        if (!dandra_pd_gateway_enabled($id, $settings, $gateway)) {
            continue;
        }

        $max = isset($settings['max_installments']) ? absint($settings['max_installments']) : 0;
        if ($max < 2) {
            continue; // 0/1 = sem parcelamento no checkout do Asaas
        }

        $prefix = (false !== strpos($id, 'ticket') || false !== strpos($id, 'boleto')) ? 'ticket' : 'cc';
        $label  = 'ticket' === $prefix ? __('no boleto', 'dandra') : __('no cartão', 'dandra');

        $cache = array(
            'id'       => $id,
            'gateway'  => $gateway,
            'settings' => $settings,
            'prefix'   => $prefix,
            'label'    => apply_filters('dandra_price_display_installments_label', $label, $id, $prefix),
        );
        break;
    }

    $cache = apply_filters('dandra_price_display_installments_gateway', $cache);
    return $cache;
}

/**
 * Dados de parcelamento conforme max_installments, interest_installment,
 * min_installment_value e min_total do Asaas.
 *
 * @param WC_Product $product Produto.
 * @param int        $qty     Quantidade.
 * @param string     $context Contexto.
 * @return array|null
 */
function dandra_pd_get_installments_data($product, $qty, $context) {
    $found = dandra_pd_find_installments_gateway();
    if (!$found) {
        return null;
    }

    if (dandra_pd_is_subscription($product)) {
        return null;
    }

    $snapshot = dandra_pd_cart_snapshot($product, $qty);
    $total    = (float) $snapshot['display_total'];
    if ($total <= 0) {
        return null;
    }

    $settings = $found['settings'];
    $prefix   = $found['prefix'];

    $api_max = (int) apply_filters(
        'woocommerce_asaas_' . $prefix . '_max_installments',
        'ticket' === $prefix ? 60 : 12
    );
    $max = min(absint($settings['max_installments']), max(0, $api_max));

    $min_installments = max(1, (int) apply_filters('woocommerce_asaas_' . $prefix . '_min_installments', 1));
    if ($max <= $min_installments) {
        return null; // paridade com Installments_Checkout::get_installment_list() 2.7.9
    }

    $min_total = isset($settings['min_total']) ? dandra_pd_number($settings['min_total']) : 0.0;
    if ($min_total > 0 && $total <= $min_total) {
        return null; // gateway indisponivel (Gateway::is_available())
    }

    $min_value = isset($settings['min_installment_value']) ? dandra_pd_number($settings['min_installment_value']) : 0.0;
    $api_min   = (float) apply_filters('woocommerce_asaas_' . $prefix . '_min_installment_value', 5);
    $min_value = max($min_value, max(0.0, $api_min));

    $qty_max = $min_value > 0 ? (int) min(floor($total / $min_value), $max) : $max;
    if ($qty_max <= 1) {
        return null;
    }

    $interest = array();
    if (!empty($settings['interest_installment']) && is_array($settings['interest_installment'])) {
        foreach ($settings['interest_installment'] as $index => $rate) {
            $interest[(int) $index] = abs(dandra_pd_number($rate));
        }
        ksort($interest);
    }

    $options    = array();
    $free_limit = 0;
    for ($i = 1; $i <= $qty_max; $i++) {
        $rate = isset($interest[$i]) ? (float) $interest[$i] : 0.0;
        $base = $total / $i;
        $per  = $rate > 0 ? dandra_pd_round_up($base * (1 + $rate / 100), 2) : $base;

        $options[$i] = array(
            'n'        => $i,
            'per'      => $per,
            'interest' => $rate,
        );

        if ($rate <= 0) {
            $free_limit = $i;
        }
    }

    $data = array(
        'gateway_id' => $found['id'],
        'label'      => $found['label'],
        'total'      => $total,
        'max'        => $qty_max,
        'configured' => $max,
        'free_limit' => $free_limit,
        'min_value'  => $min_value,
        'options'    => $options,
    );

    return apply_filters('dandra_price_display_installments_data', $data, $product, $qty, $context, $found, $snapshot);
}

/* ========================================================================
   5. Renderizacao
   ======================================================================== */

/**
 * Renderiza (ou retorna) o bloco de preco extra.
 *
 * @param WC_Product|null $product Produto. Usa o global quando null.
 * @param string          $context 'single', 'loop' ou 'card'.
 * @param array           $args    qty, echo, force.
 * @return string
 */
function dandra_pd_render_extras($product = null, $context = 'loop', $args = array()) {
    static $rendered = array();

    if (null === $product) {
        global $product;
    }

    $args = wp_parse_args($args, array(
        'qty'   => 1,
        'echo'  => true,
        'force' => false,
    ));

    if (!$product || !is_a($product, 'WC_Product')) {
        return '';
    }

    $qty     = max(1, min(99, (int) $args['qty']));
    $context = in_array($context, array('single', 'loop', 'card'), true) ? $context : 'loop';

    if (!apply_filters('dandra_price_display_enabled', true, $product, $context, $args)) {
        return '';
    }

    // Evita duplicar caso outro template chame woocommerce_single_product_summary.
    $render_key = $context . ':' . $product->get_id() . ':' . $qty;
    if ('single' === $context && !empty($rendered[$render_key]) && empty($args['force'])) {
        return '';
    }

    $pix          = dandra_pd_get_pix_data($product, $qty, $context);
    $installments = dandra_pd_get_installments_data($product, $qty, $context);

    if (!$pix && !$installments) {
        return '';
    }

    // Texto enxuto: a linha do Pix mostra apenas "PIX valor".
    // "a partir de", "no Pix" e "-N%" nao aparecem mais por padrao.
    $qty_note = $qty > 1
        ? '<span class="dandra-pd-qty">' . esc_html(sprintf(__('para %d unidades', 'dandra'), $qty)) . '</span>'
        : '';

    $html = '<div class="dandra-pd dandra-pd--' . esc_attr($context) . '"'
        . ' data-product-id="' . esc_attr((string) $product->get_id()) . '"'
        . ' data-qty="' . esc_attr((string) $qty) . '">';

    /* ---------------------------- PIX ---------------------------- */
    if ($pix) {
        // Por padrao: badge + valor. O sufixo e o percentual podem ser
        // reativados por filtro, sem mudar o calculo nem o checkout.
        $label = apply_filters('dandra_price_display_pix_label', '', $pix, $product);
        $show_percent = (bool) apply_filters(
            'dandra_price_display_show_pix_percent',
            false,
            $pix,
            $product,
            $context
        );

        $off = ($show_percent && $pix['percent'] > 0)
            ? '<span class="dandra-pd-pix-off">-' . esc_html((string) $pix['percent']) . '%</span>'
            : '';

        $html .= '<p class="dandra-pd-pix">';
        $html .= '<span class="dandra-pd-pix-badge">' . esc_html__('PIX', 'dandra') . '</span>';
        $html .= '<strong class="dandra-pd-pix-price">' . dandra_pd_price_html($pix['total']) . '</strong>';
        if ('' !== (string) $label) {
            $html .= '<span class="dandra-pd-pix-label">' . esc_html($label) . '</span>';
        }
        $html .= $off . $qty_note;
        $html .= '</p>';
    }

    /* ------------------------ PARCELAMENTO ----------------------- */
    if ($installments) {
        $options    = $installments['options'];
        $free_limit = (int) $installments['free_limit'];
        $max        = (int) $installments['max'];

        // Texto enxuto tambem nos produtos variaveis: sem "a partir de".
        // O preco minimo da variacao continua sendo usado no calculo; ao
        // escolher uma variacao, o AJAX recalcula com o preco real.
        $free_format = esc_html__('ou até %1$dx de %2$s sem juros', 'dandra');
        $paid_format = esc_html__('ou até %1$dx de %2$s com juros', 'dandra');

        if ($free_limit >= 2) {
            $summary = sprintf(
                /* translators: 1: installments, 2: installment price */
                $free_format,
                $free_limit,
                dandra_pd_price_html($options[$free_limit]['per'])
            );
        } else {
            $summary = sprintf(
                /* translators: 1: installments, 2: installment price */
                $paid_format,
                $max,
                dandra_pd_price_html($options[$max]['per'])
            );
        }

        $html .= '<p class="dandra-pd-installments">' . $summary
            . '<span class="dandra-pd-method">' . esc_html($installments['label']) . '</span>'
            . $qty_note . '</p>';

        if ('single' === $context && $free_limit >= 2 && $max > $free_limit) {
            $html .= '<p class="dandra-pd-installments-extra">' . sprintf(
                /* translators: 1: installments, 2: installment price */
                esc_html__('ou %1$dx de %2$s com juros', 'dandra'),
                $max,
                dandra_pd_price_html($options[$max]['per'])
            ) . '</p>';
        }

        if ('single' === $context) {
            $html .= '<details class="dandra-pd-plans">';
            $html .= '<summary>' . esc_html__('Ver todas as opções de parcelamento', 'dandra') . '</summary>';
            $html .= '<ul class="dandra-pd-plans-list">';
            foreach ($options as $option) {
                if ($option['interest'] > 0) {
                    $note = sprintf(
                        /* translators: %s: interest rate */
                        esc_html__('com %s%% de juros', 'dandra'),
                        esc_html(dandra_pd_number_i18n($option['interest'], 2))
                    );
                } else {
                    $note = esc_html__('sem juros', 'dandra');
                }

                $html .= '<li><span>' . sprintf(
                    /* translators: 1: installments, 2: installment price */
                    esc_html__('%1$dx de %2$s', 'dandra'),
                    (int) $option['n'],
                    dandra_pd_price_html($option['per'])
                ) . '</span><span class="dandra-pd-plan-note">' . $note . '</span></li>';
            }
            $html .= '</ul></details>';
        }
    }

    $html .= '</div>';

    if ('single' === $context) {
        $rendered[$render_key] = true;
    }

    $html = apply_filters('dandra_price_display_html', $html, $product, $context, $args, $pix, $installments);

    if ($args['echo']) {
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML montado com esc_* / wp_kses_post().
    }

    return $html;
}

/**
 * Hook padrao do loop WooCommerce (shop, categorias, relacionados).
 */
function dandra_pd_loop_extras() {
    global $product;
    dandra_pd_render_extras($product, 'loop');
}
add_action('woocommerce_after_shop_loop_item_title', 'dandra_pd_loop_extras', 15);

/**
 * Fallback para templates que usam o summary padrao do WooCommerce.
 */
function dandra_pd_single_summary_extras() {
    global $product;
    dandra_pd_render_extras($product, 'single');
}
add_action('woocommerce_single_product_summary', 'dandra_pd_single_summary_extras', 15);

/* ========================================================================
   6. AJAX: atualiza variacoes e quantidade na pagina de produto
   ======================================================================== */

add_action('wp_ajax_dandra_price_display', 'dandra_pd_ajax_price_display');
add_action('wp_ajax_nopriv_dandra_price_display', 'dandra_pd_ajax_price_display');

/**
 * Recalcula no servidor (uma unica fonte de verdade para o calculo).
 */
function dandra_pd_ajax_price_display() {
    if (false === check_ajax_referer('dandra_nonce', 'nonce', false)) {
        wp_send_json_error(array('message' => __('Nonce inválido.', 'dandra')), 403);
    }

    $product_id   = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;
    $variation_id = isset($_POST['variation_id']) ? absint(wp_unslash($_POST['variation_id'])) : 0;
    $qty          = isset($_POST['qty']) ? absint(wp_unslash($_POST['qty'])) : 1;
    $qty          = max(1, min(99, $qty));
    $context      = isset($_POST['context']) ? sanitize_key(wp_unslash($_POST['context'])) : 'single';
    if ('single' !== $context) {
        $context = 'loop';
    }

    if (!$product_id) {
        wp_send_json_error(array('message' => __('Produto inválido.', 'dandra')), 400);
    }

    if ($variation_id) {
        if ((int) wp_get_post_parent_id($variation_id) !== $product_id) {
            wp_send_json_error(array('message' => __('Variação inválida.', 'dandra')), 400);
        }
        $product = wc_get_product($variation_id);
    } else {
        $product = wc_get_product($product_id);
    }

    if (!$product || !is_a($product, 'WC_Product')) {
        wp_send_json_error(array('message' => __('Produto não encontrado.', 'dandra')), 404);
    }

    $html = dandra_pd_render_extras($product, $context, array(
        'qty'   => $qty,
        'echo'  => false,
        'force' => true,
    ));

    wp_send_json_success(array(
        'html'         => $html,
        'qty'          => $qty,
        'variation_id' => $variation_id,
    ));
}

/* ========================================================================
   7. Diagnostico para teste no localhost: [dandra_precos_debug]
   ======================================================================== */

add_shortcode('dandra_precos_debug', 'dandra_pd_debug_shortcode');

/**
 * Shortcode de diagnostico (somente administradores). Nunca mostra API key.
 *
 * Uso: [dandra_precos_debug] ou [dandra_precos_debug produto="123"]
 *
 * @param array $atts Atributos.
 * @return string
 */
function dandra_pd_debug_shortcode($atts) {
    if (!current_user_can('manage_options')) {
        return '';
    }

    $atts = shortcode_atts(array('produto' => 0), $atts, 'dandra_precos_debug');
    $pid  = absint($atts['produto']);
    if (!$pid && function_exists('is_product') && is_product()) {
        $pid = get_the_ID();
    }

    $product = $pid && function_exists('wc_get_product') ? wc_get_product($pid) : null;

    $rows = array();
    $rows[] = array('WooCommerce', function_exists('WC') && WC() && isset(WC()->version) ? WC()->version : __('não detectado', 'dandra'));
    $rows[] = array('Pay for Payment', defined('PAY4PAYMENT_VERSION') ? PAY4PAYMENT_VERSION : __('não detectado', 'dandra'));
    $rows[] = array('Asaas', dandra_pd_asaas_active() ? __('ativo', 'dandra') : __('não detectado', 'dandra'));
    $rows[] = array('IDs Pix candidatos', implode(', ', dandra_pd_gateway_candidates('pix')));
    $rows[] = array('IDs parcelamento candidatos', implode(', ', dandra_pd_gateway_candidates('installments')));

    $pix = dandra_pd_find_pix_gateway();
    $rows[] = array('Gateway Pix escolhido', $pix ? $pix['id'] : __('nenhum', 'dandra'));
    if ($pix) {
        $p = $pix['pay4pay'];
        $rows[] = array('Pay4Pay versao/settings', $p['version']);
        $rows[] = array('Fixo / Percentual', dandra_pd_number_i18n($p['fixed'], 2) . ' / ' . dandra_pd_number_i18n($p['percentage'], 2) . '%');
        $rows[] = array('Min / Max', dandra_pd_number_i18n($p['minimum'], 2) . ' / ' . dandra_pd_number_i18n($p['maximum'], 2));
        $rows[] = array('Base percentual', implode(', ', $p['include']));
        $rows[] = array('Impostos / ja inclui / classe', ($p['taxes'] ? 'sim' : 'não') . ' / ' . ($p['includes_taxes'] ? 'sim' : 'não') . ' / ' . ($p['tax_class'] ? $p['tax_class'] : 'padrão'));
        $rows[] = array('Desligar em', $p['disable_on'] ? implode(', ', $p['disable_on']) : __('nenhum', 'dandra'));
        $rows[] = array('Titulo da taxa', $p['title'] ? $p['title'] : __('(vazio)', 'dandra'));
    }

    $inst = dandra_pd_find_installments_gateway();
    $rows[] = array('Gateway parcelamento', $inst ? $inst['id'] : __('nenhum', 'dandra'));
    if ($inst) {
        $s = $inst['settings'];
        $rows[] = array('max_installments', isset($s['max_installments']) ? (string) $s['max_installments'] : __('(vazio)', 'dandra'));
        $rows[] = array('min_installment_value', isset($s['min_installment_value']) ? (string) $s['min_installment_value'] : __('(vazio)', 'dandra'));
        $rows[] = array('min_total', isset($s['min_total']) ? (string) $s['min_total'] : __('(vazio)', 'dandra'));
        $interest = isset($s['interest_installment']) && is_array($s['interest_installment']) ? $s['interest_installment'] : array();
        $parts = array();
        foreach ($interest as $k => $v) {
            $parts[] = $k . 'x=' . dandra_pd_number_i18n(dandra_pd_number($v), 2) . '%';
        }
        $rows[] = array('Juros por parcela', $parts ? implode(' | ', $parts) : __('(vazio = sem juros)', 'dandra'));
    }

    if ($product && is_a($product, 'WC_Product')) {
        $snapshot = dandra_pd_cart_snapshot($product, 1);
        $rows[] = array('Produto de teste', $product->get_name() . ' (#' . $product->get_id() . ')');
        $rows[] = array('Preço de vitrine', dandra_pd_price_html($snapshot['display_total']));
        $pix_data = dandra_pd_get_pix_data($product, 1, 'debug');
        $rows[] = array('Preço Pix calculado', $pix_data ? dandra_pd_price_html($pix_data['total']) . ' (-' . $pix_data['percent'] . '%)' : __('não exibido', 'dandra'));
        $inst_data = dandra_pd_get_installments_data($product, 1, 'debug');
        $rows[] = array('Parcelamento calculado', $inst_data ? $inst_data['max'] . 'x / sem juros até ' . $inst_data['free_limit'] . 'x' : __('não exibido', 'dandra'));
    }

    $html = '<div class="dandra-pd-debug"><h3>' . esc_html__('Diagnóstico Dandra - Preço Pix / Parcelamento', 'dandra') . '</h3><table><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr><th>' . esc_html($row[0]) . '</th><td>' . wp_kses_post($row[1]) . '</td></tr>';
    }
    $html .= '</tbody></table><p>' . esc_html__('Se algum campo estiver "não detectado", confirme se o plugin está ativo e se as configurações foram salvas.', 'dandra') . '</p></div>';

    return $html;
}
