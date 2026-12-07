/**
 * Main JavaScript - Dandra
 */

(function() {
    'use strict';

    // DOM ready
    document.addEventListener('DOMContentLoaded', function() {

        // Mobile menu toggle
        const menuToggle = document.querySelector('.menu-toggle');
        const mobileNav = document.querySelector('.mobile-nav-overlay');

        if (menuToggle) {
            menuToggle.addEventListener('click', function() {
                mobileNav?.classList.toggle('active');
                document.body.classList.toggle('menu-open');
            });
        }

        // Smooth scroll para links internos
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                if (href === '#') return;

                const target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

    });

})();


/* ==========================================================
   Busca Mobile - MODELO 6
   Ícone de lupa abre a barra de pesquisa abaixo do header.
   ========================================================== */
(function () {
    'use strict';

    var toggle = document.querySelector('.mobile-search-toggle');
    var panel  = document.getElementById('mobile-search-panel');

    if (!toggle || !panel) {
        return;
    }

    function closePanel() {
        panel.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        var isOpen = panel.classList.toggle('open');
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

        if (isOpen) {
            var input = panel.querySelector('input[type="search"]');
            if (input) {
                setTimeout(function () { input.focus(); }, 250);
            }
        }
    });

    // Fecha ao clicar fora
    document.addEventListener('click', function (e) {
        if (!panel.contains(e.target) && !toggle.contains(e.target)) {
            closePanel();
        }
    });

    // Fecha com Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closePanel();
        }
    });
})();
jQuery(function ($) {
    $('.variations_form').each(function () {
        var $form = $(this);
        var variations = $form.data('product_variations');
        if (!variations || !variations.length) return;

        $form.find('select').each(function () {
            var $select = $(this);
            var attrName = $select.attr('name');
            if (!attrName) return;

            var $swatches = $('<div class="dandra-swatches"></div>');
            var seen = {};

            variations.forEach(function (v) {
                var value = v.attributes && v.attributes[attrName];
                if (!value || seen[value]) return;
                seen[value] = true;

                var img = (v.image && v.image.gallery_thumbnail_src)
                    ? v.image.gallery_thumbnail_src
                    : (v.image && v.image.src);

                var $btn = $('<button type="button" class="dandra-swatch" data-value="' + value + '">' +
                    (img ? '<img src="' + img + '" alt="' + value + '">' : '') +
                    '<span>' + value + '</span>' +
                    '</button>');

                $swatches.append($btn);
            });

            if ($swatches.children().length) {
                $select.closest('td').prepend($swatches);
                $select.hide();

                $swatches.on('click', '.dandra-swatch', function () {
                    var value = $(this).data('value');
                    $select.val(value).trigger('change');
                    $swatches.find('.dandra-swatch').removeClass('active');
                    $(this).addClass('active');
                });
            }
        });
    });
});