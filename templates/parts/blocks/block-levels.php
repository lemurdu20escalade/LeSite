<?php
/**
 * Block: Levels / Niveaux de pratique
 *
 * Displays practice levels as cards.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();
$index = lemur_get_block_index();

$title = $data['title'] ?? __('Niveaux de pratique', 'lemur');
$intro = $data['intro'] ?? '';
$levels = $data['levels'] ?? [];
$level_icons = ['footprints', 'shield-check', 'trending-up'];

if (empty($levels)) {
    return;
}
?>

<section
    class="block-levels"
    <?php if ($title) : ?>aria-labelledby="levels-title-<?php echo esc_attr($index); ?>"<?php endif; ?>
>
    <div class="container">
        <header class="block-levels__header">
            <?php if ($title) : ?>
                <h2 id="levels-title-<?php echo esc_attr($index); ?>" class="block-levels__title">
                    <?php echo esc_html($title); ?>
                </h2>
            <?php endif; ?>

            <?php if ($intro) : ?>
                <p class="block-levels__intro">
                    <?php echo esc_html($intro); ?>
                </p>
            <?php endif; ?>
        </header>

        <ol class="levels-grid" role="list">
            <?php foreach (array_values($levels) as $position => $level) : ?>
                <li class="level-card">
                    <div class="level-card__header">
                        <span class="level-card__icon">
                            <?php lemur_the_ui_icon($level_icons[$position] ?? 'route', ['width' => 28, 'height' => 28]); ?>
                        </span>

                        <?php if (!empty($level['title'])) : ?>
                            <h3 class="level-card__title">
                                <?php echo esc_html($level['title']); ?>
                            </h3>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($level['description'])) : ?>
                        <p class="level-card__description">
                            <?php echo esc_html(str_replace([' ?', ' !'], ["\u{202F}?", "\u{202F}!"], $level['description'])); ?>
                        </p>
                    <?php endif; ?>

                    <?php if (!empty($level['requirements'])) : ?>
                        <div class="level-card__requirements">
                            <strong><?php esc_html_e('Prérequis :', 'lemur'); ?></strong>
                            <?php echo esc_html($level['requirements']); ?>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
