<?php
/**
 * Block: Hero
 *
 * Page header with an optional editorial photo or media banner.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Core\TemplateLoader;
use Lemur\Fields\Pages\MembershipPage;

$data = lemur_get_block_data();

$title = (string) ($data['title'] ?? '');
$subtitle = (string) ($data['subtitle'] ?? '');
$bg_image = (string) ($data['background_image'] ?? '');
$bg_video = (string) ($data['background_video'] ?? '');
$cta_text = (string) ($data['cta_text'] ?? '');
$cta_link = (string) ($data['cta_link'] ?? '');
$height = (string) ($data['height'] ?? '');
$photo_id = (int) ($data['intro_image'] ?? 0);
$photo = $photo_id > 0 ? wp_get_attachment_image($photo_id, 'large', false, [
    'class' => 'block-hero__photo',
    'loading' => 'eager',
    'fetchpriority' => 'high',
    'sizes' => '(min-width: 1280px) 680px, (min-width: 768px) 55vw, 100vw',
]) : '';

$block_index = lemur_get_block_index();
$block_id = 'hero-' . $block_index;

// Adhésion has its own h1. On standard pages the first hero provides it.
$is_page_title = $block_index === 0
    && !is_page_template(TemplateLoader::storedForms(MembershipPage::TEMPLATE));
$heading_tag = $is_page_title ? 'h1' : 'h2';

if ($title === '' && $is_page_title) {
    $title = get_the_title();
}

// These page openings use the same title band as the news page.
if ($is_page_title && is_page_template(array_merge(
    TemplateLoader::storedForms('page-grimper.php'),
    TemplateLoader::storedForms('page-lasso.php')
))) {
    $bg_image = '';
    $bg_video = '';
}

$has_media = $photo === '' && ($bg_image !== '' || $bg_video !== '');
$banner_sizes = ['small', 'medium', 'large', 'full'];

$classes = ['page-header', 'block-hero'];

if ($photo !== '') {
    $classes[] = 'block-hero--with-photo';
}

if ($has_media && in_array($height, $banner_sizes, true)) {
    $classes[] = "block-hero--{$height}";
}
?>

<header id="<?php echo esc_attr($block_id); ?>" class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="container">
        <div class="block-hero__copy">
            <?php if ($title !== '') : ?>
                <<?php echo $heading_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h1 or h2, set above ?> class="page-header__title">
                    <?php echo esc_html($title); ?>
                </<?php echo $heading_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
            <?php endif; ?>

            <?php if ($subtitle !== '') : ?>
                <p class="page-header__lead"><?php echo esc_html($subtitle); ?></p>
            <?php endif; ?>

            <?php if ($cta_text !== '' && $cta_link !== '') : ?>
                <a href="<?php echo esc_url($cta_link); ?>" class="btn <?php echo $photo !== '' ? 'btn--inverse' : 'btn--primary'; ?> btn--lg block-hero__cta">
                    <?php echo esc_html($cta_text); ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($photo !== '') : ?>
            <figure class="block-hero__figure">
                <?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes attachment attributes. ?>
                <?php $caption = wp_get_attachment_caption($photo_id); ?>
                <?php if ($caption) : ?>
                    <figcaption class="block-hero__caption"><?php echo esc_html($caption); ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php elseif ($bg_video !== '') : ?>
            <?php
            // play() is rejected when the browser refuses autoplay: the poster stays
            // up and the button, driven by the play/pause events, offers to start it.
            ?>
            <div
                class="block-hero__banner"
                x-data="{ playing: false }"
                x-init="window.matchMedia('(prefers-reduced-motion: reduce)').matches || $refs.video.play().catch(() => {})"
            >
                <video
                    x-ref="video"
                    class="block-hero__media"
                    muted loop playsinline
                    preload="metadata"
                    <?php if ($bg_image !== '') : ?>
                        poster="<?php echo esc_url($bg_image); ?>"
                    <?php endif; ?>
                    aria-hidden="true"
                    @play="playing = true"
                    @pause="playing = false"
                >
                    <source src="<?php echo esc_url($bg_video); ?>" type="video/mp4">
                </video>

                <button
                    type="button"
                    class="btn btn--inverse btn--sm block-hero__video-toggle"
                    x-cloak
                    data-label-play="<?php esc_attr_e('Lire la vidéo', 'lemur'); ?>"
                    data-label-pause="<?php esc_attr_e('Mettre la vidéo en pause', 'lemur'); ?>"
                    x-text="playing ? $el.dataset.labelPause : $el.dataset.labelPlay"
                    @click="playing ? $refs.video.pause() : $refs.video.play()"
                ><?php esc_html_e('Lire la vidéo', 'lemur'); ?></button>
            </div>
        <?php elseif ($bg_image !== '') : ?>
            <div class="block-hero__banner">
                <img
                    class="block-hero__media"
                    src="<?php echo esc_url($bg_image); ?>"
                    alt=""
                    decoding="async"
                    fetchpriority="high"
                >
            </div>
        <?php endif; ?>
    </div>
</header>
