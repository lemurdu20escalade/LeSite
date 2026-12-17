<?php
/**
 * Section: CTA Adhesion
 *
 * Call-to-action band for joining the club.
 * Shares the `.cta-band` markup with the page block (blocks/block-cta.php).
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Membership;
use Lemur\Fields\ThemeOptions;

$adhesion_title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_CTA_TITLE));
$adhesion_description = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_CTA_DESCRIPTION));
$has_text = $adhesion_title !== '' || $adhesion_description !== '';

if (!$has_text && Membership::button() === null) {
    return;
}
?>

<section class="cta-band"<?php echo $adhesion_title !== '' ? ' aria-labelledby="cta-title"' : ''; ?>>
    <div class="container cta-band__inner">
        <?php if ($has_text) : ?>
            <div class="cta-band__content">
                <?php if ($adhesion_title !== '') : ?>
                    <h2 id="cta-title" class="cta-band__title">
                        <?php echo esc_html($adhesion_title); ?>
                    </h2>
                <?php endif; ?>
                <?php if ($adhesion_description !== '') : ?>
                    <p class="cta-band__text">
                        <?php echo esc_html($adhesion_description); ?>
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php
        get_template_part('templates/parts/components/adhesion-button', null, [
            'class' => 'btn btn--inverse btn--lg cta-band__button',
            'icon' => 'arrow-right',
        ]);
        ?>
    </div>
</section>
