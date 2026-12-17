<?php
/**
 * Block: Transparence
 *
 * Displays breakdown of how membership fees are used.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();

$items = array_filter(
    (array) ($data['items'] ?? []),
    static fn (array $item): bool => trim((string) ($item['label'] ?? '')) !== ''
);

if ($items === []) {
    return;
}

$title = trim((string) ($data['title'] ?? ''));
$note = trim((string) ($data['note'] ?? ''));
?>

<section class="block-transparence">
    <div class="container">
        <?php if ($title !== '') : ?>
            <h2 class="block-transparence__title"><?php echo esc_html($title); ?></h2>
        <?php endif; ?>

        <div class="transparence-chart frame">
            <div class="transparence-bars">
                <?php foreach ($items as $item) :
                    $percentage = (int) ($item['percentage'] ?? 0);
                    $color = $item['color'] ?? 'primary';
                ?>
                    <div class="transparence-bar">
                        <div class="transparence-bar__header">
                            <span class="transparence-bar__name"><?php echo esc_html($item['label']); ?></span>
                            <span class="transparence-bar__percentage"><?php echo esc_html((string) $percentage); ?>%</span>
                        </div>
                        <div class="transparence-bar__track" aria-hidden="true">
                            <div class="transparence-bar__fill transparence-bar__fill--<?php echo esc_attr($color); ?>"
                                 style="width: <?php echo esc_attr((string) $percentage); ?>%"></div>
                        </div>
                        <?php if (!empty($item['description'])) : ?>
                            <span class="transparence-bar__description"><?php echo esc_html($item['description']); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($note !== '') : ?>
            <p class="block-transparence__note"><?php echo esc_html($note); ?></p>
        <?php endif; ?>
    </div>
</section>
