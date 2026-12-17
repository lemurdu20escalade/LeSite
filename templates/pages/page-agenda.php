<?php
/**
 * Template Name: Agenda
 *
 * @package Lemur
 */

declare(strict_types=1);

use Lemur\Fields\Pages\AgendaPage;
use Lemur\Fields\PageTexts;

$page_id = (int) get_queried_object_id();
$intro = PageTexts::text($page_id, AgendaPage::INTRO);
$calendar = AgendaPage::embedUrl(PageTexts::text($page_id, AgendaPage::EMBED_URL));

get_header();
?>

<main id="main-content" class="site-main">
    <header class="page-header">
        <div class="container">
            <h1 class="page-header__title"><?php the_title(); ?></h1>
            <?php if ($intro !== '') : ?>
                <p class="agenda-calendar__intro"><?php echo esc_html($intro); ?></p>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($calendar !== '') : ?>
        <div class="agenda-calendar container">
            <iframe
                class="agenda-calendar__frame"
                src="<?php echo esc_url($calendar); ?>"
                title="<?php esc_attr_e('Agenda du Mur', 'lemur'); ?>"
                loading="lazy"
                referrerpolicy="no-referrer"
            ></iframe>
            <p class="agenda-calendar__link">
                <a href="<?php echo esc_url($calendar); ?>"><?php esc_html_e('Ouvrir l’agenda sur Nextcloud', 'lemur'); ?></a>
            </p>
        </div>
    <?php endif; ?>
</main>

<?php get_footer(); ?>
