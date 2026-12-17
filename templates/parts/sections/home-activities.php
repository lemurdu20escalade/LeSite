<?php
/**
 * Section: Activities
 *
 * Displays the list of club activities.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\ThemeOptions;

$title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_ACTIVITIES_TITLE));
$intro = carbon_get_theme_option(ThemeOptions::FIELD_HOME_ACTIVITIES_INTRO);
$activities = carbon_get_theme_option(ThemeOptions::FIELD_HOME_ACTIVITIES_LIST) ?: [];

if (empty($activities)) {
    return;
}
?>

<section class="home-section section-space section-band"<?php echo $title !== '' ? ' aria-labelledby="activities-title"' : ''; ?>>
    <div class="container">
        <header class="home-section__header">
            <div class="home-section__heading">
                <?php if ($title !== '') : ?>
                    <h2 id="activities-title" class="home-section__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($intro) : ?>
                    <p class="home-section__intro"><?php echo esc_html($intro); ?></p>
                <?php endif; ?>
            </div>
        </header>

        <div class="activities-grid">
            <?php foreach ($activities as $activity) : ?>
                <?php $photo_id = (int) ($activity['image'] ?? 0); ?>
                <article class="activity-card">
                    <?php if ($photo_id > 0) : ?>
                        <div class="activity-card__photo">
                            <?php
                            // Decorative: the title right below names the activity.
                            echo wp_get_attachment_image($photo_id, 'lemur-card-large', false, [
                                'alt'   => '',
                                'sizes' => '(min-width: 1024px) 300px, (min-width: 640px) 50vw, 100vw',
                            ]);
                            ?>
                        </div>
                    <?php endif; ?>

                    <div class="activity-card__body">
                        <?php
                        if ($photo_id === 0 && !empty($activity['icon'])) {
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG built by the helper
                            echo lemur_content_icon((string) $activity['icon'], ['width' => 28, 'height' => 28, 'class' => 'activity-card__icon']);
                        }
                        ?>
                        <h3 class="activity-card__title">
                            <?php echo esc_html($activity['title'] ?? ''); ?>
                        </h3>
                        <?php if (!empty($activity['description'])) : ?>
                            <p class="activity-card__description">
                                <?php echo esc_html($activity['description']); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
