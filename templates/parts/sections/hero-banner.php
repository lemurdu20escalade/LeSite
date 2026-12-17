<?php
/**
 * Section: Hero Banner
 *
 * Homepage hero laid out as a poster: a red block for the title, the photo in
 * blue duotone, and a navy block for the schedule and the gym.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Federation;
use Lemur\Club\Places;
use Lemur\Club\Schedule;
use Lemur\CustomPostTypes\Collectives;
use Lemur\Fields\ThemeOptions;

$hero_image = (int) carbon_get_theme_option(ThemeOptions::FIELD_HOME_HERO_IMAGE);
$hero_gallery = array_unique(array_map('intval', (array) carbon_get_theme_option(ThemeOptions::FIELD_HOME_HERO_GALLERY)));
$hero_gallery = array_filter($hero_gallery, static fn(int $id): bool => $id !== $hero_image && wp_attachment_is_image($id));
$hero_slogan = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_HERO_SLOGAN));
$hero_subtitle = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_HERO_SUBTITLE));
$hero_location = trim((string) carbon_get_theme_option(ThemeOptions::FIELD_HOME_HERO_LOCATION));
$hero_wordmark = '';
$animate_wordmark = false;
if ($hero_slogan !== '' && strcasecmp($hero_slogan, get_bloginfo('name')) === 0) {
    $wordmark_id = (int) lemur_get_option(ThemeOptions::FIELD_WORDMARK);
    if ($wordmark_id > 0) {
        $hero_wordmark = wp_get_attachment_image($wordmark_id, 'full', false, [
            'class' => 'home-hero__wordmark',
            'alt' => $hero_slogan,
            'loading' => 'eager',
        ]);
        $wordmark_file = get_attached_file($wordmark_id);
        // The animation matches this exact drawing. Other media-library choices use the usual image.
        $animate_wordmark = $hero_wordmark !== ''
            && is_string($wordmark_file)
            && basename($wordmark_file) === 'le-mur-queue-gras.svg'
            && is_readable($wordmark_file)
            && hash_file('sha256', $wordmark_file) === 'a291f2bad316b551f7bede98a5c20599c5da10dd57f944fdd56088deb0d5b304';
    }
}

$main_place = Places::main();
$other_gyms = carbon_get_theme_option(ThemeOptions::FIELD_HOME_GRIMPER_OTHER_GYMS) ?: [];
$main_gym_name = $main_place[Places::KEY_NAME] ?? '';
$main_gym_address = $main_place[Places::KEY_ADDRESS] ?? '';
$main_gym_schedule = $main_place ? Schedule::groupedDayRows($main_place[Places::KEY_SLOTS]) : [];
$federation = Federation::get();
$federation_acronym = $federation['acronym'];
$subtitle_parts = $federation_acronym !== ''
    ? preg_split('/(?<![\p{L}\p{N}])' . preg_quote($federation_acronym, '/') . '(?![\p{L}\p{N}])/u', $hero_subtitle, 2)
    : [$hero_subtitle];

// The schedule section (#creneaux, home-grimper.php) only renders when a place is filled in.
$has_schedule_section = $main_place !== null || !empty($other_gyms);
$schedule_link = $has_schedule_section ? '#creneaux' : lemur_get_page_permalink('grimper');

$collectives_count = (int) wp_count_posts(Collectives::POST_TYPE)->publish;
$collectives_label = trim((string) carbon_get_theme_option(
    $collectives_count === 1 ? ThemeOptions::FIELD_HOME_HERO_COLLECTIVES_ONE : ThemeOptions::FIELD_HOME_HERO_COLLECTIVES_MANY
));
$collectives_link = lemur_get_page_permalink('les-collectifs');

// The configured link wins; without it, a map search on the address shown.
$gym_map_link = ($main_place[Places::KEY_MAP_URL] ?? '')
    ?: 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($main_gym_address);
$new_tab_notice = __('(ouvre dans un nouvel onglet)', 'lemur');

$has_gym = $main_gym_name !== '' || $main_gym_address !== '';
?>

<section class="home-hero<?php echo $hero_image > 0 ? ' home-hero--with-media' : ''; ?>"<?php echo $hero_slogan !== '' ? ' aria-labelledby="home-hero-title"' : ''; ?>>
    <div class="home-hero__lead">
        <?php if ($animate_wordmark) : ?>
            <?php get_template_part('templates/parts/components/home-hero-wordmark', null, ['name' => $hero_slogan]); ?>
        <?php elseif ($hero_slogan !== '') : ?>
            <h1 id="home-hero-title" class="home-hero__title">
                <?php
                if ($hero_wordmark !== '') {
                    echo $hero_wordmark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes attachment attributes.
                } else {
                    echo esc_html($hero_slogan);
                }
                ?>
            </h1>
        <?php endif; ?>

        <?php if ($hero_subtitle) : ?>
            <p class="home-hero__subtitle"><?php
            if ($subtitle_parts && count($subtitle_parts) === 2) {
                echo esc_html($subtitle_parts[0]);
                get_template_part('templates/parts/components/federation-link', null, [
                    'class' => 'home-hero__fsgt-link',
                    'wordmark_class' => 'home-hero__fsgt-wordmark',
                    'loading' => 'eager',
                ]);
                if (trim($subtitle_parts[1]) !== '') {
                    echo '<br class="home-hero__subtitle-break">';
                }
                echo esc_html($subtitle_parts[1]);
            } else {
                echo esc_html($hero_subtitle);
            }
            ?></p>
        <?php endif; ?>

        <?php if ($hero_location !== '') : ?>
            <p class="home-hero__location"><?php echo esc_html($hero_location); ?></p>
        <?php endif; ?>

        <div class="home-hero__actions">
            <?php get_template_part('templates/parts/components/adhesion-button', null, ['class' => 'btn btn--inverse btn--lg']); ?>
            <?php if ($schedule_link) : ?>
                <a href="<?php echo esc_url($schedule_link); ?>" class="btn btn--outline-light btn--lg">
                    <?php esc_html_e('Voir les créneaux', 'lemur'); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($hero_image > 0) : ?>
        <div class="home-hero__media"<?php if ($hero_gallery) : ?> data-hero-slideshow<?php endif; ?>>
            <svg class="home-hero__filters" aria-hidden="true" focusable="false" width="0" height="0">
                <defs>
                    <filter id="home-hero-duotone" x="0%" y="0%" width="100%" height="100%" color-interpolation-filters="sRGB">
                        <feColorMatrix type="saturate" values="0"/>
                        <feComponentTransfer result="monochrome">
                            <feFuncR type="linear" slope="1.2" intercept="-0.1"/>
                            <feFuncG type="linear" slope="1.2" intercept="-0.1"/>
                            <feFuncB type="linear" slope="1.2" intercept="-0.1"/>
                        </feComponentTransfer>
                        <feFlood class="home-hero__tint" result="tint"/>
                        <feBlend in="monochrome" in2="tint" mode="screen"/>
                    </filter>
                </defs>
            </svg>
            <div class="home-hero__frames">
                <div class="home-hero__slide" data-active>
                    <?php
                    lemur_picture($hero_image, [
                        'mobile' => [
                            'size' => 'lemur-card-large',
                            'media' => '(max-width: 767px)',
                            'sizes' => '100vw',
                        ],
                        'desktop' => [
                            'size' => 'lemur-hero',
                            'media' => '(min-width: 768px)',
                            'sizes' => '(min-width: 900px) 45vw, 100vw',
                        ],
                    ], ['class' => 'home-hero__image'], false);
                    ?>
                </div>
                <?php foreach ($hero_gallery as $photo_id) : ?>
                    <div class="home-hero__slide home-hero__slide--additional" aria-hidden="true">
                        <template>
                            <picture>
                                <?php
                                echo wp_get_attachment_image($photo_id, 'large', false, [
                                    'class' => 'home-hero__image',
                                    'alt' => '',
                                    'loading' => 'eager',
                                    'fetchpriority' => 'low',
                                    'sizes' => '(min-width: 900px) 45vw, 100vw',
                                ]);
                                ?>
                            </picture>
                        </template>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($hero_gallery) : ?>
                <div class="home-hero__timing" aria-hidden="true">
                    <span class="home-hero__timing-fill" data-hero-timing></span>
                    <span class="home-hero__timing-fill" data-hero-timing></span>
                </div>
            <?php endif; ?>
        </div>

        <?php // Outside the photo block: the hero grid lays it over the photo, on the row of the navy block. ?>
        <?php if ($collectives_count > 0 && $collectives_label !== '') : ?>
            <?php $collectives_tag = $collectives_link ? 'a' : 'p'; ?>
            <<?php echo $collectives_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ?>
                class="home-hero__collectives"
                <?php if ($collectives_link) : ?>
                    href="<?php echo esc_url($collectives_link); ?>"
                <?php endif; ?>
            >
                <strong><?php echo esc_html((string) $collectives_count); ?></strong>
                <?php echo esc_html($collectives_label); ?>
            </<?php echo $collectives_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed tag name ?>>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (!empty($main_gym_schedule) || $has_gym) : ?>
        <div class="home-hero__programme">
            <?php if (!empty($main_gym_schedule)) : ?>
                <div class="home-hero__slots">
                    <h2 class="home-hero__heading"><?php esc_html_e('Créneaux', 'lemur'); ?></h2>
                    <dl class="home-hero__schedule">
                        <?php foreach ($main_gym_schedule as $slot) : ?>
                            <?php
                            $days = $slot['days'];
                            $label = $days[0];
                            if (count($days) > 1) {
                                $last_day = mb_strtolower(array_pop($days));
                                $first_day = array_shift($days);
                                $first_days = implode(', ', [$first_day, ...array_map('mb_strtolower', $days)]);
                                /* translators: 1: first day or days, 2: last day */
                                $label = sprintf(__('%1$s et %2$s', 'lemur'), $first_days, $last_day);
                            }
                            $hours = str_replace('-', '–', implode(', ', $slot['ranges']));
                            ?>
                            <div>
                                <dt><?php echo esc_html($label); ?></dt>
                                <dd><?php echo esc_html($hours); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </div>
            <?php endif; ?>

            <?php if ($has_gym) : ?>
                <div class="home-hero__gym">
                    <h2 class="home-hero__heading"><?php esc_html_e('Salle', 'lemur'); ?></h2>
                    <address class="home-hero__address">
                        <?php if ($main_gym_name !== '') : ?>
                            <strong><?php echo esc_html($main_gym_name); ?></strong>
                        <?php endif; ?>
                        <?php if ($main_gym_address !== '') : ?>
                            <a href="<?php echo esc_url($gym_map_link); ?>" target="_blank" rel="noopener noreferrer">
                                <?php echo esc_html($main_gym_address); ?>
                                <span class="sr-only"><?php echo esc_html($new_tab_notice); ?></span>
                            </a>
                        <?php endif; ?>
                    </address>
                    <?php if ($federation_acronym !== '') : ?>
                        <p class="home-hero__federation">
                            <?php esc_html_e('Fédération :', 'lemur'); ?>
                            <?php get_template_part('templates/parts/components/federation-link'); ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
