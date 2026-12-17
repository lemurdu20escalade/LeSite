<?php
/**
 * Section: Values / Association presentation
 *
 * Displays the association values and the federation affiliation.
 * Shares the `.values-mosaic` markup with the page block (blocks/block-values.php).
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Federation;
use Lemur\Fields\ThemeOptions;

$title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_VALUES_TITLE));
$intro = carbon_get_theme_option(ThemeOptions::FIELD_HOME_VALUES_INTRO);
$values = carbon_get_theme_option(ThemeOptions::FIELD_HOME_VALUES_LIST) ?: [];
$federation = Federation::get();

if (empty($values) && empty($intro)) {
    return;
}
?>

<section class="home-section section-space"<?php echo $title !== '' ? ' aria-labelledby="values-title"' : ''; ?>>
    <div class="container">
        <header class="home-section__header">
            <div class="home-section__heading">
                <?php if ($title !== '') : ?>
                    <h2 id="values-title" class="home-section__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($intro) : ?>
                    <p class="home-section__intro"><?php echo esc_html($intro); ?></p>
                <?php endif; ?>
            </div>
        </header>

        <?php if (!empty($values)) : ?>
            <div class="values-mosaic">
                <?php foreach ($values as $value) : ?>
                    <article class="value-card">
                        <?php
                        if (!empty($value['icon'])) {
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built by the helper
                            echo lemur_content_icon((string) $value['icon'], ['width' => 36, 'height' => 36, 'class' => 'value-card__icon']);
                        }
                        ?>
                        <h3 class="value-card__title">
                            <?php echo esc_html($value['title'] ?? ''); ?>
                        </h3>
                        <?php if (!empty($value['description'])) : ?>
                            <p class="value-card__description">
                                <?php echo esc_html($value['description']); ?>
                            </p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($federation['acronym'] !== '') : ?>
            <p class="values-fsgt">
                <?php echo esc_html($federation['lead']); ?>
                <?php get_template_part('templates/parts/components/federation-link', null, ['class' => 'values-fsgt__link', 'strong' => true]); ?>
            </p>
        <?php endif; ?>
    </div>
</section>
