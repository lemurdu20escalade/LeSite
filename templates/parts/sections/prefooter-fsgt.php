<?php
/**
 * Section: Federation prefooter
 *
 * Displays the federation affiliation before the footer.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Federation;

$federation = Federation::get();
$logo_url = $federation['logo_id'] > 0 ? wp_get_attachment_url($federation['logo_id']) : false;
$has_link = $federation['url'] !== '' && $federation['link_label'] !== '';

if ($federation['sentence'] === '' && !$logo_url && !$has_link) {
    return;
}
?>

<section class="prefooter-fsgt" aria-label="<?php esc_attr_e('Fédération', 'lemur'); ?>">
    <div class="container prefooter-fsgt__inner">
        <?php if ($logo_url) : ?>
            <img
                src="<?php echo esc_url($logo_url); ?>"
                alt="<?php
                /* translators: %s: federation acronym */
                echo esc_attr(sprintf(__('Logo %s', 'lemur'), $federation['acronym']));
                ?>"
                class="prefooter-fsgt__logo"
                width="120"
                height="60"
                loading="lazy"
            >
        <?php endif; ?>

        <?php if ($federation['sentence'] !== '') : ?>
            <p class="prefooter-fsgt__text">
                <?php echo esc_html($federation['sentence']); ?>
            </p>
        <?php endif; ?>

        <?php if ($has_link) : ?>
            <a href="<?php echo esc_url($federation['url']); ?>" target="_blank" rel="noopener" class="prefooter-fsgt__link">
                <?php echo esc_html($federation['link_label']); ?>
                <?php lemur_the_ui_icon('external-link', ['width' => 16, 'height' => 16]); ?>
                <span class="sr-only"><?php esc_html_e('(ouvre dans un nouvel onglet)', 'lemur'); ?></span>
            </a>
        <?php endif; ?>
    </div>
</section>
