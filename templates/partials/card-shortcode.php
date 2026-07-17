<?php
$price   = get_field('price');
$post_id = get_the_ID();
?>
<div class="fg-card">
    <a href="<?php the_permalink(); ?>" class="fg-card__link">
        <?php the_post_thumbnail('medium', ['class' => 'fg-card__img']); ?>
        <div class="fg-card__bar">
            <span class="fg-card__title"><?php the_title(); ?></span>
            <span class="fg-card__price"><?php echo esc_html(fg_price($price)); ?></span>
        </div>
    </a>
    <button class="compare-btn fg-card__compare" data-post-id="<?php echo esc_attr($post_id); ?>">
        <span class="compare-icon">⚖</span>
        <span class="compare-text"><?php echo esc_html(fg_opt('compare_btn_text', 'Compare')); ?></span>
        <span class="compared-text" style="display:none;"><?php echo esc_html(fg_opt('compare_btn_added', 'Compared')); ?></span>
    </button>
</div>
