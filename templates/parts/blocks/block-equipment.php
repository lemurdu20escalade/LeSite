<?php
/**
 * Block: Equipment / Matériel
 *
 * Displays provided and required equipment in two columns.
 *
 * @package Lemur
 */

declare(strict_types=1);

$data = lemur_get_block_data();
$index = lemur_get_block_index();

$title = $data['title'] ?? __('Matériel', 'lemur');
$intro = trim((string) ($data['intro'] ?? ''));
$provided = $data['provided'] ?? [];
$required = $data['required'] ?? [];
$columns = [
    'provided' => [$provided, 'package-check', __('Fourni par le club', 'lemur')],
    'required' => [$required, 'backpack', ($data['required_title'] ?? '') ?: __('À apporter', 'lemur')],
];

if (empty($provided) && empty($required)) {
    return;
}
?>

<section
    class="block-equipment"
    <?php if ($title) : ?>aria-labelledby="equipment-title-<?php echo esc_attr($index); ?>"<?php endif; ?>
>
    <div class="container">
        <?php if ($title) : ?>
            <h2 id="equipment-title-<?php echo esc_attr($index); ?>" class="block-equipment__title">
                <?php echo esc_html($title); ?>
            </h2>
        <?php endif; ?>

        <?php if ($intro !== '') : ?>
            <p class="block-equipment__intro"><?php echo esc_html($intro); ?></p>
        <?php endif; ?>

        <div class="equipment-columns">
            <?php foreach ($columns as $kind => [$items, $icon, $label]) : ?>
                <?php
                if (!$items) {
                    continue;
                }
                ?>
                <div class="equipment-column equipment-column--<?php echo esc_attr($kind); ?>">
                    <h3 class="equipment-column__title">
                        <?php lemur_the_ui_icon($icon, ['width' => 24, 'height' => 24, 'class' => 'equipment-column__icon']); ?>
                        <?php echo esc_html($label); ?>
                    </h3>
                    <ul class="equipment-list">
                        <?php foreach ($items as $item) : ?>
                            <li class="equipment-list__item">
                                <span><?php echo esc_html($item['item'] ?? ''); ?></span>
                                <?php if (!empty($item['note'])) : ?>
                                    <small><?php echo esc_html($item['note']); ?></small>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
