/**
 * AJAX Add to Cart - Dandra
 */

(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {

        document.querySelectorAll('.quick-add').forEach(button => {
            button.addEventListener('click', async function() {
                const productId = this.dataset.product_id;

                if (!productId || typeof dandra === 'undefined') return;

                this.disabled = true;
                this.textContent = dandra.ajaxText || 'Adicionando...';

                try {
                    const response = await fetch(dandra.ajaxUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            action: 'dandra_add_to_cart',
                            product_id: productId,
                            nonce: dandra.nonce
                        })
                    });

                    const data = await response.json();

                    if (data.success) {
                        // Atualizar badge do carrinho
                        document.querySelectorAll('.badge').forEach(badge => {
                            badge.textContent = data.data.cart_count;
                        });

                        // Dispara evento para o WooCommerce atualizar fragments
                        document.body.dispatchEvent(new CustomEvent('wc_fragment_refresh'));

                        this.textContent = dandra.addedText || 'Adicionado!';
                        this.classList.add('added');

                        setTimeout(() => {
                            this.disabled = false;
                            this.classList.remove('added');
                            this.textContent = dandra.cartText || 'Adicionar ao carrinho';
                        }, 2000);
                    } else {
                        throw new Error(data.data || 'Erro');
                    }
                } catch (error) {
                    console.error('Erro ao adicionar ao carrinho:', error);
                    this.disabled = false;
                    this.textContent = dandra.errorText || 'Erro';

                    setTimeout(() => {
                        this.textContent = dandra.cartText || 'Adicionar ao carrinho';
                    }, 2000);
                }
            });
        });

    });
})();
