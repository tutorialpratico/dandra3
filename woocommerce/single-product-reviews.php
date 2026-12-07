<?php
/**
 * Template override: Reviews do produto - somente usuários logados podem avaliar
 *
 * Visitantes veem as avaliações existentes, mas não o formulário.
 *
 * @package Dandra
 */

if (!defined('ABSPATH')) {
    exit;
}

global $product;

if (!function_exists('wc_get_product')) {
    return;
}

// Garante $product válido mesmo se o global não estiver disponível
if (empty($product) || !is_object($product) || !method_exists($product, 'get_review_count')) {
    $product = wc_get_product(get_the_ID());
}

if (!$product || !comments_open()) {
    return;
}
?>

<div id="reviews" class="woocommerce-Reviews">
    <div id="comments">
        <?php if (have_comments()) : ?>
            <ol class="commentlist">
                <?php
                $review_args = apply_filters('woocommerce_product_review_list_args', array());
                if (function_exists('woocommerce_comments')) {
                    $review_args['callback'] = 'woocommerce_comments';
                }
                wp_list_comments($review_args);
                ?>
            </ol>

            <?php
            if (get_comment_pages_count() > 1 && get_option('page_comments')) :
                echo '<nav class="woocommerce-pagination">';
                paginate_comments_links(apply_filters('woocommerce_comment_pagination_args', array(
                    'prev_text' => '&larr;',
                    'next_text' => '&rarr;',
                    'type'      => 'list',
                )));
                echo '</nav>';
            endif;
            ?>
        <?php else : ?>
            <p class="woocommerce-noreviews"><?php esc_html_e('Ainda não há avaliações.', 'dandra'); ?></p>
        <?php endif; ?>
    </div>

    <?php
    // ========================================================
    // FORMULÁRIO DE AVALIAÇÃO SOMENTE PARA USUÁRIOS LOGADOS
    // ========================================================
    if (is_user_logged_in()) :
        if (get_option('review_rating_verification_required') === 'no' || wc_customer_bought_product('', get_current_user_id(), $product->get_id())) :
    ?>
        <div id="review_form_wrapper">
            <div id="review_form">
                <?php
                $commenter    = wp_get_current_commenter();
                $comment_form = array(
                    'title_reply'         => have_comments() ? __('Adicionar avaliação', 'dandra') : sprintf(__('Seja o primeiro a avaliar &ldquo;%s&rdquo;', 'dandra'), get_the_title()),
                    'title_reply_to'      => __('Responder para %s', 'dandra'),
                    'title_reply_before'  => '<span id="reply-title" class="comment-reply-title">',
                    'title_reply_after'   => '</span>',
                    'comment_notes_after' => '',
                    'label_submit'        => __('Enviar avaliação', 'dandra'),
                    'logged_in_as'        => '',
                    'comment_field'       => '',
                );

                $comment_form['fields'] = array();

                if (wc_review_ratings_enabled()) {
                    $comment_form['comment_field'] = '<div class="comment-form-rating"><label for="rating">' . esc_html__('Sua avaliação', 'dandra') . (wc_review_ratings_required() ? '&nbsp;<span class="required">*</span>' : '') . '</label><select name="rating" id="rating" required>
                        <option value="">' . esc_html__('Avaliar&hellip;', 'dandra') . '</option>
                        <option value="5">' . esc_html__('Perfeito', 'dandra') . '</option>
                        <option value="4">' . esc_html__('Bom', 'dandra') . '</option>
                        <option value="3">' . esc_html__('Médio', 'dandra') . '</option>
                        <option value="2">' . esc_html__('Não é tão ruim', 'dandra') . '</option>
                        <option value="1">' . esc_html__('Muito ruim', 'dandra') . '</option>
                    </select></div>';
                }

                $comment_form['comment_field'] .= '<p class="comment-form-comment"><label for="comment">' . esc_html__('Sua avaliação sobre o produto', 'dandra') . '&nbsp;<span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="8" required></textarea></p>';

                comment_form(apply_filters('woocommerce_product_review_comment_form_args', $comment_form));
                ?>
            </div>
        </div>
    <?php
        else :
    ?>
        <p class="woocommerce-verification-required"><?php esc_html_e('Somente clientes logados que compraram este produto podem deixar uma avaliação.', 'dandra'); ?></p>
    <?php
        endif;
    else :
        // VISITANTE: não vê o formulário, só o aviso para logar
        $account_page_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : '';
    ?>
        <div class="dandra-review-login-notice">
            <p>
                <?php esc_html_e('Faça login para avaliar este produto.', 'dandra'); ?>
                <?php if ($account_page_url) : ?>
                    <a href="<?php echo esc_url($account_page_url); ?>" class="button"><?php esc_html_e('Entrar / Cadastrar', 'dandra'); ?></a>
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>
    <div class="clear"></div>
</div>
