<?php
/**
 * Homepage wall photos.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\ThemeOptions;

$title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_GALLERY_TITLE));
$ids = (array) carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_GALLERY);
$photos = [];

foreach (array_unique(array_map('intval', $ids)) as $id) {
    $image = wp_get_attachment_image($id, 'medium_large', false, [
        'loading' => 'lazy',
        'draggable' => 'false',
        'sizes' => '(min-width: 1024px) 31vw, (min-width: 640px) 47vw, 85vw',
    ]);
    $full = wp_get_attachment_image_src($id, 'full');

    if ($image !== '' && $full) {
        $photos[] = [
            'image' => $image,
            'full' => $full,
            'preview' => wp_get_attachment_image_url($id, 'medium'),
            'alt' => trim((string) get_post_meta($id, '_wp_attachment_image_alt', true)),
        ];
    }
}

if ($photos === []) {
    return;
}

$has_multiple = count($photos) > 1;
?>
<section class="wall-gallery" data-wall-gallery<?php echo $title !== '' ? ' aria-labelledby="wall-gallery-title"' : ' aria-label="' . esc_attr__('Photos du mur', 'lemur') . '"'; ?>>
    <?php if ($title !== '' || $has_multiple) : ?>
        <div class="wall-gallery__header container">
            <?php if ($title !== '') : ?>
                <h3 id="wall-gallery-title" class="wall-gallery__title"><?php echo esc_html($title); ?></h3>
            <?php endif; ?>

            <?php if ($has_multiple) : ?>
                <div class="wall-gallery__controls" data-wall-controls hidden>
                    <button class="wall-gallery__button" type="button" aria-controls="wall-gallery-track" aria-label="<?php esc_attr_e('Photo précédente', 'lemur'); ?>" data-wall-prev>
                        <?php lemur_the_ui_icon('chevron-left', ['width' => 20, 'height' => 20]); ?>
                    </button>
                    <button class="wall-gallery__button" type="button" aria-controls="wall-gallery-track" aria-label="<?php esc_attr_e('Photo suivante', 'lemur'); ?>" data-wall-next>
                        <?php lemur_the_ui_icon('chevron-right', ['width' => 20, 'height' => 20]); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <ul class="wall-gallery__track" id="wall-gallery-track" data-wall-track role="list"<?php echo $has_multiple ? ' tabindex="0"' : ''; ?> aria-label="<?php esc_attr_e('Photos de la salle', 'lemur'); ?>">
        <?php foreach ($photos as $index => $photo) : ?>
            <?php
            /* translators: %s: description of the photo. */
            $label = $photo['alt'] !== '' ? sprintf(__('Agrandir la photo – %s', 'lemur'), $photo['alt']) :
                /* translators: %d: position in the gallery. */
                sprintf(__('Agrandir la photo %d', 'lemur'), $index + 1);
            ?>
            <li class="wall-gallery__slide">
                <a
                    class="wall-gallery__photo"
                    href="<?php echo esc_url($photo['full'][0]); ?>"
                    aria-label="<?php echo esc_attr($label); ?>"
                    aria-haspopup="dialog"
                    data-lightbox="home-wall"
                    data-width="<?php echo esc_attr((string) $photo['full'][1]); ?>"
                    data-height="<?php echo esc_attr((string) $photo['full'][2]); ?>"
                    data-preview="<?php echo esc_url((string) $photo['preview']); ?>"
                    draggable="false"
                >
                    <?php echo $photo['image']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes attachment attributes. ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
