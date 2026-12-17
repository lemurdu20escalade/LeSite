<?php
/**
 * 404 Not Found Template
 *
 * Blue opening band with the message and the way home, then the pages
 * chosen in the options.
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\Options\Auto\NotFoundTab;
use Lemur\Fields\ThemeOptions;

$lemur_404_title = trim((string) lemur_get_option(ThemeOptions::FIELD_NOT_FOUND_TITLE, ''));
$lemur_404_text = trim((string) lemur_get_option(ThemeOptions::FIELD_NOT_FOUND_TEXT, ''));
$lemur_404_links_title = trim((string) lemur_get_option(ThemeOptions::FIELD_NOT_FOUND_LINKS_TITLE, ''));

$lemur_404_links = [];

foreach ((array) lemur_get_option(ThemeOptions::FIELD_NOT_FOUND_LINKS, []) as $lemur_404_row) {
    $lemur_404_page_id = (int) ($lemur_404_row[NotFoundTab::KEY_PAGE][0]['id'] ?? 0);

    // A card whose page was unpublished or deleted would lead to this very screen.
    if ($lemur_404_page_id === 0 || get_post_status($lemur_404_page_id) !== 'publish') {
        continue;
    }

    $lemur_404_link_title = trim((string) ($lemur_404_row[NotFoundTab::KEY_TITLE] ?? ''));

    $lemur_404_links[] = [
        'url'   => (string) get_permalink($lemur_404_page_id),
        'title' => $lemur_404_link_title !== '' ? $lemur_404_link_title : get_the_title($lemur_404_page_id),
        'text'  => trim((string) ($lemur_404_row[NotFoundTab::KEY_TEXT] ?? '')),
    ];
}

get_header();
?>

<main id="main-content" class="site-main">
    <section class="page-header error-404"<?php echo $lemur_404_title !== '' ? ' aria-labelledby="error-404-title"' : ''; ?>>
        <div class="container error-404__layout">
            <div class="error-404__message">
                <?php if ($lemur_404_title !== '') : ?>
                    <h1 id="error-404-title" class="page-header__title">
                        <?php echo esc_html($lemur_404_title); ?>
                    </h1>
                <?php endif; ?>
                <?php if ($lemur_404_text !== '') : ?>
                    <p class="page-header__lead">
                        <?php echo esc_html($lemur_404_text); ?>
                    </p>
                <?php endif; ?>
                <p class="error-404__actions">
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="btn btn--inverse">
                        <?php esc_html_e('Retour à l’accueil', 'lemur'); ?>
                    </a>
                </p>
            </div>

            <p class="error-404__code">
                <strong>404</strong>
                <?php esc_html_e('Page introuvable', 'lemur'); ?>
            </p>
        </div>
    </section>

    <?php if ($lemur_404_links !== []) : ?>
        <section class="error-404-links"<?php echo $lemur_404_links_title !== '' ? ' aria-labelledby="error-404-links-title"' : ''; ?>>
            <div class="container">
                <?php if ($lemur_404_links_title !== '') : ?>
                    <h2 id="error-404-links-title" class="error-404-links__title">
                        <?php echo esc_html($lemur_404_links_title); ?>
                    </h2>
                <?php endif; ?>
                <ul class="error-404-links__list">
                    <?php foreach ($lemur_404_links as $lemur_404_link) : ?>
                        <li>
                            <a href="<?php echo esc_url($lemur_404_link['url']); ?>" class="frame error-404-links__item">
                                <span class="error-404-links__name"><?php echo esc_html($lemur_404_link['title']); ?></span>
                                <?php if ($lemur_404_link['text'] !== '') : ?>
                                    <span class="error-404-links__text"><?php echo esc_html($lemur_404_link['text']); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php
get_footer();
