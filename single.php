<?php
/**
 * Single Post Template
 *
 * Displays single blog posts with gallery support.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\PostFields;

get_header();

while (have_posts()) :
    the_post();

    $post_meta = PostFields::getPostMeta(get_the_ID());
    $gallery = $post_meta['gallery'];
    $location = $post_meta['location'];
    $participants = $post_meta['participants'];
    $previous_post = get_previous_post();
    $next_post = get_next_post();
    $actu_url = lemur_get_page_permalink('actus') ?? lemur_get_page_permalink('actu');
    $has_cover = has_post_thumbnail();
?>

<main id="main-content" class="site-main">
    <article id="post-<?php the_ID(); ?>" <?php post_class('single-post'); ?>>
        <header class="page-header<?php echo $has_cover ? ' page-header--cover' : ''; ?>">
            <?php if ($has_cover) : ?>
                <div class="single-post__cover">
                    <?php the_post_thumbnail('lemur-hero', ['class' => 'cover-parallax', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw']); ?>
                </div>
            <?php endif; ?>

            <div class="container">
                <p class="eyebrow">
                    <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('j F Y')); ?></time>
                </p>
                <h1 class="page-header__title"><?php the_title(); ?></h1>

                <?php if ($location || $participants) : ?>
                    <ul class="single-post__meta">
                        <?php if ($location) : ?>
                            <li class="single-post__meta-item">
                                <?php lemur_the_ui_icon('location', ['width' => 16, 'height' => 16]); ?>
                                <span class="sr-only"><?php esc_html_e('Lieu :', 'lemur'); ?></span>
                                <?php echo esc_html($location); ?>
                            </li>
                        <?php endif; ?>

                        <?php if ($participants) : ?>
                            <li class="single-post__meta-item">
                                <?php lemur_the_ui_icon('users', ['width' => 16, 'height' => 16]); ?>
                                <span class="sr-only"><?php esc_html_e('Participants :', 'lemur'); ?></span>
                                <?php echo esc_html($participants); ?>
                            </li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </header>

        <div class="container">
            <div class="single-post__content">
                <?php the_content(); ?>
            </div>

            <?php if (!empty($gallery)) : ?>
                <section class="single-post__gallery" aria-label="<?php esc_attr_e('Galerie de photos', 'lemur'); ?>">
                    <div class="gallery-grid gallery-grid--3">
                        <?php
                        $gallery_count = count($gallery);
                        foreach (array_values($gallery) as $gallery_position => $image_id) :
                            $image_full = wp_get_attachment_image_src($image_id, 'lemur-gallery-full');
                            if ($image_full === false) {
                                continue;
                            }
                            [$image_url, $image_width, $image_height] = $image_full;
                            $image_thumb = wp_get_attachment_image_url($image_id, 'lemur-gallery-thumb');
                            $image_alt = (string) get_post_meta($image_id, '_wp_attachment_image_alt', true);
                            $image_caption = wp_get_attachment_caption($image_id);
                            /* translators: 1: position of the photo, 2: number of photos */
                            $image_label = sprintf(__('Agrandir la photo %1$d sur %2$d', 'lemur'), $gallery_position + 1, $gallery_count);
                            if ($image_alt !== '') {
                                $image_label .= ' : ' . $image_alt;
                            }
                        ?>
                            <?php // The viewer reads its photos from these attributes: larger files for dense screens, and a small uncropped version shown while the photo loads. ?>
                            <a href="<?php echo esc_url($image_url); ?>"
                               class="gallery-grid__item"
                               aria-label="<?php echo esc_attr($image_label); ?>"
                               aria-haspopup="dialog"
                               data-lightbox="post-gallery"
                               data-width="<?php echo esc_attr((string) $image_width); ?>"
                               data-height="<?php echo esc_attr((string) $image_height); ?>"
                               data-srcset="<?php echo esc_attr((string) wp_get_attachment_image_srcset($image_id, 'lemur-gallery-full')); ?>"
                               data-preview="<?php echo esc_url((string) wp_get_attachment_image_url($image_id, 'medium')); ?>"
                               data-title="<?php echo esc_attr($image_caption ?: ''); ?>">
                                <img src="<?php echo esc_url($image_thumb); ?>"
                                     alt="<?php echo esc_attr($image_alt); ?>"
                                     width="300"
                                     height="300"
                                     loading="lazy">
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <footer class="single-post__footer">
                <?php if ($previous_post || $next_post) : ?>
                    <nav class="post-nav" aria-label="<?php esc_attr_e('Article précédent et suivant', 'lemur'); ?>">
                        <?php if ($previous_post) : ?>
                            <a href="<?php echo esc_url(get_permalink($previous_post)); ?>" class="post-nav__link post-nav__link--previous" rel="prev">
                                <span class="post-nav__label">
                                    <?php lemur_the_ui_icon('chevron-left', ['width' => 16, 'height' => 16]); ?>
                                    <?php esc_html_e('Article précédent', 'lemur'); ?>
                                </span>
                                <span class="post-nav__title"><?php echo esc_html(get_the_title($previous_post)); ?></span>
                            </a>
                        <?php endif; ?>

                        <?php if ($next_post) : ?>
                            <a href="<?php echo esc_url(get_permalink($next_post)); ?>" class="post-nav__link post-nav__link--next" rel="next">
                                <span class="post-nav__label">
                                    <?php esc_html_e('Article suivant', 'lemur'); ?>
                                    <?php lemur_the_ui_icon('chevron-right', ['width' => 16, 'height' => 16]); ?>
                                </span>
                                <span class="post-nav__title"><?php echo esc_html(get_the_title($next_post)); ?></span>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>

                <?php if ($actu_url !== null) : ?>
                    <a href="<?php echo esc_url($actu_url); ?>" class="single-post__back">
                        <?php lemur_the_ui_icon('chevron-left', ['width' => 16, 'height' => 16]); ?>
                        <?php esc_html_e('Retour aux actualités', 'lemur'); ?>
                    </a>
                <?php endif; ?>
            </footer>
        </div>
    </article>
</main>

<?php
endwhile;

get_footer();
