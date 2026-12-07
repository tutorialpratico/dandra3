/**
 * Admin Settings - Dandra
 * Media uploader + busca de produtos
 */

jQuery(document).ready(function($) {
    'use strict';

    /**
     * Campos de imagem (upload)
     */
    $('.dandra-image-field').each(function() {
        var $field   = $(this);
        var $input   = $field.find('.dandra-image-id');
        var $preview = $field.find('.dandra-image-preview');
        var $thumb   = $field.find('.dandra-image-thumb');
        var $remove  = $field.find('.dandra-image-remove');
        var frame;

        $field.find('.dandra-image-upload').on('click', function(e) {
            e.preventDefault();

            if (frame) {
                frame.open();
                return;
            }

            frame = wp.media({
                title: 'Selecionar imagem',
                button: { text: 'Usar esta imagem' },
                library: { type: 'image' },
                multiple: false
            });

            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                $input.val(attachment.id);
                $thumb.attr('src', attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url);
                $preview.removeClass('hidden');
                $remove.removeClass('hidden');
            });

            frame.open();
        });

        $remove.on('click', function(e) {
            e.preventDefault();
            $input.val('');
            $thumb.attr('src', '');
            $preview.addClass('hidden');
            $remove.addClass('hidden');
        });
    });

    /**
     * Busca de produtos no picker
     */
    $(document).on('input', '.dandra-product-search', function() {
        var term = $(this).val().toLowerCase().trim();
        $('.dandra-product-item').each(function() {
            var title = $(this).data('title') || '';
            $(this).toggle(title.indexOf(term) !== -1);
        });
    });

    /**
     * Limite de seleção (máx. 15) + contador nos pickers de subcategorias
     */
    $('.dandra-cats-picker').each(function() {
        var $picker  = $(this);
        var max      = parseInt($picker.data('max'), 10) || 15;
        var $boxes   = $picker.find('input[type="checkbox"]');
        var $counter = $picker.find('.dandra-cats-counter');

        function updateCounter() {
            var n = $boxes.filter(':checked').length;
            $counter.text(n + ' / ' + max + ' selecionadas');
            $counter.toggleClass('dandra-cats-limit', n >= max);
        }

        $boxes.on('change', function() {
            if ($boxes.filter(':checked').length > max) {
                $(this).prop('checked', false);
                alert('Máximo de ' + max + ' subcategorias por link.');
            }
            updateCounter();
        });

        updateCounter();
    });
});