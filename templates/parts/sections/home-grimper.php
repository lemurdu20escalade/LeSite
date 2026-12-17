<?php
/**
 * Section: Grimper / Where to climb
 *
 * Displays climbing schedules for main gym and partner gyms.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Places;
use Lemur\Club\Schedule;
use Lemur\Club\ScheduleAccess;
use Lemur\Fields\ThemeOptions;

$title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_TITLE));
$intro = carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_INTRO);
$regular_title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_REGULAR_TITLE));
$opening_note = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_OPENING_NOTE));
$schedule_label = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_SCHEDULE_LABEL));
$schedule_url = ScheduleAccess::homeLink();
$has_schedule_link = $schedule_url !== '' && $schedule_label !== '';
$other_gyms_title = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_OTHER_TITLE));
$main_gym = Places::main();
$main_gym_schedule = $main_gym ? Schedule::dayRows($main_gym[Places::KEY_SLOTS]) : [];
$schedule_groups = [];
foreach ($main_gym_schedule as $slot) {
    $key = serialize([$slot['hours'], $slot['note']]);
    $schedule_groups[$key] ??= ['days' => [], 'hours' => $slot['hours'], 'note' => $slot['note']];
    $schedule_groups[$key]['days'][] = $slot['day'];
}
$other_gyms = carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_OTHER_GYMS) ?: [];
$grimper_link = lemur_get_page_permalink('grimper');

if ($main_gym === null && empty($other_gyms)) {
    return;
}
?>

<?php // The hero's "Voir les créneaux" button targets #creneaux. ?>
<section id="creneaux" class="home-section section-space section-band"<?php echo $title !== '' ? ' aria-labelledby="grimper-title"' : ''; ?>>
    <div class="container">
        <header class="home-section__header">
            <div class="home-section__heading">
                <?php if ($title !== '') : ?>
                    <h2 id="grimper-title" class="home-section__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($intro) : ?>
                    <p class="home-section__intro"><?php echo esc_html($intro); ?></p>
                <?php endif; ?>
            </div>
            <?php if ($grimper_link) : ?>
                <a href="<?php echo esc_url($grimper_link); ?>" class="home-section__more">
                    <?php esc_html_e('Tous les créneaux', 'lemur'); ?>
                    <?php lemur_the_ui_icon('arrow-right', ['width' => 18, 'height' => 18]); ?>
                </a>
            <?php endif; ?>
        </header>

        <div class="grimper-grid">
            <?php if ($main_gym) : ?>
                <div class="gym-card frame">
                    <div class="gym-card__header">
                        <h3 class="gym-card__title"><?php echo esc_html($main_gym[Places::KEY_NAME]); ?></h3>
                        <?php if ($main_gym[Places::KEY_ADDRESS] !== '') : ?>
                            <p class="gym-card__address">
                                <?php lemur_the_ui_icon('location', ['width' => 16, 'height' => 16]); ?>
                                <?php echo esc_html($main_gym[Places::KEY_ADDRESS]); ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="gym-board">
                        <?php get_template_part('templates/parts/components/upcoming-slots', null, ['heading_level' => 4]); ?>
                        <?php if ($opening_note !== '' || $has_schedule_link) : ?>
                            <div class="gym-board__footer">
                                <?php if ($opening_note !== '') : ?>
                                    <p><?php echo esc_html($opening_note); ?></p>
                                <?php endif; ?>
                                <?php if ($has_schedule_link) : ?>
                                    <a class="gym-board__link" href="<?php echo esc_url($schedule_url); ?>">
                                        <?php echo esc_html($schedule_label); ?>
                                        <?php lemur_the_ui_icon('external-link', ['width' => 16, 'height' => 16]); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($schedule_groups !== []) : ?>
                        <?php if ($regular_title !== '') : ?>
                            <h4 class="gym-card__section-title"><?php echo esc_html($regular_title); ?></h4>
                        <?php endif; ?>
                        <dl class="gym-schedule">
                            <?php foreach ($schedule_groups as $group) : ?>
                                <?php
                                $days = [$group['days'][0], ...array_map('mb_strtolower', array_slice($group['days'], 1))];
                                $last_day = array_pop($days);
                                /* translators: 1: first day or days, 2: last day */
                                $label = $days ? sprintf(__('%1$s et %2$s', 'lemur'), implode(', ', $days), $last_day) : $last_day;
                                ?>
                                <div class="gym-schedule__row">
                                    <dt><?php echo esc_html($label); ?></dt>
                                    <dd><?php echo esc_html(str_replace('-', '–', $group['hours'])); ?></dd>
                                    <?php if ($group['note'] !== '') : ?>
                                        <dd class="gym-schedule__note"><?php echo esc_html($group['note']); ?></dd>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($other_gyms)) : ?>
                <div class="gym-card frame">
                    <?php if ($other_gyms_title !== '') : ?>
                        <h3 class="gym-card__title"><?php echo esc_html($other_gyms_title); ?></h3>
                    <?php endif; ?>

                    <ul class="gym-list">
                        <?php foreach ($other_gyms as $gym) : ?>
                            <li class="gym-list__item">
                                <strong><?php echo esc_html($gym['name'] ?? ''); ?></strong>
                                <?php if (!empty($gym['info'])) : ?>
                                    <span class="gym-list__info"><?php echo esc_html($gym['info']); ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php get_template_part('templates/parts/components/home-wall-gallery'); ?>
</section>
