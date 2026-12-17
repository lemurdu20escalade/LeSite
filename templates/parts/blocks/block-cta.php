<?php
/**
 * Block: Call to Action
 *
 * Call-to-action band. Shares the `.cta-band` markup with the homepage
 * section (sections/cta-adhesion.php).
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();

$title = $data['title'] ?? '';
$description = $data['description'] ?? '';
$button_text = $data['button_text'] ?? '';
$button_link = $data['button_link'] ?? '';
$block_id = 'cta-' . lemur_get_block_index();
$classes = ['cta-band'];
$style_parts = [];

$bg_image = lemur_sanitize_css_url($data['background_image'] ?? '');
if ($bg_image) {
    $style_parts[] = "background-image: url('{$bg_image}')";
    $classes[] = 'cta-band--has-bg-image';
}

$style = implode('; ', $style_parts);
?>

<section
    id="<?php echo esc_attr($block_id); ?>"
    class="<?php echo esc_attr(implode(' ', $classes)); ?>"
    <?php echo $style ? 'style="' . esc_attr($style) . '"' : ''; ?>
>
    <div class="container cta-band__inner">
        <?php if ($title || $description) : ?>
            <div class="cta-band__content">
                <?php if ($title) : ?>
                    <h2 class="cta-band__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>

                <?php if ($description) : ?>
                    <p class="cta-band__text"><?php echo esc_html($description); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($button_text && $button_link) : ?>
            <a href="<?php echo esc_url($button_link); ?>" class="btn btn--inverse btn--lg cta-band__button">
                <?php echo esc_html($button_text); ?>
                <?php lemur_the_ui_icon('arrow-right'); ?>
            </a>
        <?php endif; ?>
    </div>
</section>
