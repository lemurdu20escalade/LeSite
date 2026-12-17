<?php
/**
 * Block: Adhesion Formules
 *
 * Displays membership formulas with tiered pricing. The texts come from the
 * block, the amounts from the club options: a formula without amounts is skipped.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Membership;
use Lemur\Fields\Blocks\PricingBlocks;

$data = lemur_get_block_data();

$formulas = [];
foreach ((array) ($data['formulas'] ?? []) as $row) {
    $tiers_field = (string) ($row['tiers'] ?? '');
    $formula = [
        'name'        => trim((string) ($row['name'] ?? '')),
        'description' => trim((string) ($row['description'] ?? '')),
        'highlighted' => !empty($row['highlighted']),
        'badge'       => trim((string) ($row['badge'] ?? '')),
        'details'     => array_filter(array_map('trim', explode("\n", (string) ($row['details'] ?? '')))),
        'tiers'       => in_array($tiers_field, PricingBlocks::TIER_FIELDS, true)
            ? lemur_parse_paliers((string) lemur_get_option($tiers_field, ''))
            : [],
    ];

    if ($formula['name'] !== '' && $formula['tiers'] !== []) {
        $formulas[] = $formula;
    }
}

if ($formulas === []) {
    return;
}

$title = trim((string) ($data['title'] ?? ''));
$intro = trim((string) ($data['intro'] ?? ''));
$banner_title = trim((string) ($data['banner_title'] ?? ''));
$banner_text = trim((string) ($data['banner_text'] ?? ''));
$show_banner = !empty($data['show_prix_conscient_banner']) && ($banner_title !== '' || $banner_text !== '');
$note = trim((string) ($data['note'] ?? ''));
$adhesion_button = Membership::button();
?>

<section class="block-adhesion-formules">
    <div class="container">
        <?php if ($title !== '' || $intro !== '') : ?>
            <header class="block-adhesion-formules__header">
                <?php if ($title !== '') : ?>
                    <h2 class="block-adhesion-formules__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>

                <?php if ($intro !== '') : ?>
                    <p class="block-adhesion-formules__intro"><?php echo esc_html($intro); ?></p>
                <?php endif; ?>
            </header>
        <?php endif; ?>

        <?php if ($show_banner) : ?>
            <div class="prix-conscient-banner frame">
                <div class="prix-conscient-banner__icon" aria-hidden="true">
                    <?php lemur_the_ui_icon('info', ['width' => 28, 'height' => 28]); ?>
                </div>
                <div class="prix-conscient-banner__content">
                    <?php if ($banner_title !== '') : ?>
                        <h3><?php echo esc_html($banner_title); ?></h3>
                    <?php endif; ?>
                    <?php if ($banner_text !== '') : ?>
                        <p><?php echo esc_html($banner_text); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="formules-grid">
            <?php foreach ($formulas as $formula) : ?>
                <article class="formule-card<?php echo $formula['highlighted'] ? ' formule-card--highlighted' : ''; ?>">
                    <?php if ($formula['highlighted'] && $formula['badge'] !== '') : ?>
                        <span class="pill formule-card__badge"><?php echo esc_html($formula['badge']); ?></span>
                    <?php endif; ?>

                    <header class="formule-card__header">
                        <h3 class="formule-card__name"><?php echo esc_html($formula['name']); ?></h3>
                        <?php if ($formula['description'] !== '') : ?>
                            <p class="formule-card__description"><?php echo esc_html($formula['description']); ?></p>
                        <?php endif; ?>
                    </header>

                    <div class="formule-card__price-range">
                        <span class="formule-card__price-from"><?php esc_html_e('de', 'lemur'); ?></span>
                        <span class="formule-card__price-min"><?php echo esc_html((string) min($formula['tiers'])); ?>€</span>
                        <span class="formule-card__price-to"><?php esc_html_e('à', 'lemur'); ?></span>
                        <span class="formule-card__price-max"><?php echo esc_html((string) max($formula['tiers'])); ?>€</span>
                        <span class="formule-card__price-period"><?php esc_html_e('/an', 'lemur'); ?></span>
                    </div>

                    <div class="formule-card__paliers">
                        <span class="formule-card__paliers-label"><?php esc_html_e('Paliers disponibles :', 'lemur'); ?></span>
                        <div class="paliers-chips">
                            <?php foreach ($formula['tiers'] as $tier) : ?>
                                <span class="palier-chip"><?php echo esc_html((string) $tier); ?>€</span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($formula['details'] !== []) : ?>
                        <ul class="formule-card__details">
                            <?php foreach ($formula['details'] as $detail) : ?>
                                <li>
                                    <?php lemur_the_ui_icon('check', ['width' => 18, 'height' => 18, 'class' => 'check-icon']); ?>
                                    <?php echo esc_html($detail); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($adhesion_button !== null) : ?>
                        <a href="<?php echo esc_url($adhesion_button['url']); ?>"
                           class="btn <?php echo $formula['highlighted'] ? 'btn--primary' : 'btn--secondary'; ?> btn--block formule-card__cta"
                           <?php echo $adhesion_button['new_tab'] ? lemur_external_link_attrs() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes ?>>
                            <?php esc_html_e('Choisir cette formule', 'lemur'); ?>
                            <?php echo $adhesion_button['new_tab'] ? lemur_external_link_label() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper ?>
                        </a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($note !== '') : ?>
            <p class="block-adhesion-formules__note"><?php echo esc_html($note); ?></p>
        <?php endif; ?>
    </div>
</section>
