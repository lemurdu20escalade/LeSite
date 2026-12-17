<?php
/**
 * Block: What's Included
 *
 * Displays list of membership benefits with icons.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();

$items = array_filter(
    (array) ($data['items'] ?? []),
    static fn (array $item): bool => trim((string) ($item['title'] ?? '')) !== ''
);

if ($items === []) {
    return;
}

$title = trim((string) ($data['title'] ?? ''));
$columns = (int) ($data['columns'] ?? 3);

$columns = in_array($columns, [2, 3, 4], true) ? $columns : 3;
?>

<section class="block-whats-included">
    <div class="container">
        <?php if ($title !== '') : ?>
            <h2 class="block-whats-included__title"><?php echo esc_html($title); ?></h2>
        <?php endif; ?>

        <div class="included-grid included-grid--<?php echo esc_attr($columns); ?>-cols">
            <?php foreach ($items as $item) : ?>
                <div class="included-item">
                    <?php if (!empty($item['icon'])) : ?>
                        <span class="included-item__icon" aria-hidden="true">
                            <?php
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built by the theme
                            echo lemur_content_icon((string) $item['icon'], ['width' => 24, 'height' => 24]);
                            ?>
                        </span>
                    <?php endif; ?>

                    <div class="included-item__content">
                        <h3 class="included-item__title"><?php echo esc_html($item['title']); ?></h3>
                        <?php if (!empty($item['description'])) : ?>
                            <p class="included-item__description"><?php echo esc_html($item['description']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
