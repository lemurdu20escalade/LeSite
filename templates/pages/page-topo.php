<?php
/**
 * Template Name: Topo du Mur
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\Pages\TopoPage;
use Lemur\Fields\PageTexts;

$page_id = (int) get_queried_object_id();
$grimper = lemur_get_page_permalink('grimper');
$intro = PageTexts::text($page_id, TopoPage::INTRO);
$embed = TopoPage::embedUrl(PageTexts::text($page_id, TopoPage::EMBED_URL));
$public = esc_url(PageTexts::text($page_id, TopoPage::PUBLIC_URL), ['https']);
$oblyk = $public !== '' ? $public : esc_url($embed);

get_header();
?>

<main id="main-content" class="site-main topo-page">
    <div class="topo-page__inner container" data-topo>
        <header class="topo-page__header">
            <?php if ($grimper) : ?>
                <a class="topo-page__back" href="<?php echo esc_url($grimper); ?>"><?php esc_html_e('Retour à Grimper', 'lemur'); ?></a>
            <?php endif; ?>
            <h1 class="page-header__title"><?php the_title(); ?></h1>
            <?php if ($intro !== '') : ?>
                <p class="topo-page__intro"><?php echo esc_html($intro); ?></p>
            <?php endif; ?>
        </header>

        <?php if ($embed === '') : ?>
            <p><?php esc_html_e('Le topo intégré est indisponible pour le moment.', 'lemur'); ?></p>
        <?php endif; ?>
        <?php if ($embed !== '' || $oblyk !== '') : ?>
            <div class="topo-page__actions">
                <?php if ($embed !== '') : ?>
                    <button type="button" class="btn btn--primary" aria-controls="topo-interactif" data-topo-load hidden><?php esc_html_e('Charger le plan 3D et les voies', 'lemur'); ?></button>
                <?php endif; ?>
                <?php if ($oblyk !== '') : ?>
                    <a class="topo-page__source" href="<?php echo esc_url($oblyk); ?>"><?php esc_html_e('Ouvrir le topo sur Oblyk', 'lemur'); ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($embed !== '') : ?>
            <section id="topo-interactif" class="topo-page__panel" aria-label="<?php esc_attr_e('Topo interactif', 'lemur'); ?>" tabindex="-1" hidden>
                <template data-topo-frame>
                    <iframe
                        class="topo-page__frame"
                        src="<?php echo esc_url($embed); ?>"
                        title="<?php esc_attr_e('Topo interactif des voies du Centre Sportif Paul Meurice sur Oblyk', 'lemur'); ?>"
                        referrerpolicy="strict-origin"
                        sandbox="allow-scripts allow-same-origin"
                        allow="fullscreen"
                    ></iframe>
                </template>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php get_footer(); ?>
