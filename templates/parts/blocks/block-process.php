<?php
/**
 * Block: Process
 *
 * Displays step-by-step process with numbered steps.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();

// Re-indexed: the position of a step is its printed number.
$steps = array_values(array_filter(
    (array) ($data['steps'] ?? []),
    static fn (array $step): bool => trim((string) ($step['title'] ?? '')) !== ''
));

if ($steps === []) {
    return;
}

$title = trim((string) ($data['title'] ?? ''));
?>

<section class="block-process">
    <div class="container">
        <?php if ($title !== '') : ?>
            <h2 class="block-process__title"><?php echo esc_html($title); ?></h2>
        <?php endif; ?>

        <ol class="process-steps">
            <?php foreach ($steps as $index => $step) : ?>
                <li class="process-step">
                    <div class="process-step__number" aria-hidden="true"><?php echo esc_html((string) ($index + 1)); ?></div>
                    <div class="process-step__content">
                        <h3 class="process-step__title"><?php echo esc_html($step['title']); ?></h3>
                        <?php if (!empty($step['description'])) : ?>
                            <p class="process-step__description"><?php echo esc_html($step['description']); ?></p>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
