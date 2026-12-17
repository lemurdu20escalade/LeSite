<?php
/**
 * Section: Actu / Upcoming Events
 *
 * Conditional section - only displays if there are upcoming events.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\CustomPostTypes\Events;
use Lemur\Fields\ThemeOptions;

// One full row of the three-column desktop grid.
$events_count = 3;

$events = lemur_get_upcoming_events($events_count);

if (empty($events)) {
    return;
}

$title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_ACTU_TITLE));
$events_archive_link = get_post_type_archive_link(Events::POST_TYPE);
?>

<section class="home-section home-actu section-space"<?php echo $title !== '' ? ' aria-labelledby="actu-title"' : ''; ?>>
    <div class="container">
        <header class="home-section__header">
            <div class="home-section__heading">
                <?php if ($title !== '') : ?>
                    <h2 id="actu-title" class="home-section__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
            </div>
            <?php if ($events_archive_link) : ?>
                <a href="<?php echo esc_url($events_archive_link); ?>" class="home-section__more">
                    <?php esc_html_e('Toutes les actus', 'lemur'); ?>
                    <?php lemur_the_ui_icon('arrow-right', ['width' => 18, 'height' => 18]); ?>
                </a>
            <?php endif; ?>
        </header>

        <div class="events-grid">
            <?php
            global $post;
            foreach ($events as $event) :
                $post = $event;
                setup_postdata($post);
                set_query_var('event_id', $event->ID);
                get_template_part('templates/parts/cards/event-card');
            endforeach;
            wp_reset_postdata();
            ?>
        </div>
    </div>
</section>
