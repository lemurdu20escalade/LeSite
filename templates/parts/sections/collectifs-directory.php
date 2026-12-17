<?php
/**
 * Collectives directory: figures, navigation by domain, one table per domain.
 *
 * @package Lemur
 *
 * @var array $args {
 *     @type int|null $page_id Collectives page whose texts are printed, null when none is published
 * }
 */

declare(strict_types=1);

use Lemur\CustomPostTypes\Collectives;
use Lemur\Fields\Pages\CollectivesPage;
use Lemur\Fields\PageTexts;

$domains_order = ['Organisation', 'Formation', 'Activités', 'Communication', 'Logistique'];

$collectives = get_posts([
    'post_type'      => Collectives::POST_TYPE,
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
]);

if ($collectives === []) : ?>
    <div class="container section-space">
        <p><?php esc_html_e('Aucun collectif pour le moment.', 'lemur'); ?></p>
    </div>
    <?php
    return;
endif;

$domain_rank = static function (WP_Term $term) use ($domains_order): int {
    $position = array_search($term->name, $domains_order, true);

    return $position === false ? count($domains_order) : $position;
};

$terms = get_terms(['taxonomy' => Collectives::TAXONOMY, 'hide_empty' => true]);
usort(
    $terms,
    static fn (WP_Term $a, WP_Term $b): int => [$domain_rank($a), $a->name] <=> [$domain_rank($b), $b->name]
);

$groups = [];
foreach ($terms as $term) {
    $members = array_values(array_filter(
        $collectives,
        static fn (WP_Post $collective): bool => has_term($term->term_id, Collectives::TAXONOMY, $collective)
    ));

    if ($members !== []) {
        $groups[] = ['slug' => $term->slug, 'name' => $term->name, 'collectives' => $members];
    }
}
$domain_count = count($groups);

// A published collective without a domain stays listed: otherwise it would vanish from the page while still being counted.
$unclassified = array_values(array_filter(
    $collectives,
    static fn (WP_Post $collective): bool => !has_term('', Collectives::TAXONOMY, $collective)
));
if ($unclassified !== []) {
    $groups[] = ['slug' => 'autres', 'name' => __('Autres', 'lemur'), 'collectives' => $unclassified];
}

$collective_count = count($collectives);

$page_id = $args['page_id'] ?? null;
$intro_title = $page_id !== null ? PageTexts::text($page_id, CollectivesPage::INTRO_TITLE) : '';
$intro_text = $page_id !== null ? PageTexts::text($page_id, CollectivesPage::INTRO_TEXT) : '';
$intro_photo_id = $page_id !== null ? (int) carbon_get_post_meta($page_id, CollectivesPage::INTRO_PHOTO) : 0;
$intro_photo = '';
if ($intro_photo_id > 0) {
    $intro_photo_attributes = [
        'class' => 'collectifs-intro__image',
        'loading' => 'lazy',
        'sizes' => '(min-width: 1280px) 500px, (min-width: 768px) 40vw, (min-width: 520px) 176px, 34vw',
    ];
    $intro_photo_alt = PageTexts::text($page_id, CollectivesPage::INTRO_PHOTO_ALT);
    if ($intro_photo_alt !== '') {
        $intro_photo_attributes['alt'] = $intro_photo_alt;
    }
    $intro_photo = wp_get_attachment_image($intro_photo_id, 'large', false, $intro_photo_attributes);
}
?>

<section class="collectifs-intro"<?php echo $intro_title !== '' ? ' aria-labelledby="collectifs-intro-title"' : ''; ?>>
    <div class="container collectifs-intro__grid<?php echo $intro_photo !== '' ? ' collectifs-intro__grid--with-media' : ''; ?>">
        <?php if ($intro_title !== '' || $intro_text !== '') : ?>
            <div class="collectifs-intro__text">
                <?php if ($intro_title !== '') : ?>
                    <h2 id="collectifs-intro-title" class="collectifs-intro__title"><?php echo esc_html($intro_title); ?></h2>
                <?php endif; ?>
                <?php if ($intro_text !== '') : ?>
                    <p><?php echo esc_html($intro_text); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="collectifs-intro__stats">
            <p class="collectifs-intro__stat">
                <span class="collectifs-intro__number"><?php echo esc_html(number_format_i18n($collective_count)); ?></span>
                <span class="eyebrow"><?php echo esc_html(_n('collectif', 'collectifs', $collective_count, 'lemur')); ?></span>
            </p>
            <p class="collectifs-intro__stat">
                <span class="collectifs-intro__number"><?php echo esc_html(number_format_i18n($domain_count)); ?></span>
                <span class="eyebrow"><?php echo esc_html(_n('domaine', 'domaines', $domain_count, 'lemur')); ?></span>
            </p>
        </div>
        <?php echo $intro_photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image escapes image attributes. ?>
    </div>
</section>

<nav class="collectifs-nav" data-section-nav aria-label="<?php esc_attr_e('Domaines des collectifs', 'lemur'); ?>">
    <div class="container">
        <ul class="collectifs-nav__list">
            <?php foreach ($groups as $group) : ?>
                <li class="collectifs-nav__item">
                    <a href="#<?php echo esc_attr($group['slug']); ?>" class="pill collectifs-nav__link"><?php echo esc_html($group['name']); ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>

<div class="collectifs-list section-space">
    <div class="container">
        <?php foreach ($groups as $group) : ?>
            <?php
            $group_count = count($group['collectives']);
            $title_id = $group['slug'] . '-titre';
            ?>
            <section id="<?php echo esc_attr($group['slug']); ?>" class="collectifs-group" aria-labelledby="<?php echo esc_attr($title_id); ?>">
                <header class="collectifs-group__header">
                    <h2 id="<?php echo esc_attr($title_id); ?>" class="collectifs-group__title"><?php echo esc_html($group['name']); ?></h2>
                    <p class="collectifs-group__count">
                        <?php echo esc_html(sprintf(_n('%s collectif', '%s collectifs', $group_count, 'lemur'), number_format_i18n($group_count))); ?>
                    </p>
                </header>

                <table class="collectifs-table" aria-labelledby="<?php echo esc_attr($title_id); ?>">
                    <thead class="collectifs-table__head">
                        <tr>
                            <th scope="col" class="eyebrow collectifs-table__heading collectifs-table__heading--name"><?php esc_html_e('Collectif', 'lemur'); ?></th>
                            <th scope="col" class="eyebrow collectifs-table__heading collectifs-table__heading--domain"><?php esc_html_e('Domaine', 'lemur'); ?></th>
                            <th scope="col" class="eyebrow collectifs-table__heading collectifs-table__heading--role"><?php esc_html_e('Rôle', 'lemur'); ?></th>
                            <th scope="col" class="eyebrow collectifs-table__heading collectifs-table__heading--list"><?php esc_html_e('Liste', 'lemur'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($group['collectives'] as $collective) {
                            get_template_part('templates/parts/cards/collective', 'card', [
                                'collective' => $collective,
                                'domain'     => $group['name'],
                            ]);
                        }
                        ?>
                    </tbody>
                </table>
            </section>
        <?php endforeach; ?>
    </div>
</div>
