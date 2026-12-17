<?php
/**
 * Block: Features
 *
 * Grid of feature cards with icons.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();

$title = $data['title'] ?? '';
$subtitle = $data['subtitle'] ?? '';
$columns = $data['columns'] ?? '3';
$items = $data['items'] ?? [];
$is_guide = $columns === 'guide';
$photo_id = (int) ($data['image'] ?? 0);
$photo = !$is_guide && $photo_id > 0 ? wp_get_attachment_image($photo_id, 'large', false, [
    'class' => 'block-features__photo',
]) : '';
$has_photo = $photo !== '';

$block_id = 'features-' . lemur_get_block_index();

if (empty($items)) {
    return;
}
?>

<section id="<?php echo esc_attr($block_id); ?>" class="block-features<?php echo $is_guide ? ' block-features--guide' : ''; ?>">
    <div class="block-features__container container<?php echo $has_photo ? ' block-features__container--with-photo' : ''; ?>">
        <?php if ($title || $subtitle) : ?>
            <header class="block-features__header">
                <?php if ($title) : ?>
                    <h2 class="block-features__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>

                <?php if ($subtitle) : ?>
                    <p class="block-features__subtitle"><?php echo esc_html($subtitle); ?></p>
                <?php endif; ?>
            </header>
        <?php endif; ?>

        <?php if ($has_photo) : ?>
            <figure class="block-features__figure">
                <?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes attachment attributes. ?>
                <?php $caption = wp_get_attachment_caption($photo_id); ?>
                <?php if ($caption) : ?>
                    <figcaption class="block-features__caption"><?php echo esc_html($caption); ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endif; ?>

        <?php if ($is_guide) : ?>
            <?php get_template_part('templates/parts/components/features-guide', null, ['items' => $items]); ?>
        <?php else : ?>
            <div class="block-features__grid block-features__grid--<?php echo esc_attr($columns); ?>">
                <?php foreach ($items as $item) : ?>
                    <?php
                    $icon = $item['icon'] ?? '';
                    $item_title = $item['title'] ?? '';
                    $description = $item['description'] ?? '';
                    $link_url = esc_url($item['link_url'] ?? '', ['https', 'http']);
                    $link_label = trim($item['link_label'] ?? '');

                    if (empty($item_title)) {
                        continue;
                    }
                    ?>
                    <div class="block-features__item<?php echo $has_photo ? '' : ' frame'; ?>">
                        <?php if ($icon && !$has_photo) : ?>
                            <?php
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built by the theme
                            echo lemur_content_icon($icon, ['width' => 40, 'height' => 40, 'class' => 'block-features__icon']);
                            ?>
                        <?php endif; ?>

                        <h3 class="block-features__item-title"><?php echo esc_html($item_title); ?></h3>

                        <?php if ($description) : ?>
                            <p class="block-features__description"><?php echo esc_html($description); ?></p>
                        <?php endif; ?>
                        <?php if ($link_url !== '' && $link_label !== '') : ?>
                            <a class="block-features__link" href="<?php echo $link_url; // Already escaped. ?>">
                                <?php echo esc_html($link_label); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
