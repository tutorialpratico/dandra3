/**
 * Extras - Dandra
 * Cookies, balão +18 e cálculo de frete na página do produto
 */

(function() {
    'use strict';

    /**
     * Banner de cookies
     */
    var cookieBanner = document.getElementById('dandra-cookie');

    if (cookieBanner) {
        var accepted = false;
        try {
            accepted = document.cookie.indexOf('dandra_cookie_accepted=1') !== -1;
        } catch (e) {}

        if (!accepted) {
            cookieBanner.hidden = false;
        }

        var acceptBtn = document.getElementById('dandra-cookie-accept');
        if (acceptBtn) {
            acceptBtn.addEventListener('click', function() {
                var date = new Date();
                date.setTime(date.getTime() + (365 * 24 * 60 * 60 * 1000));
                document.cookie = 'dandra_cookie_accepted=1;expires=' + date.toUTCString() + ';path=/;SameSite=Lax';
                cookieBanner.hidden = true;
            });
        }
    }

    /**
     * Balão +18
     */
    var adultBadge = document.getElementById('dandra-adult-badge');

    if (adultBadge) {
        var closed = false;
        try {
            closed = sessionStorage.getItem('dandra_adult_closed') === '1';
        } catch (e) {}

        if (closed) {
            adultBadge.style.display = 'none';
        }

        var adultClose = document.getElementById('dandra-adult-close');
        if (adultClose) {
            adultClose.addEventListener('click', function() {
                adultBadge.style.display = 'none';
                try {
                    sessionStorage.setItem('dandra_adult_closed', '1');
                } catch (e) {}
            });
        }
    }

    /**
     * Cálculo de frete na página do produto
     */
    var shippingForm = document.getElementById('dandra-shipping-form');

    if (shippingForm && window.dandra) {
		var shippingCepInput = document.getElementById('dandra-shipping-cep');

if (shippingCepInput) {
    shippingCepInput.addEventListener('input', function() {
        var digits = shippingCepInput.value.replace(/\D/g, '').slice(0, 8);

        shippingCepInput.value = digits.length > 5
            ? digits.slice(0, 5) + '-' + digits.slice(5)
            : digits;
    });
}
        shippingForm.addEventListener('submit', function(e) {
            e.preventDefault();

var productId = shippingForm.getAttribute('data-product-id') || '';
var productType = shippingForm.getAttribute('data-product-type') || 'simple';
var cepInput = document.getElementById('dandra-shipping-cep');
var result = document.getElementById('dandra-shipping-result');
var cep = cepInput ? cepInput.value.replace(/\D/g, '') : '';
var qtyInput = document.querySelector('form.cart input.qty');
var qty = qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1;

if (productType === 'variable') {
    var variationInput = document.querySelector('.variations_form input.variation_id');
    var variationId = variationInput ? parseInt(variationInput.value, 10) || 0 : 0;

    if (!variationId) {
        result.innerHTML = '<span class="dandra-shipping-error">Selecione as opções do produto antes de calcular o frete.</span>';
        return;
    }

    productId = String(variationId);
}

            if (cep.length !== 8) {
                result.innerHTML = '<span class="dandra-shipping-error">Digite um CEP válido com 8 dígitos.</span>';
                return;
            }

            result.innerHTML = 'Calculando...';

            var data = new FormData();
            data.append('action', 'dandra_product_shipping');
            data.append('nonce', window.dandra.nonce);
            data.append('product_id', productId);
            data.append('qty', qty);
            data.append('cep', cep);

fetch(window.dandra.ajaxUrl, {
    method: 'POST',
    credentials: 'same-origin',
    body: data
})
.then(function(response) {
    return response.text().then(function(text) {
        console.log('Resposta do cálculo de frete:', text);

        try {
            return JSON.parse(text);
        } catch (error) {
            throw new Error(
                'Resposta inválida do servidor: ' + text.substring(0, 300)
            );
        }
    });
})
.then(function(json) {
    if (!json.success) {
        var message = typeof json.data === 'string'
            ? json.data
            : 'Não foi possível calcular o frete.';

        result.innerHTML = '<span class="dandra-shipping-error"></span>';
        result.querySelector('.dandra-shipping-error').textContent = message;
        return;
    }

    result.innerHTML = json.data;
})
.catch(function(error) {
    console.error('Erro no cálculo de frete:', error);

    result.innerHTML = '<span class="dandra-shipping-error"></span>';
    result.querySelector('.dandra-shipping-error').textContent = error.message;
});
        });
    }
})();

/**
 * Aviso "Adicionado ao carrinho": aparece e some sozinho
 */
(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var notices = document.querySelectorAll('.dandra-product-summary .woocommerce-message');
        notices.forEach(function (el) {
            el.classList.add('dandra-added-toast');
            setTimeout(function () {
                el.classList.add('dandra-added-toast-out');
                setTimeout(function () { el.remove(); }, 400);
            }, 2500);
        });
    });
})();
