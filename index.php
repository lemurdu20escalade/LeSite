<?php
/**
 * Main Template File
 *
 * Fallback for post listings without a dedicated template (blog index,
 * category, tag, author and date archives).
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\ThemeOptions;

get_header();

$actu_url = lemur_get_page_permalink('actus') ?? lemur_get_page_permalink('actu');
$eyebrow = trim((string) lemur_get_option(ThemeOptions::FIELD_POSTS_ARCHIVE_EYEBROW, ''));
// WordPress names a filtered listing itself; the full listing takes the title typed in the options.
$title = is_archive()
    ? get_the_archive_title()
    : esc_html(trim((string) lemur_get_option(ThemeOptions::FIELD_POSTS_ARCHIVE_TITLE, '')));
?>

<main id="main-content" class="site-main">
    <header class="page-header">
        <div class="container">
            <?php if ($eyebrow !== '') : ?>
                <p class="eyebrow"><?php echo esc_html($eyebrow); ?></p>
            <?php endif; ?>
            <?php if ($title !== '') : ?>
                <h1 class="page-header__title"><?php echo wp_kses_post($title); ?></h1>
            <?php endif; ?>
        </div>
    </header>

    <div class="container posts-section">
        <?php if (have_posts()) : ?>
            <div class="posts-grid">
                <?php
                while (have_posts()) :
                    the_post();
                    get_template_part('templates/parts/cards/post-card');
                endwhile;
                ?>
            </div>

            <?php
            the_posts_pagination([
                'mid_size'  => 2,
                'prev_text' => sprintf(
                    '%s<span class="sr-only">%s</span>',
                    lemur_ui_icon('chevron-left'),
                    esc_html__('Page précédente', 'lemur')
                ),
                'next_text' => sprintf(
                    '<span class="sr-only">%s</span>%s',
                    esc_html__('Page suivante', 'lemur'),
                    lemur_ui_icon('chevron-right')
                ),
            ]);
            ?>
        <?php else : ?>
            <div class="posts-empty frame">
                <p class="posts-empty__text"><?php esc_html_e('Aucun contenu trouvé.', 'lemur'); ?></p>
                <?php if ($actu_url !== null) : ?>
                    <a href="<?php echo esc_url($actu_url); ?>" class="btn btn--secondary">
                        <?php esc_html_e('Voir les actualités', 'lemur'); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
get_footer();
