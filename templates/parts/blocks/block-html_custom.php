<?php
/**
 * Block: HTML Custom
 *
 * Custom HTML restricted to the markup allowed in WordPress posts.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();

$content = $data['content'] ?? '';

$block_id = 'html-' . lemur_get_block_index();

if (empty($content)) {
    return;
}
?>

<div id="<?php echo esc_attr($block_id); ?>" class="block-html-custom">
    <?php echo wp_kses_post($content); ?>
</div>
