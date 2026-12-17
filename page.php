<?php
/**
 * Page template: renders the page builder sections.
 *
 * @package Lemur
 */

declare(strict_types=1);

get_header();

$page_sections = function_exists('carbon_get_the_post_meta')
    ? carbon_get_the_post_meta('page_sections')
    : [];
$has_sections = is_array($page_sections) && $page_sections !== [];

// A hero block in first position prints the page h1 itself.
$opens_with_hero = $has_sections && ($page_sections[0]['_type'] ?? '') === 'hero';
$main_class = isset($section_style) ? 'site-main site-main--' . $section_style : 'site-main';
?>

<main id="main-content" class="<?php echo esc_attr($main_class); ?>">
    <?php if (!$opens_with_hero) : ?>
        <header class="page-header">
            <div class="container">
                <h1 class="page-header__title"><?php the_title(); ?></h1>
            </div>
        </header>
    <?php endif; ?>

    <?php if ($has_sections) : ?>
        <?php lemur_render_page_sections(null, $page_section_groups ?? []); ?>
    <?php else : ?>
        <?php while (have_posts()) : the_post(); ?>
            <article id="post-<?php the_ID(); ?>" <?php post_class('page-content'); ?>>
                <div class="container">
                    <?php if (has_post_thumbnail()) : ?>
                        <div class="page-content__thumbnail">
                            <?php the_post_thumbnail('lemur-hero'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="page-content__body prose">
                        <?php the_content(); ?>
                    </div>
                </div>
            </article>
        <?php endwhile; ?>
    <?php endif; ?>
</main>

<?php
get_footer();
