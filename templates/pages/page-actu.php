<?php
/**
 * Template Name: Actualités
 * Template Post Type: page
 *
 * Displays a grid of blog posts (news/articles).
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\Pages\NewsPage;
use Lemur\Fields\PageTexts;

get_header();

$eyebrow = PageTexts::text((int) get_the_ID(), NewsPage::EYEBROW);

$paged = max(1, (int) get_query_var('paged'));
$posts_query = new WP_Query([
    'post_type'      => 'post',
    'post_status'    => 'publish',
    'posts_per_page' => 12,
    'paged'          => $paged,
    'orderby'        => 'date',
    'order'          => 'DESC',
]);
$grimper_url = lemur_get_page_permalink('grimper');
?>

<main id="main-content" class="site-main">
    <header class="page-header">
        <div class="container">
            <?php if ($eyebrow !== '') : ?>
                <p class="eyebrow"><?php echo esc_html($eyebrow); ?></p>
            <?php endif; ?>
            <h1 class="page-header__title"><?php the_title(); ?></h1>
            <?php if (get_the_content() !== '') : ?>
                <div class="page-header__lead">
                    <?php the_content(); ?>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <div class="container posts-section">
        <?php if ($posts_query->have_posts()) : ?>
            <div class="posts-grid">
                <?php
                while ($posts_query->have_posts()) :
                    $posts_query->the_post();
                    get_template_part('templates/parts/cards/post-card');
                endwhile;
                ?>
            </div>

            <?php if ($posts_query->max_num_pages > 1) : ?>
                <nav class="posts-pagination" aria-label="<?php esc_attr_e('Pagination des actualités', 'lemur'); ?>">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built by WordPress
                    echo paginate_links([
                        'total'     => $posts_query->max_num_pages,
                        'current'   => $paged,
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
                </nav>
            <?php endif; ?>

            <?php wp_reset_postdata(); ?>

        <?php else : ?>
            <div class="posts-empty frame">
                <p class="posts-empty__text"><?php esc_html_e('Aucune actualité pour le moment.', 'lemur'); ?></p>
                <?php if ($grimper_url !== null) : ?>
                    <a href="<?php echo esc_url($grimper_url); ?>" class="btn btn--secondary">
                        <?php esc_html_e('Voir les créneaux', 'lemur'); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
get_footer();
