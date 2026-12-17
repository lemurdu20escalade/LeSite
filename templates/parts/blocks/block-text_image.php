<?php
/**
 * Block: Text + Image
 *
 * Two-column layout with rich text and image; a single reading column
 * when no image is set.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Core\TemplateLoader;

$data = lemur_get_block_data();

$title = $data['title'] ?? '';
$content = $data['content'] ?? '';
$image_id = (int) ($data['image'] ?? 0);
$layout = $data['layout'] ?? 'image_right';
$is_progression = ($data['presentation'] ?? '') === 'progression';
$grouped = !empty($args['grouped']);

$anchor = sanitize_title((string) ($data['anchor'] ?? ''));
$shows_upcoming_slots = $anchor === 'horaires' && is_page_template(TemplateLoader::storedForms('page-grimper.php'));
$block_id = $anchor !== '' ? $anchor : 'text-image-' . lemur_get_block_index();
$classes = [$grouped ? 'grimper-resource' : 'block-text-image'];

if ($is_progression) {
    $classes[] = 'block-text-image--progression';
}

if ($image_id > 0) {
    $classes[] = 'block-text-image--has-image';
    $classes[] = "block-text-image--{$layout}";
}

$bg_color = lemur_sanitize_css_color($data['background_color'] ?? '');
$style = $bg_color ? "background-color: {$bg_color};" : '';
?>

<section
    id="<?php echo esc_attr($block_id); ?>"
    class="<?php echo esc_attr(implode(' ', $classes)); ?>"
    <?php echo $style ? 'style="' . esc_attr($style) . '"' : ''; ?>
>
    <div<?php if (!$grouped) : ?> class="block-text-image__container container"<?php endif; ?>>
        <div class="block-text-image__content">
            <?php if ($title) : ?>
                <?php if ($is_progression) : ?>
                    <div class="block-text-image__heading">
                        <?php lemur_the_ui_icon('route', ['width' => 36, 'height' => 36]); ?>
                        <h2 class="block-text-image__title"><?php echo esc_html($title); ?></h2>
                    </div>
                <?php elseif ($grouped) : ?>
                    <h3 class="grimper-resource__title"><?php echo esc_html($title); ?></h3>
                <?php else : ?>
                    <h2 class="block-text-image__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($shows_upcoming_slots) : ?>
                <?php get_template_part('templates/parts/components/upcoming-slots'); ?>
            <?php endif; ?>

            <?php if ($content) : ?>
                <div class="block-text-image__text prose">
                    <?php echo wp_kses_post(wpautop($content)); ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($image_id > 0) : ?>
            <figure class="block-text-image__image">
                <?php
                echo wp_get_attachment_image($image_id, 'large', false, [
                    'class' => 'block-text-image__img',
                    'loading' => 'lazy',
                ]);
                ?>
                <?php if (!empty($data['image_caption'])) : ?>
                    <figcaption class="block-text-image__caption"><?php echo esc_html($data['image_caption']); ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endif; ?>
    </div>
</section>
