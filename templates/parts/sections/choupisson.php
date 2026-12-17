<?php
/**
 * Section: Resoling workshop
 *
 * Presents a partner workshop that resoles climbing shoes, and its drop-off points.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\ThemeOptions;

$title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_WORKSHOP_TITLE));
$text = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_WORKSHOP_TEXT));
$drop_off_points = array_filter(
    (array) carbon_get_theme_option(ThemeOptions::FIELD_HOME_WORKSHOP_POINTS),
    static fn (array $point): bool => trim((string) ($point['label'] ?? '')) !== ''
);

if ($title === '' && $text === '' && $drop_off_points === []) {
    return;
}

$workshop_name = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_WORKSHOP_NAME));
$brand_image = (int) carbon_get_theme_option(ThemeOptions::FIELD_HOME_CHOUPISSON_IMAGE);
$contact_lead = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_WORKSHOP_CONTACT_LEAD));
$contact_email = sanitize_email((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_CHOUPISSON_EMAIL));
?>

<section class="choupisson section-space"<?php echo $title !== '' ? ' aria-labelledby="choupisson-title"' : ''; ?>>
    <div class="container choupisson__grid">
        <?php if ($brand_image > 0) : ?>
            <div class="choupisson__visual">
                <?php
                // The visual carries the workshop's name: it is the image's text alternative.
                echo wp_get_attachment_image($brand_image, 'large', false, [
                    'alt'   => $workshop_name,
                    'sizes' => '(min-width: 768px) 40vw, 100vw',
                ]);
                ?>
            </div>
        <?php elseif ($workshop_name !== '') : ?>
            <div class="choupisson__brand">
                <svg class="choupisson__mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 16c0-5 4-9 9-9 4 0 6 2 8 5l2 1-2 2c-1 2-3 3-5 3H5a2 2 0 0 1-2-2Z"/><path d="M6.5 9.5l-1.2-2.8M9.5 7.8l-.5-3M12.8 7.1l.5-3M15.9 8.3l1.5-2.6M8 18v1.6M14 18v1.6"/><path d="M18 12.8h.01"/></svg>
                <p class="choupisson__name"><?php echo esc_html($workshop_name); ?></p>
            </div>
        <?php endif; ?>

        <div class="choupisson__content">
            <?php if ($title !== '') : ?>
                <h2 id="choupisson-title" class="choupisson__title"><?php echo esc_html($title); ?></h2>
            <?php endif; ?>
            <?php if ($text !== '') : ?>
                <p class="choupisson__text">
                    <?php echo esc_html($text); ?>
                </p>
            <?php endif; ?>

            <?php if ($drop_off_points !== []) : ?>
                <ul class="choupisson__points">
                    <?php foreach ($drop_off_points as $point) : ?>
                        <li class="choupisson__point">
                            <strong><?php echo esc_html($point['label']); ?></strong>
                            <?php if (!empty($point['detail'])) : ?>
                                <span><?php echo esc_html($point['detail']); ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($contact_email !== '') : ?>
                <p class="choupisson__contact">
                    <?php echo esc_html($contact_lead); ?>
                    <?php lemur_the_email($contact_email); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</section>
