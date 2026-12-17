<?php
/**
 * Section: Home intro
 *
 * Presents the club beside the waiting-list terms for the coming season.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Federation;
use Lemur\Fields\ThemeOptions;

$intro_text = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_INTRO_TEXT));
$waitlist_eyebrow = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_WAITLIST_EYEBROW));
$waitlist_title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_WAITLIST_TITLE));
$waitlist_text = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_WAITLIST_TEXT));
$federation = Federation::get();
$insurance_url = lemur_get_page_permalink('assurance-fsgt');

if ($intro_text === '' && $waitlist_text === '') {
    return;
}
?>

<section class="home-intro section-space" aria-label="<?php esc_attr_e('Présentation du club', 'lemur'); ?>">
    <div class="container home-intro__grid">
        <?php if ($intro_text !== '') : ?>
            <div class="home-intro__text">
                <?php echo wp_kses_post(wpautop(esc_html($intro_text))); ?>
            </div>
        <?php endif; ?>

        <?php if ($waitlist_text !== '') : ?>
            <aside class="home-intro__waitlist frame"<?php echo $waitlist_title !== '' ? ' aria-labelledby="home-waitlist-title"' : ''; ?>>
                <?php if ($waitlist_eyebrow !== '') : ?>
                    <p class="eyebrow"><?php echo esc_html($waitlist_eyebrow); ?></p>
                <?php endif; ?>

                <?php if ($waitlist_title !== '') : ?>
                    <h2 id="home-waitlist-title" class="home-intro__waitlist-title"><?php echo esc_html($waitlist_title); ?></h2>
                <?php endif; ?>

                <div class="home-intro__waitlist-text">
                    <?php echo wp_kses_post(wpautop(esc_html($waitlist_text))); ?>
                </div>

                <div class="home-intro__actions">
                    <?php get_template_part('templates/parts/components/adhesion-button', null, ['class' => 'btn btn--primary']); ?>

                    <?php if ($insurance_url) : ?>
                        <a href="<?php echo esc_url($insurance_url); ?>" class="home-section__more">
                            <?php esc_html_e('Assurance FSGT', 'lemur'); ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($federation['clubs_url'] !== '' && $federation['clubs_label'] !== '') : ?>
                        <a href="<?php echo esc_url($federation['clubs_url']); ?>" class="home-section__more" target="_blank" rel="noopener noreferrer">
                            <?php echo esc_html($federation['clubs_label']); ?>
                            <?php lemur_the_ui_icon('external-link', ['width' => 16, 'height' => 16]); ?>
                            <span class="sr-only"><?php esc_html_e('(ouvre dans un nouvel onglet)', 'lemur'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </aside>
        <?php endif; ?>
    </div>
</section>
