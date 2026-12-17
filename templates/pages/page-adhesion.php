<?php
/**
 * Template Name: Adhésion / Nous rejoindre
 *
 * Displays membership options with tiered pricing system (prix conscient).
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Club\Federation;
use Lemur\Club\Membership;
use Lemur\Fields\Pages\MembershipPage;
use Lemur\Fields\PageTexts;
use Lemur\Fields\ThemeOptions;

get_header();

$page_id = (int) get_the_ID();
$eyebrow = PageTexts::text($page_id, MembershipPage::EYEBROW);
$waitlist_title = trim((string) lemur_get_option(ThemeOptions::FIELD_HOME_WAITLIST_TITLE, ''));
$waitlist_text = trim((string) lemur_get_option(ThemeOptions::FIELD_HOME_WAITLIST_TEXT, ''));
$federation = Federation::get();
$form_label = PageTexts::text($page_id, MembershipPage::FORM_LABEL);
$links = [
    [
        'url' => PageTexts::text($page_id, MembershipPage::PRICES_URL)
            ?: lemur_get_faq_question_url('quels-sont-les-tarifs-de-ladhesion', 'adhesion'),
        'label' => PageTexts::text($page_id, MembershipPage::PRICES_LABEL),
    ],
    [
        'url' => lemur_get_page_permalink('assurance-fsgt') ?? '',
        'label' => __('Assurance FSGT', 'lemur'),
    ],
    [
        'url' => PageTexts::text($page_id, MembershipPage::BEGINNER_URL)
            ?: lemur_get_faq_question_url('je-suis-totalement-debutant%c2%b7e-puis-je-minscrire', 'inscription'),
        'label' => PageTexts::text($page_id, MembershipPage::BEGINNER_LABEL),
    ],
    ['url' => $federation['clubs_url'], 'label' => $federation['clubs_label']],
];
$links = array_filter($links, static fn(array $link): bool => esc_url($link['url']) !== '' && $link['label'] !== '');
$photo_ids = array_unique(array_map('intval', [
    carbon_get_post_meta($page_id, MembershipPage::PHOTO),
    ...(array) carbon_get_post_meta($page_id, MembershipPage::PHOTO_GALLERY),
]));
$photos = array_values(array_filter(array_map(static fn(int $id): string =>
    wp_get_attachment_image($id, 'large', false, [
        'class' => 'adhesion-call__photo',
        'loading' => 'lazy',
        'sizes' => '(max-width: 1023px) calc(100vw - 32px), (max-width: 1280px) 52vw, 632px',
    ]), $photo_ids)));
$has_slideshow = count($photos) > 1;
?>

<main id="main-content" class="site-main adhesion-page">
    <header class="page-header">
        <div class="container">
            <?php if ($eyebrow !== '') : ?>
                <p class="eyebrow"><?php echo esc_html($eyebrow); ?></p>
            <?php endif; ?>
            <h1 class="page-header__title"><?php the_title(); ?></h1>
            <?php if (has_excerpt()) : ?>
                <p class="page-header__lead"><?php echo esc_html(get_the_excerpt()); ?></p>
            <?php endif; ?>
        </div>
    </header>

    <?php
    if (lemur_has_page_sections()) {
        lemur_render_page_sections();
    }
    ?>

    <?php if (Membership::button() !== null) : ?>
        <section class="adhesion-call-section">
            <div class="container">
                <div class="adhesion-call<?php echo $photos !== [] ? ' adhesion-call--with-photo' : ''; ?>">
                    <div class="adhesion-call__body">
                        <?php if ($waitlist_title !== '') : ?>
                            <h2 class="adhesion-call__title"><?php echo esc_html($waitlist_title); ?></h2>
                        <?php endif; ?>
                        <?php if ($waitlist_text !== '') : ?>
                            <div class="adhesion-call__text">
                                <?php echo wp_kses_post(wpautop(esc_html($waitlist_text))); ?>
                            </div>
                        <?php endif; ?>
                        <?php
                        get_template_part('templates/parts/components/adhesion-button', null, [
                            'class' => 'btn btn--inverse btn--lg',
                            'form' => true,
                            'label' => $form_label !== '' ? $form_label : null,
                            'icon' => 'external-link',
                            'icon_args' => ['class' => 'btn__icon'],
                        ]);
                        ?>
                        <?php if ($links !== []) : ?>
                            <ul class="adhesion-call__links">
                                <?php foreach ($links as $link) : ?>
                                    <li><a href="<?php echo esc_url($link['url']); ?>"><?php echo esc_html($link['label']); ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <?php if ($photos !== []) : ?>
                        <div class="adhesion-call__media"<?php if ($has_slideshow) : ?> role="group" aria-label="<?php esc_attr_e('Photos du club', 'lemur'); ?>" data-adhesion-slideshow<?php endif; ?>>
                            <?php foreach ($photos as $index => $photo) : ?>
                                <div class="adhesion-call__slide"<?php if ($index === 0) : ?> data-active<?php else : ?> aria-hidden="true"<?php endif; ?>>
                                    <?php if ($index !== 0) : ?><template><?php endif; ?>
                                    <?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress escapes attachment attributes. ?>
                                    <?php if ($index !== 0) : ?></template><?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if ($has_slideshow) : ?>
                                <div class="adhesion-call__photo-controls" data-slideshow-controls hidden>
                                    <button type="button" class="adhesion-call__photo-control" data-slideshow-playback>
                                        <span data-slideshow-pause><?php esc_html_e('Pause', 'lemur'); ?></span>
                                        <span data-slideshow-play hidden><?php esc_html_e('Lecture', 'lemur'); ?></span>
                                    </button>
                                    <button type="button" class="adhesion-call__photo-control" data-slideshow-next aria-label="<?php esc_attr_e('Photo suivante', 'lemur'); ?>">
                                        <?php lemur_the_ui_icon('chevron-right', ['width' => 20, 'height' => 20]); ?>
                                    </button>
                                </div>
                                <span class="sr-only" aria-live="polite" data-slideshow-status></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php
get_footer();
