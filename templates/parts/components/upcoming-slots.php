<?php
/**
 * Upcoming slots and their public coverage status.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\ScheduleAccess;
use Lemur\Fields\ThemeOptions;

$origin = ScheduleAccess::origin();
if ($origin === '') {
    return;
}

$title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_UPCOMING_TITLE));
$title_id = wp_unique_id('gym-upcoming-title-');
$heading = ($args['heading_level'] ?? 3) === 4 ? 'h4' : 'h3';
$feed_url = $origin . '/api/public/creneaux';
?>

<section class="gym-upcoming" data-upcoming-slots data-upcoming-slots-feed="<?php echo esc_url($feed_url); ?>"<?php if ($title !== '') : ?> aria-labelledby="<?php echo esc_attr($title_id); ?>"<?php endif; ?>>
    <?php if ($title !== '') : ?>
        <<?php echo $heading; ?> id="<?php echo esc_attr($title_id); ?>" class="gym-board__title"><?php echo esc_html($title); ?></<?php echo $heading; ?>>
    <?php endif; ?>
    <div class="gym-upcoming__body">
        <p class="gym-upcoming__fallback"><?php esc_html_e('Les horaires habituels restent indiqués sur cette page.', 'lemur'); ?></p>
        <ul class="gym-upcoming__list" role="list" hidden></ul>
    </div>
</section>
