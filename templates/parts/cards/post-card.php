<?php
/**
 * Card: Post
 *
 * News card for the current post in the loop. The title carries the only
 * link; it is stretched over the whole card in CSS.
 *
 * @package Lemur
 */

declare(strict_types=1);
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('post-card'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <div class="post-card__image">
            <?php
            // Three columns on desktop, two on tablet, one on mobile (_posts-grid.css).
            the_post_thumbnail('lemur-card-large', [
                'sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw',
            ]);
            ?>
        </div>
    <?php endif; ?>

    <div class="post-card__content">
        <time class="post-card__date" datetime="<?php echo esc_attr(get_the_date('c')); ?>">
            <?php echo esc_html(get_the_date('j F Y')); ?>
        </time>

        <h2 class="post-card__title">
            <a href="<?php the_permalink(); ?>" class="post-card__link"><?php the_title(); ?></a>
        </h2>

        <?php if (has_excerpt()) : ?>
            <p class="post-card__excerpt"><?php echo esc_html(get_the_excerpt()); ?></p>
        <?php endif; ?>

        <span class="post-card__more" aria-hidden="true">
            <?php esc_html_e('Lire la suite', 'lemur'); ?>
            <?php lemur_the_ui_icon('arrow-right', ['width' => 16, 'height' => 16]); ?>
        </span>
    </div>
</article>
