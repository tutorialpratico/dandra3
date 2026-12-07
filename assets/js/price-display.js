/* ======================================================================
   Dandra - Atualiza preco Pix / parcelamento ao trocar variacao ou quantidade
   O calculo continua no PHP (inc/price-display.php), via admin-ajax.
   ====================================================================== */
(function ($) {
    'use strict';

    var host = document.querySelector('.dandra-pd-host');
    if (!host || !window.dandra || !window.dandra.ajaxUrl || !window.dandra.nonce) {
        return;
    }

    var cfg        = window.dandra;
    var productId  = parseInt(host.getAttribute('data-product-id'), 10) || 0;
    var timer      = null;
    var pending    = null;
    var requestSeq = 0;
    var lastKey    = '';

    if (!productId) {
        return;
    }

    function getQty() {
        var input = document.querySelector('form.cart input.qty') ||
                    document.querySelector('.variations_form input.qty');
        var qty = input ? parseInt(input.value, 10) : 1;

        if (!qty || qty < 1) {
            qty = 1;
        }
        return Math.min(99, qty);
    }

    function getVariationId() {
        var input = document.querySelector('.variations_form input.variation_id') ||
                    document.querySelector('form.cart input.variation_id');
        return input ? (parseInt(input.value, 10) || 0) : 0;
    }

    function refresh(force) {
        var variationId = getVariationId();
        var qty         = getQty();
        var key         = variationId + ':' + qty;
        var seq;

        if (!force && key === lastKey) {
            return;
        }
        lastKey = key;

        if (pending && typeof pending.abort === 'function') {
            pending.abort();
        }

        seq = ++requestSeq;
        host.setAttribute('aria-busy', 'true');

        pending = $.ajax({
            url: cfg.ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'dandra_price_display',
                nonce: cfg.nonce,
                product_id: productId,
                variation_id: variationId,
                qty: qty,
                context: 'single'
            }
        });

        pending.done(function (response) {
            if (seq !== requestSeq) {
                return;
            }
            if (response && response.success && response.data && typeof response.data.html === 'string') {
                host.innerHTML = response.data.html;
            }
        }).always(function () {
            if (seq === requestSeq) {
                host.removeAttribute('aria-busy');
                pending = null;
            }
        });
    }

    function schedule(force) {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
            refresh(force);
        }, 220);
    }

    /* Eventos padrao do WooCommerce para produtos variaveis. */
    $(document.body)
        .on('found_variation show_variation woocommerce_variation_has_changed', '.variations_form', function () {
            schedule(false);
        })
        .on('hide_variation reset_variations', '.variations_form', function () {
            window.setTimeout(function () { schedule(true); }, 60);
        });

    /* Quantidade (produto simples ou variavel). */
    $(document).on('change input', 'form.cart input.qty, .variations_form input.qty', function () {
        schedule(false);
    });

    /* API publica, caso outro script precise forcar o recalculo. */
    window.dandraPriceDisplayRefresh = function () {
        refresh(true);
    };
})(jQuery);
