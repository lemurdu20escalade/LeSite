<?php
/**
 * Template Name: FAQ
 *
 * Themes on the left, the questions of the selected theme as an accordion.
 * The questions use native disclosure controls, available without JavaScript.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\Pages\FaqPage;
use Lemur\Fields\PageTexts;

get_header();

$page_id = (int) get_the_ID();
$eyebrow = PageTexts::text($page_id, FaqPage::EYEBROW);
$help_title = PageTexts::text($page_id, FaqPage::HELP_TITLE);
$help_text = PageTexts::text($page_id, FaqPage::HELP_TEXT);

$faqs_grouped = lemur_get_faq_grouped_by_category();
$all_faqs = lemur_get_faq();
$contact_url = lemur_get_page_permalink('contact');
$insurance_question_url = lemur_get_faq_question_url('comment-marche-lassurance', 'adhesion');
$question_anchors = [];
?>

<main id="main-content" class="site-main">
    <header class="page-header">
        <div class="container">
            <?php if ($eyebrow !== '') : ?>
                <p class="eyebrow"><?php echo esc_html($eyebrow); ?></p>
            <?php endif; ?>
            <h1 class="page-header__title"><?php the_title(); ?></h1>
            <?php if (has_excerpt()) : ?>
                <p class="page-header__lead"><?php echo esc_html(get_the_excerpt()); ?></p>
            <?php endif; ?>
            <?php if ($insurance_question_url !== '') : ?>
                <p class="page-header__lead">
                    <a href="<?php echo esc_url($insurance_question_url); ?>"><?php esc_html_e('Assurance FSGT et déclaration d’accident', 'lemur'); ?></a>
                </p>
            <?php endif; ?>
        </div>
    </header>

    <div class="container">
        <?php if (!empty($faqs_grouped)) : ?>
            <div
                class="faq"
                x-data="faqSearch()"
                data-results-none="<?php esc_attr_e('Aucun résultat', 'lemur'); ?>"
                data-results-one="<?php esc_attr_e('1 résultat', 'lemur'); ?>"
                data-results-many="<?php
                    /* translators: %d: number of matching questions */
                    esc_attr_e('%d résultats', 'lemur');
                ?>"
            >
                <?php
                // The empty slug is the entry showing every theme at once.
                $theme_links = ['' => [
                    'name' => __('Tout', 'lemur'),
                    'target' => 'faq-questions',
                    'count' => array_sum(array_map(static fn(array $theme): int => count($theme['questions']), $faqs_grouped)),
                ]];
                foreach ($faqs_grouped as $theme_slug => $theme_data) {
                    $theme_links[$theme_slug] = [
                        'name' => $theme_data['term']->name,
                        'target' => 'faq-theme-' . $theme_slug,
                        'count' => count($theme_data['questions']),
                    ];
                }
                ?>
                <nav class="faq-themes" aria-label="<?php esc_attr_e('Thèmes de la FAQ', 'lemur'); ?>">
                    <p class="eyebrow faq-themes__label"><?php esc_html_e('Thèmes', 'lemur'); ?></p>
                    <ul class="faq-themes__list">
                        <?php foreach ($theme_links as $theme_slug => $theme_link) :
                            $question_count = $theme_link['count'];
                        ?>
                            <li>
                                <a
                                    href="#<?php echo esc_attr($theme_link['target']); ?>"
                                    class="faq-theme"
                                    data-theme="<?php echo esc_attr($theme_slug); ?>"
                                    <?php if ($theme_slug === '') : ?>aria-current="true"<?php endif; ?>
                                    :aria-current="isThemeActive($el.dataset.theme) ? 'true' : null"
                                    @click.prevent="selectTheme($el.dataset.theme)"
                                >
                                    <span class="faq-theme__name"><?php echo esc_html($theme_link['name']); ?></span>
                                    <span class="faq-theme__count">
                                        <span aria-hidden="true"><?php echo esc_html((string) $question_count); ?></span>
                                        <span class="sr-only">
                                            <?php
                                            printf(
                                                /* translators: %d: number of questions in the theme */
                                                esc_html(_n('%d question', '%d questions', $question_count, 'lemur')),
                                                (int) $question_count
                                            );
                                            ?>
                                        </span>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="faq__main">
                    <div class="faq-search">
                        <label for="faq-search-input" class="sr-only"><?php esc_html_e('Rechercher dans la FAQ', 'lemur'); ?></label>
                        <input
                            type="search"
                            id="faq-search-input"
                            class="faq-search__input"
                            placeholder="<?php esc_attr_e('Rechercher une question…', 'lemur'); ?>"
                            autocomplete="off"
                            x-model.debounce.300ms="searchQuery"
                        >
                        <p class="faq-search__status" role="status" aria-live="polite" x-text="statusMessage"></p>
                    </div>

                    <div id="faq-questions" class="faq-content">
                        <?php foreach ($faqs_grouped as $theme_slug => $theme_data) : ?>
                            <section
                                id="faq-theme-<?php echo esc_attr($theme_slug); ?>"
                                class="faq-category"
                                data-theme="<?php echo esc_attr($theme_slug); ?>"
                                x-show="isThemeVisible($el.dataset.theme)"
                            >
                                <h2 class="faq-category__title"><?php echo esc_html($theme_data['term']->name); ?></h2>

                                <div class="faq-list">
                                    <?php foreach ($theme_data['questions'] as $faq) :
                                        // A question filed under two themes is printed twice: the slug keeps ids unique.
                                        $item_id = 'faq-' . $theme_slug . '-' . $faq->ID;
                                        $anchor_id = isset($question_anchors[$faq->ID]) ? $item_id : 'faq-question-' . $faq->ID;
                                        $question_anchors[$faq->ID] = true;
                                    ?>
                                        <article
                                            id="<?php echo esc_attr($anchor_id); ?>"
                                            class="faq-item"
                                            data-faq-id="<?php echo esc_attr($item_id); ?>"
                                            x-show="isItemVisible($el.dataset.faqId)"
                                        >
                                            <details>
                                                <summary class="faq-item__toggle">
                                                    <h3 class="faq-item__question">
                                                        <span class="faq-item__question-text"><?php echo esc_html(get_the_title($faq)); ?></span>
                                                        <span class="faq-item__icon" aria-hidden="true">
                                                            <?php lemur_the_ui_icon('plus', ['class' => 'faq-item__icon-plus']); ?>
                                                            <?php lemur_the_ui_icon('minus', ['class' => 'faq-item__icon-minus']); ?>
                                                        </span>
                                                    </h3>
                                                </summary>
                                                <div id="<?php echo esc_attr($item_id); ?>-answer" class="faq-item__answer-content">
                                                    <?php echo wp_kses_post(lemur_get_faq_answer($faq->ID)); ?>
                                                </div>
                                            </details>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php else : ?>
            <p class="faq-empty"><?php esc_html_e('Aucune question dans la FAQ pour le moment.', 'lemur'); ?></p>
        <?php endif; ?>

        <?php if ($help_title !== '' || $help_text !== '') : ?>
            <section class="faq-cta frame">
                <?php if ($help_title !== '') : ?>
                    <h2 class="faq-cta__title"><?php echo esc_html($help_title); ?></h2>
                <?php endif; ?>
                <?php if ($help_text !== '') : ?>
                    <p class="faq-cta__text"><?php echo esc_html($help_text); ?></p>
                <?php endif; ?>
                <?php if ($contact_url !== null) : ?>
                    <a href="<?php echo esc_url($contact_url); ?>" class="btn btn--primary">
                        <?php esc_html_e('Nous contacter', 'lemur'); ?>
                    </a>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php
lemur_output_faq_schema($all_faqs);

get_footer();
